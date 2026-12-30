<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Block\Adminhtml\Form\Field;

use Infrangible\Core\Model\Config\Source\Order\Statuses;
use Magento\Framework\View\Element\Context;

/**
 * Select field with the order statuses.
 */
class Status extends AbstractField
{
    /**
     * @param Context $context
     * @param Statuses $statuses
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(Context $context, protected Statuses $statuses, array $data = [])
    {
        parent::__construct($context, $data);
    }

    /**
     * Returns the order statuses, which start with an empty option.
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     */
    protected function getFieldOptions(): array
    {
        return $this->statuses->toOptionArray();
    }
}
