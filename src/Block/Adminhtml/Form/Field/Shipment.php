<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Block\Adminhtml\Form\Field;

/**
 * Select field that tells whether a shipment is created.
 */
class Shipment extends AbstractField
{
    /**
     * Returns the options "No" and "Yes".
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     */
    protected function getFieldOptions(): array
    {
        return [
            ['value' => '0', 'label' => __('No')->render()],
            ['value' => '1', 'label' => __('Yes')->render()]
        ];
    }
}
