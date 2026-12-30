<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Task;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Registry;
use Infrangible\Core\Helper\Stores;
use Infrangible\OrderAutoInvoice\Helper\Data;
use Infrangible\OrderAutoInvoice\Model\Processor;
use Infrangible\OrderAutoInvoice\Model\ResourceModel\Orders;
use Infrangible\OrderAutoInvoice\Model\Rule;
use Infrangible\SimpleMail\Model\MailFactory;
use Infrangible\Task\Helper\Data as TaskHelper;
use Infrangible\Task\Model\ResourceModel\RunFactory as RunResourceFactory;
use Infrangible\Task\Model\RunFactory;
use Infrangible\Task\Task\Base;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\Store;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Creates the invoices and shipments of the orders that match a rule.
 *
 * Runs for all stores (admin store) or for the store of the run. In test mode, it only logs the orders.
 */
class AutoInvoice extends Base
{
    private const BATCH_SIZE = 100;

    /** @var bool */
    private bool $emptyRun = true;

    /**
     * @param File $file
     * @param Registry $registryHelper
     * @param TaskHelper $helper
     * @param LoggerInterface $logging
     * @param DirectoryList $directoryList
     * @param RunFactory $runFactory
     * @param RunResourceFactory $runResourceFactory
     * @param MailFactory $mailFactory
     * @param Variables $variables
     * @param Stores $storeHelper
     * @param Data $settings
     * @param Orders $orders
     * @param Processor $processor
     * @param Emulation $appEmulation
     */
    public function __construct(
        File $file,
        Registry $registryHelper,
        TaskHelper $helper,
        LoggerInterface $logging,
        DirectoryList $directoryList,
        RunFactory $runFactory,
        RunResourceFactory $runResourceFactory,
        MailFactory $mailFactory,
        protected Variables $variables,
        protected Stores $storeHelper,
        protected Data $settings,
        protected Orders $orders,
        protected Processor $processor,
        protected Emulation $appEmulation
    ) {
        parent::__construct(
            $file,
            $registryHelper,
            $helper,
            $logging,
            $directoryList,
            $runFactory,
            $runResourceFactory,
            $mailFactory
        );
    }

    /**
     * Ends the store emulation of the console, as the emails need the language of their store.
     *
     * @return void
     */
    protected function prepare(): void
    {
        $this->emptyRun = true;

        $this->appEmulation->stopEnvironmentEmulation();
    }

    /**
     * Processes the orders of the stores.
     *
     * @return bool false if an order could not be processed or the settings of a store are incomplete
     * @throws NoSuchEntityException
     */
    protected function runTask(): bool
    {
        $result = $this->reportInterruptedOrders();

        foreach ($this->getStoreIds() as $storeId) {
            $result = $this->processStore($storeId) && $result;
        }

        return $result;
    }

    /**
     * Does nothing after the run.
     *
     * @param bool $success
     *
     * @return void
     */
    protected function dismantle(bool $success): void // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock
    {
        // every order is saved when it is processed, there is nothing to clean up
    }

    /**
     * Tells whether no order was processed.
     *
     * @return bool
     */
    public function isEmptyRun(): bool
    {
        return $this->emptyRun;
    }

    /**
     * Returns the IDs of the stores of the run.
     *
     * @return int[]
     * @throws NoSuchEntityException
     */
    private function getStoreIds(): array
    {
        if ($this->getStoreCode() !== 'admin') {
            return [$this->variables->intValue($this->storeHelper->getStore($this->getStoreCode())->getId())];
        }

        return array_map(
            fn (Store $store): int => $this->variables->intValue($store->getId()),
            array_values($this->storeHelper->getStores())
        );
    }

    /**
     * Reports the orders of a run that was interrupted. Only one run is active at the same time.
     *
     * @return bool
     */
    private function reportInterruptedOrders(): bool
    {
        $orderIds = $this->isTest() ? [] : $this->processor->getInterruptedOrderIds();

        foreach ($orderIds as $orderId) {
            $this->reportError($orderId, 'The process was interrupted');
        }

        return $orderIds === [];
    }

    /**
     * Processes the orders of a store.
     *
     * @param int $storeId
     *
     * @return bool
     */
    private function processStore(int $storeId): bool
    {
        if (! $this->settings->isEnabled($storeId)) {
            $this->logging->debug(sprintf('Orders are not processed in the store with ID: %d', $storeId));

            return true;
        }

        $from = $this->settings->getOrdersFrom($storeId);
        $rules = $this->settings->getRules($storeId);

        if ($from === null || $rules === []) {
            $this->logging->error(
                sprintf('The store with ID: %d needs the date of the first orders and a rule', $storeId)
            );

            return false;
        }

        $result = true;

        foreach ($rules as $rule) {
            $orderId = 0;

            do {
                $orderIds = $this->orders->getOrderIds($storeId, $rule, $from, $orderId, self::BATCH_SIZE);

                foreach ($orderIds as $orderId) {
                    $result = $this->processOrder($orderId, $storeId, $rule) && $result;
                }
            } while (count($orderIds) === self::BATCH_SIZE);
        }

        return $result;
    }

    /**
     * Processes an order.
     *
     * @param int $orderId
     * @param int $storeId
     * @param Rule $rule
     *
     * @return bool
     */
    private function processOrder(int $orderId, int $storeId, Rule $rule): bool
    {
        $text = sprintf('invoice: %s, shipment: %s', $rule->invoice, $rule->isShipped ? 'yes' : 'no');

        if ($this->isTest()) {
            $this->emptyRun = false;
            $this->logging->info(sprintf('Would process the order with ID: %d (%s)', $orderId, $text));

            return true;
        }

        try {
            if ($this->processor->process($orderId, $storeId, $rule)) {
                $this->emptyRun = false;
                $this->logging->info(sprintf('Processed the order with ID: %d (%s)', $orderId, $text));
            } else {
                $this->logging->debug(sprintf('Nothing to do for the order with ID: %d', $orderId));
            }
        } catch (Throwable $exception) {
            $this->reportError($orderId, $exception->getMessage());

            return false;
        }

        return true;
    }

    /**
     * Logs an error and adds it to the order.
     *
     * @param int $orderId
     * @param string $error
     *
     * @return void
     */
    private function reportError(int $orderId, string $error): void
    {
        $this->emptyRun = false;
        $this->logging->error(sprintf('Error with the order with ID: %d: %s', $orderId, $error));

        try {
            $this->processor->report($orderId, $error);
        } catch (Exception $exception) {
            $this->logging->error(
                sprintf('Could not add a comment to the order with ID: %d: %s', $orderId, $exception->getMessage())
            );
        }
    }
}
