<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Model;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Shipment as ShipmentHelper;
use Magento\Framework\DB\TransactionFactory;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Shipment;
use Magento\Sales\Model\Order\Shipment\OrderRegistrarInterface;
use Magento\Sales\Model\Order\Shipment\Sender\EmailSender;

/**
 * Creates the shipment of an order.
 */
class ShipmentCreator
{
    /**
     * @param ShipmentHelper $shipmentHelper
     * @param OrderRegistrarInterface $orderRegistrar
     * @param TransactionFactory $transactionFactory
     * @param EmailSender $emailSender
     * @param Variables $variables
     */
    public function __construct(
        protected ShipmentHelper $shipmentHelper,
        protected OrderRegistrarInterface $orderRegistrar,
        protected TransactionFactory $transactionFactory,
        protected EmailSender $emailSender,
        protected Variables $variables
    ) {
    }

    /**
     * Creates the shipment for all items of the order.
     *
     * @param Order $order
     *
     * @return Shipment
     * @throws Exception
     */
    public function create(Order $order): Shipment
    {
        $shipment = $this->shipmentHelper->prepareShipment($order, $this->getQuantities($order));

        // unlike Shipment::register(), this includes the items of a bundle, without which the order is not completed
        $this->orderRegistrar->register($order, $shipment);
        $order->setData('is_in_process', true);

        $this->transactionFactory->create()->addObject($shipment)->addObject($order)->save();

        return $shipment;
    }

    /**
     * Returns the quantities that are not shipped yet, as Magento leaves out all items without a quantity.
     *
     * The children of configurable products and of bundles that are shipped together follow their parent.
     *
     * @param Order $order
     *
     * @return array<int, float>
     */
    private function getQuantities(Order $order): array
    {
        $quantities = [];

        foreach ($order->getAllItems() as $item) {
            $quantity = (float)$item->getQtyToShip();

            if ($quantity > 0 && ! $item->isDummy(true)) {
                $quantities[ $this->variables->intValue($item->getId()) ] = $quantity;
            }
        }

        return $quantities;
    }

    /**
     * Sends the shipment to the customer.
     *
     * @param Order $order
     * @param Shipment $shipment
     *
     * @return void
     * @throws Exception
     */
    public function send(Order $order, Shipment $shipment): void
    {
        $this->emailSender->send($order, $shipment);
    }
}
