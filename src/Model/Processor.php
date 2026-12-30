<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Model;

use Exception;
use Infrangible\Core\Helper\Order as OrderHelper;
use Infrangible\OrderAutoInvoice\Helper\Data;
use Infrangible\OrderAutoInvoice\Model\ResourceModel\Attempt;
use Magento\Sales\Model\Order;
use Throwable;

/**
 * Creates the invoice and the shipment of an order.
 */
class Processor
{
    /**
     * @param OrderHelper $orderHelper
     * @param Data $settings
     * @param Attempt $attempt
     * @param InvoiceCreator $invoiceCreator
     * @param ShipmentCreator $shipmentCreator
     */
    public function __construct(
        protected OrderHelper $orderHelper,
        protected Data $settings,
        protected Attempt $attempt,
        protected InvoiceCreator $invoiceCreator,
        protected ShipmentCreator $shipmentCreator
    ) {
    }

    /**
     * Applies the rule to an order.
     *
     * The invoice is saved before the shipment is created, so an error of the shipment does not undo the invoice of a
     * captured payment.
     *
     * @param int $orderId
     * @param int $storeId
     * @param Rule $rule
     *
     * @return bool false if there is nothing to do, for example because the order was changed just now
     * @throws Throwable
     */
    public function process(int $orderId, int $storeId, Rule $rule): bool
    {
        $order = $this->orderHelper->loadOrder($orderId);

        $isInvoiced = $rule->isInvoiced() && $order->canInvoice() && ! $order->hasInvoices();
        $isShipped = $rule->isShipped && $order->canShip() && ! $order->hasShipments();

        if ($order->getStatus() !== $rule->status || ! $isInvoiced && ! $isShipped) {
            return false;
        }

        $this->attempt->start($orderId);

        try {
            if ($isInvoiced) {
                $this->createInvoice($order, $storeId, $rule->invoice);
            }

            if ($isShipped) {
                $this->createShipment($this->orderHelper->loadOrder($orderId), $storeId);
            }
        } catch (Throwable $exception) {
            $this->attempt->rollBack();

            throw $exception;
        }

        $this->attempt->finish($orderId);

        return true;
    }

    /**
     * Creates the invoice and sends it to the customer, also if the shipment fails afterwards.
     *
     * @param Order $order
     * @param int $storeId
     * @param string $type
     *
     * @return void
     * @throws Exception
     */
    private function createInvoice(Order $order, int $storeId, string $type): void
    {
        $invoice = $this->invoiceCreator->create($order, $type);

        if ($this->settings->isInvoiceSent($storeId)) {
            $this->invoiceCreator->send($invoice);
        }
    }

    /**
     * Creates the shipment and sends it to the customer.
     *
     * @param Order $order
     * @param int $storeId
     *
     * @return void
     * @throws Exception
     */
    private function createShipment(Order $order, int $storeId): void
    {
        $shipment = $this->shipmentCreator->create($order);

        if ($this->settings->isShipmentSent($storeId)) {
            $this->shipmentCreator->send($order, $shipment);
        }
    }

    /**
     * Returns the orders whose processing was interrupted.
     *
     * @return int[]
     */
    public function getInterruptedOrderIds(): array
    {
        return $this->attempt->getInterruptedOrderIds();
    }

    /**
     * Adds a comment about the error to the order, which only the admin users see.
     *
     * @param int $orderId
     * @param string $error
     *
     * @return void
     * @throws Exception
     */
    public function report(int $orderId, string $error): void
    {
        $order = $this->orderHelper->loadOrder($orderId);
        $comment = __(
            'The automatic invoice or shipment failed. Please check the payment and continue by hand. Error: %1',
            $error
        );

        $this->orderHelper->saveOrderHistory(
            $this->orderHelper->createOrderHistoryModel($comment->render(), (string)$order->getStatus(), $order)
        );

        $this->attempt->setReported($orderId);
    }
}
