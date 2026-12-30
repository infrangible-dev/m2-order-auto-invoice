<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Model\Config\Backend;

use DateTime;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

/**
 * Date of the first orders that are processed. An empty date becomes the current day when the module is enabled, so
 * that old orders do not get invoices all at once.
 */
class OrdersFrom extends Value
{
    /**
     * Sets the current day, if the module is enabled without date, and checks the date.
     *
     * @return OrdersFrom
     * @throws LocalizedException
     */
    public function beforeSave(): OrdersFrom
    {
        $value = $this->getData('value');
        $value = is_string($value) ? trim($value) : '';

        if ($value === '' && $this->getFieldsetDataValue('enabled')) {
            $value = date('Y-m-d');
        }

        if ($value !== '') {
            $date = DateTime::createFromFormat('!Y-m-d', $value);

            if ($date === false || $date->format('Y-m-d') !== $value) {
                throw new LocalizedException(
                    __('Please enter the date of the first orders as year-month-day, for example 2026-01-31.')
                );
            }
        }

        $this->setData('value', $value);

        parent::beforeSave();

        return $this;
    }
}
