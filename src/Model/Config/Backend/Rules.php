<?php /** @noinspection PhpDeprecationInspection The parent class needs the registry. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Model\Config\Backend;

use Infrangible\OrderAutoInvoice\Model\Rule;
use Magento\Config\Model\Config\Backend\Serialized\ArraySerialized;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Payment\Helper\Data;

/**
 * Checks the rules before they are saved, so that no order is processed by mistake.
 */
class Rules extends ArraySerialized
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param Data $paymentHelper
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     * @param Json|null $serializer
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        protected Data $paymentHelper,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = [],
        ?Json $serializer = null
    ) {
        parent::__construct(
            $context,
            $registry,
            $config,
            $cacheTypeList,
            $resource,
            $resourceCollection,
            $data,
            $serializer
        );
    }

    /**
     * Checks all rows.
     *
     * @return Rules
     * @throws LocalizedException
     */
    public function beforeSave(): Rules
    {
        $rows = $this->getData('value');
        $keys = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $key = $this->checkRow($row);

            if (in_array($key, $keys, true)) {
                throw new LocalizedException(
                    __('Please enter only one rule for a payment method and an order status.')
                );
            }

            $keys[] = $key;
        }

        parent::beforeSave();

        return $this;
    }

    /**
     * Checks one row and returns its payment method and order status.
     *
     * @param array $row
     * @phpstan-param array<string, mixed> $row
     *
     * @return string
     * @throws LocalizedException
     */
    private function checkRow(array $row): string
    {
        $method = $row[ 'method' ] ?? null;
        $status = $row[ 'status' ] ?? null;
        $invoice = $row[ 'invoice' ] ?? null;

        if (! is_string($method) || $method === '' || ! is_string($status) || $status === '') {
            throw new LocalizedException(__('Please select a payment method and an order status in every rule.'));
        }

        if (! in_array($invoice, Rule::INVOICES, true)) {
            $invoice = Rule::INVOICE_NONE;
        }

        if ($invoice === Rule::INVOICE_NONE && ($row[ 'shipment' ] ?? null) !== '1') {
            throw new LocalizedException(__('Every rule has to create an invoice or a shipment.'));
        }

        $this->checkMethod($method, $invoice);

        return $method . '|' . $status;
    }

    /**
     * Checks that the payment method allows the kind of invoice.
     *
     * @param string $method
     * @param string $invoice
     *
     * @return void
     * @throws LocalizedException
     */
    private function checkMethod(string $method, string $invoice): void
    {
        if ($invoice === Rule::INVOICE_NONE || $invoice === Rule::INVOICE_PAID) {
            return;
        }

        $instance = $this->paymentHelper->getMethodInstance($method);

        if (! $instance->canCapture() || $invoice === Rule::INVOICE_ONLINE && ! $instance->isGateway()) {
            throw new LocalizedException(
                __(
                    'The payment method "%1" does not support this kind of invoice. Please select "Paid".',
                    $instance->getTitle()
                )
            );
        }
    }
}
