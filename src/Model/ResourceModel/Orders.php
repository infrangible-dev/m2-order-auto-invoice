<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Model\ResourceModel;

use FeWeDev\Base\Variables;
use Infrangible\OrderAutoInvoice\Model\Rule;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Sales\Model\Order;

/**
 * Finds the orders of a rule.
 */
class Orders
{
    /** States whose orders are never processed; an order on hold waits until it is released. */
    private const EXCLUDED_STATES = [
        Order::STATE_CANCELED,
        Order::STATE_CLOSED,
        Order::STATE_COMPLETE,
        Order::STATE_HOLDED,
        Order::STATE_PAYMENT_REVIEW
    ];

    /**
     * @param ResourceConnection $resourceConnection
     * @param Variables $variables
     */
    public function __construct(protected ResourceConnection $resourceConnection, protected Variables $variables)
    {
    }

    /**
     * Returns the IDs of the next orders after an order ID.
     *
     * Orders with an invoice do not get another one, and orders with a shipment do not get another one, as someone
     * processes them by hand. Orders with an unfinished attempt are left out.
     *
     * @param int $storeId
     * @param Rule $rule
     * @param string $from
     * @param int $afterOrderId
     * @param int $limit
     *
     * @return int[]
     */
    public function getOrderIds(int $storeId, Rule $rule, string $from, int $afterOrderId, int $limit): array
    {
        $connection = $this->resourceConnection->getConnection('sales');

        $select = $connection->select();
        $select->from(['sales_order' => $this->getTable('sales_order')], ['entity_id']);
        $select->join(
            ['payment' => $this->getTable('sales_order_payment')],
            'payment.parent_id = sales_order.entity_id',
            []
        );
        $this->joinMissing($select, 'infrangible_order_auto_invoice', 'attempt');
        $select->where('attempt.order_id IS NULL');
        $select->where('sales_order.entity_id > ?', $afterOrderId);
        $select->where('sales_order.store_id = ?', $storeId);
        $select->where('sales_order.created_at >= ?', $from);
        $select->where('sales_order.status = ?', $rule->status);
        $select->where('sales_order.state NOT IN (?)', self::EXCLUDED_STATES);
        $select->where('payment.method = ?', $rule->method);

        $conditions = [];

        if ($rule->isInvoiced()) {
            $this->joinMissing($select, 'sales_invoice', 'invoice');
            $conditions[] = 'invoice.order_id IS NULL';
        }

        if ($rule->isShipped) {
            $this->joinMissing($select, 'sales_shipment', 'shipment');
            $conditions[] = '(shipment.order_id IS NULL AND sales_order.is_virtual = 0)';
        }

        $select->where(implode(' OR ', $conditions));
        $select->group('sales_order.entity_id');
        $select->order('sales_order.entity_id ASC');
        $select->limit($limit);

        return array_map($this->variables->intValue(...), $connection->fetchCol($select));
    }

    /**
     * Joins the rows of another table that belong to the orders, if there are any.
     *
     * @param Select $select
     * @param string $table
     * @param string $alias
     *
     * @return void
     */
    private function joinMissing(Select $select, string $table, string $alias): void
    {
        $select->joinLeft([$alias => $this->getTable($table)], $alias . '.order_id = sales_order.entity_id', []);
    }

    /**
     * Returns the full name of a table.
     *
     * @param string $table
     *
     * @return string
     */
    private function getTable(string $table): string
    {
        return $this->resourceConnection->getTableName($table, 'sales');
    }
}
