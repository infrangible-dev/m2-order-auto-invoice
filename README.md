# Infrangible Automatic Invoices

Creates the invoices and shipments of orders automatically, so that nobody has to do it by hand in the admin. Rules
decide for every payment method and order status what is created.

## Rules

Each rule has a payment method, an order status, the kind of invoice, and whether a shipment is created:

| Invoice        | Result                                                                        |
|----------------|-------------------------------------------------------------------------------|
| No             | No invoice, for a rule that only creates shipments                            |
| Paid           | The whole amount is recorded as received, without asking the payment provider |
| Open           | The invoice waits until the payment is recorded                               |
| Capture Online | The payment provider captures the authorized payment and charges the customer |

"Open" is useful with [Pay on Invoice](https://www.infrangible.dev/modules/payment-invoice), for example.

Magento always records invoices of offline payment methods like "Check / Money order" as paid, so "Open" and "Capture
Online" cannot be saved for them. Choose an order status for them that an order only gets after the payment arrived.

The rules are used in their order. An invoice changes the status of the order, normally to "Processing", so a later rule
for this status can create the shipment in the same run.

## Which orders are processed

- **From a set date on:** older orders are kept. When the module is enabled without a date, the current day is set.
- **With all items:** the invoice and the shipment contain everything that was ordered. Orders that already have an
  invoice do not get another one, and orders that already have a shipment do not get another one.
- **Not** canceled, closed or completed orders, and not orders on hold or in payment review.

Customers get the invoice and the shipment by email. Both can be switched off.

## Errors

An order is only tried once, because the payment could have been captured before the error, and a second try could
charge the customer twice. The order gets a comment with the error that only admin users see. The error is also in the
log and the error summary of the task. Check the payment and create the missing documents by hand.

This also applies to orders whose processing was interrupted, for example by a restart of the server.

## Several inventory sources

With several sources, Magento books the automatic shipments from the default source. If the orders are shipped from
different sources, use rules without shipments and create the shipments by hand.

## Configuration

Stores > Configuration > Infrangible Solutions > Automatic Invoices, per store view. The module is disabled by default.

| Setting                 | Description                                                                       |
|-------------------------|-----------------------------------------------------------------------------------|
| Enabled                 | Creates the invoices and shipments                                                |
| Process Orders From     | Date of the first orders that are processed, for example 2026-01-31               |
| Rules                   | Payment method, order status, invoice and shipment                                |
| Send Invoices by Email  | Sends the created invoices, if invoice emails are enabled under Sales Emails      |
| Send Shipments by Email | Sends the created shipments, if shipment emails are enabled under Sales Emails    |

## Running

The cron job `task_order_auto_invoice` runs every 15 minutes. This can be changed under Stores > Configuration > Tasks >
Automatic Invoices. Infrangible Solutions > Tasks > Runs lists the runs with their logs.

To see which orders would be processed without changing them:

```bash
bin/magento task:order_auto_invoice --console --test
```

`--store_code=<code>` limits a run to one store view.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-order-auto-invoice
bin/magento module:enable Infrangible_OrderAutoInvoice
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible Automatic Invoices is licensed under the MIT License - see the LICENSE file for details.
