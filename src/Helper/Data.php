<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Helper;

use DateTime;
use DateTimeZone;
use Exception;
use FeWeDev\Base\Json;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Infrangible\OrderAutoInvoice\Model\Rule;

/**
 * The settings of the module.
 */
class Data
{
    private const CONFIG_PATH = 'infrangible_orderautoinvoice/';

    /**
     * @param Stores $storeHelper
     * @param Variables $variables
     * @param Json $json
     */
    public function __construct(
        protected Stores $storeHelper,
        protected Variables $variables,
        protected Json $json
    ) {
    }

    /**
     * Tells whether the orders of the store are processed.
     *
     * @param int $storeId
     *
     * @return bool
     */
    public function isEnabled(int $storeId): bool
    {
        return $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'general/enabled', false, $storeId);
    }

    /**
     * Returns the beginning of the first day whose orders are processed, in UTC, or null without a valid date.
     *
     * @param int $storeId
     *
     * @return string|null
     */
    public function getOrdersFrom(int $storeId): ?string
    {
        $value = $this->getValue('general/orders_from', $storeId);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $timezone = $this->variables->stringValue(
            $this->storeHelper->getStoreConfig('general/locale/timezone', 'UTC', false, $storeId)
        );

        try {
            $date = new DateTime($value, new DateTimeZone($timezone));
        } catch (Exception) {
            return null;
        }

        $date->setTimezone(new DateTimeZone('UTC'));

        return $date->format('Y-m-d H:i:s');
    }

    /**
     * Tells whether the customers get the invoices by email.
     *
     * @param int $storeId
     *
     * @return bool
     */
    public function isInvoiceSent(int $storeId): bool
    {
        return $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'general/send_invoice', false, $storeId);
    }

    /**
     * Tells whether the customers get the shipments by email.
     *
     * @param int $storeId
     *
     * @return bool
     */
    public function isShipmentSent(int $storeId): bool
    {
        return $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'general/send_shipment', false, $storeId);
    }

    /**
     * Returns the rules in their order. Incomplete rows and rows that create nothing are left out.
     *
     * @param int $storeId
     *
     * @return Rule[]
     */
    public function getRules(int $storeId): array
    {
        $setting = $this->getValue('general/rules', $storeId);
        $rows = $setting === '' ? null : $this->json->decode($setting);
        $rules = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rule = new Rule(
                $this->variables->stringValueOrDefault($row[ 'method' ] ?? null),
                $this->variables->stringValueOrDefault($row[ 'status' ] ?? null),
                $this->variables->stringValueOrDefault($row[ 'invoice' ] ?? null),
                $this->variables->stringValueOrDefault($row[ 'shipment' ] ?? null) === '1'
            );

            if ($rule->method === '' || $rule->status === '' || ! in_array($rule->invoice, Rule::INVOICES, true)) {
                continue;
            }

            if ($rule->isInvoiced() || $rule->isShipped) {
                $rules[] = $rule;
            }
        }

        return $rules;
    }

    /**
     * Returns a setting as string.
     *
     * @param string $path
     * @param int $storeId
     *
     * @return string
     */
    private function getValue(string $path, int $storeId): string
    {
        return trim(
            $this->variables->stringValue(
                $this->storeHelper->getStoreConfig(self::CONFIG_PATH . $path, '', false, $storeId)
            )
        );
    }
}
