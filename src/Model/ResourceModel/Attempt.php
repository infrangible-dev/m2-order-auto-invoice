<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Model\ResourceModel;

use FeWeDev\Base\Variables;
use Magento\Framework\App\ResourceConnection;

/**
 * Remembers the orders whose processing was started but not finished.
 *
 * These orders are not tried again, because a payment could have been captured before the error or the end of the
 * process, and a second try would charge the customer twice.
 */
class Attempt
{
    private const TABLE = 'infrangible_order_auto_invoice';

    /**
     * @param ResourceConnection $resourceConnection
     * @param Variables $variables
     */
    public function __construct(protected ResourceConnection $resourceConnection, protected Variables $variables)
    {
    }

    /**
     * Remembers the order before anything is done with it.
     *
     * Fails if the order is remembered already, so that no order is processed twice at the same time.
     *
     * @param int $orderId
     *
     * @return void
     */
    public function start(int $orderId): void
    {
        $this->resourceConnection->getConnection('sales')->insert($this->getTable(), ['order_id' => $orderId]);
    }

    /**
     * Forgets the order after everything is done.
     *
     * @param int $orderId
     *
     * @return void
     */
    public function finish(int $orderId): void
    {
        $this->resourceConnection->getConnection('sales')->delete($this->getTable(), ['order_id = ?' => $orderId]);
    }

    /**
     * Ends the transactions that are still open after an error.
     *
     * Magento only does this after exceptions, but not after errors of PHP. Everything that is saved later would get
     * lost, and the orders of captured payments would be processed again.
     *
     * @return void
     */
    public function rollBack(): void
    {
        foreach ([ResourceConnection::DEFAULT_CONNECTION, 'sales'] as $name) {
            $connection = $this->resourceConnection->getConnection($name);

            while ($connection->getTransactionLevel() > 0) {
                $connection->rollBack();
            }
        }
    }

    /**
     * Notes that the order got a comment about the error.
     *
     * @param int $orderId
     *
     * @return void
     */
    public function setReported(int $orderId): void
    {
        $this->resourceConnection->getConnection('sales')->update(
            $this->getTable(),
            ['is_reported' => 1],
            ['order_id = ?' => $orderId]
        );
    }

    /**
     * Returns the IDs of the orders whose processing ended without a result, for example as the process was killed.
     *
     * @return int[]
     */
    public function getInterruptedOrderIds(): array
    {
        $connection = $this->resourceConnection->getConnection('sales');

        $select = $connection->select();
        $select->from($this->getTable(), ['order_id']);
        $select->where('is_reported = 0');

        return array_map($this->variables->intValue(...), $connection->fetchCol($select));
    }

    /**
     * Returns the full name of the table.
     *
     * @return string
     */
    private function getTable(): string
    {
        return $this->resourceConnection->getTableName(self::TABLE, 'sales');
    }
}
