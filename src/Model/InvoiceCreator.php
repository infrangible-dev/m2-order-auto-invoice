<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Model;

use Exception;
use Infrangible\Core\Helper\Invoice as InvoiceHelper;
use Magento\Framework\DB\TransactionFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Email\Sender\InvoiceSender;
use Magento\Sales\Model\Order\Invoice;

/**
 * Creates the invoice of an order.
 */
class InvoiceCreator
{
    private const CAPTURE_CASES = [
        Rule::INVOICE_OPEN => Invoice::NOT_CAPTURE,
        Rule::INVOICE_PAID => Invoice::CAPTURE_OFFLINE,
        Rule::INVOICE_ONLINE => Invoice::CAPTURE_ONLINE
    ];

    /**
     * @param InvoiceHelper $invoiceHelper
     * @param TransactionFactory $transactionFactory
     * @param InvoiceSender $invoiceSender
     */
    public function __construct(
        protected InvoiceHelper $invoiceHelper,
        protected TransactionFactory $transactionFactory,
        protected InvoiceSender $invoiceSender
    ) {
    }

    /**
     * Creates the invoice for all items of the order.
     *
     * @param Order $order
     * @param string $type one of the invoice constants of the rule
     *
     * @return Invoice
     * @throws Exception
     */
    public function create(Order $order, string $type): Invoice
    {
        $invoice = $this->invoiceHelper->prepareInvoice($order);

        if ($invoice === null) {
            throw new LocalizedException(__('The invoice could not be prepared.'));
        }

        // without this check, Magento would record the payment of an invoice that has to stay open
        if ($type !== Rule::INVOICE_PAID && ! $invoice->canCapture()) {
            throw new LocalizedException(__('The payment of this order cannot be captured.'));
        }

        $invoice->setData('requested_capture_case', self::CAPTURE_CASES[ $type ]);
        $invoice->register();
        $order->setData('is_in_process', true);

        $this->transactionFactory->create()->addObject($invoice)->addObject($order)->save();

        return $invoice;
    }

    /**
     * Sends the invoice to the customer.
     *
     * @param Invoice $invoice
     *
     * @return void
     * @throws Exception
     */
    public function send(Invoice $invoice): void
    {
        $this->invoiceSender->send($invoice);
    }
}
