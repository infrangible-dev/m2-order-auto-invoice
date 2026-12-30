<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Model;

/**
 * What is created for the orders with a payment method and an order status.
 */
class Rule
{
    /** No invoice is created. */
    public const INVOICE_NONE = 'none';

    /** The invoice stays open until the payment is captured. */
    public const INVOICE_OPEN = 'open';

    /** The invoice is paid, without asking the payment provider. */
    public const INVOICE_PAID = 'paid';

    /** The payment provider captures the payment. */
    public const INVOICE_ONLINE = 'online';

    public const INVOICES = [self::INVOICE_NONE, self::INVOICE_OPEN, self::INVOICE_PAID, self::INVOICE_ONLINE];

    /**
     * @param string $method
     * @param string $status
     * @param string $invoice
     * @param bool $isShipped
     */
    public function __construct(
        public readonly string $method,
        public readonly string $status,
        public readonly string $invoice,
        public readonly bool $isShipped
    ) {
    }

    /**
     * Tells whether the rule creates an invoice.
     *
     * @return bool
     */
    public function isInvoiced(): bool
    {
        return $this->invoice !== self::INVOICE_NONE;
    }
}
