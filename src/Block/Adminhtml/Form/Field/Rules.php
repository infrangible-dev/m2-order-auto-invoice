<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Block\Adminhtml\Form\Field;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Block;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\Html\Select;

/**
 * Table of the configuration with the rules.
 */
class Rules extends AbstractFieldArray
{
    private const COLUMNS = [
        'method' => Method::class,
        'status' => Status::class,
        'invoice' => Invoice::class,
        'shipment' => Shipment::class
    ];

    /** @var array<string, Select> */
    private array $renderers = [];

    /**
     * @param Context $context
     * @param Block $blockHelper
     * @param Variables $variables
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected Block $blockHelper,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Adds the columns.
     *
     * @return void
     * @throws LocalizedException
     */
    protected function _prepareToRender(): void
    {
        $labels = [
            'method' => __('Payment Method'),
            'status' => __('Order Status'),
            'invoice' => __('Create Invoice'),
            'shipment' => __('Create Shipment')
        ];

        foreach (self::COLUMNS as $column => $class) {
            $this->addColumn($column, ['label' => $labels[ $column ], 'renderer' => $this->getRenderer($class)]);
        }

        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add')->render();
    }

    /**
     * Selects the values of the row in the select fields.
     *
     * @param DataObject $row
     *
     * @return void
     * @throws LocalizedException
     */
    protected function _prepareArrayRow(DataObject $row): void
    {
        $attributes = [];

        foreach (self::COLUMNS as $column => $class) {
            $value = $this->variables->stringValueOrDefault($row->getData($column));
            $hash = $this->getRenderer($class)->calcOptionHash($value);

            $attributes[ 'option_' . $hash ] = 'selected="selected"';
        }

        $row->setData('option_extra_attrs', $attributes);
    }

    /**
     * Returns the block that renders a select field.
     *
     * @param string $class
     *
     * @return Select
     * @throws LocalizedException
     *
     * @phpstan-param class-string<Select> $class
     */
    private function getRenderer(string $class): Select
    {
        if (! isset($this->renderers[ $class ])) {
            $renderer = $this->blockHelper->createChildBlock(
                $this,
                $class,
                ['is_render_to_js_template' => true, 'extra_params' => 'style="width:150px;"']
            );

            if (! $renderer instanceof Select) {
                throw new LocalizedException(__('Could not create the select field.'));
            }

            $this->renderers[ $class ] = $renderer;
        }

        return $this->renderers[ $class ];
    }
}
