<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Block\Adminhtml\Form\Field;

use Infrangible\OrderAutoInvoice\Model\Rule;

/**
 * Select field with the kinds of invoices.
 */
class Invoice extends AbstractField
{
    /**
     * Returns the kinds of invoices.
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     */
    protected function getFieldOptions(): array
    {
        return [
            ['value' => Rule::INVOICE_NONE, 'label' => __('No')->render()],
            ['value' => Rule::INVOICE_PAID, 'label' => __('Paid')->render()],
            ['value' => Rule::INVOICE_OPEN, 'label' => __('Open')->render()],
            ['value' => Rule::INVOICE_ONLINE, 'label' => __('Capture Online')->render()]
        ];
    }
}
