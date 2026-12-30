<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Block\Adminhtml\Form\Field;

use Infrangible\Core\Model\Config\Source\Payment\ActiveMethodsAllStores;
use Magento\Framework\View\Element\Context;

/**
 * Select field with the payment methods.
 */
class Method extends AbstractField
{
    /**
     * @param Context $context
     * @param ActiveMethodsAllStores $methods
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(Context $context, protected ActiveMethodsAllStores $methods, array $data = [])
    {
        parent::__construct($context, $data);
    }

    /**
     * Returns the payment methods. The empty option at the beginning is also shown for a method that is not active.
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     */
    protected function getFieldOptions(): array
    {
        return $this->methods->toOptionArray();
    }
}
