<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Block\Adminhtml\Form\Field;

use Magento\Framework\View\Element\Html\Select;

/**
 * Select field in the table of the rules.
 */
abstract class AbstractField extends Select
{
    /**
     * Sets the name of the field, which the table calls.
     *
     * @param string $value
     *
     * @return AbstractField
     */
    public function setInputName(string $value): AbstractField
    {
        return $this->setData('name', $value);
    }

    /**
     * Sets the ID of the field, which the table calls.
     *
     * @param string $value
     *
     * @return AbstractField
     */
    public function setInputId(string $value): AbstractField
    {
        return $this->setId($value);
    }

    /**
     * Adds the options before the field is rendered.
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        $this->setOptions($this->getFieldOptions());

        return parent::_toHtml();
    }

    /**
     * Returns the options of the field.
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     */
    abstract protected function getFieldOptions(): array;
}
