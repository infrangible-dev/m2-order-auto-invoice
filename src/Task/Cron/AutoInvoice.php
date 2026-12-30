<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Task\Cron;

use Infrangible\Task\Cron\Base;
use Infrangible\OrderAutoInvoice\Traits\Task;

/**
 * The cron job task_order_auto_invoice, which creates the invoices and shipments.
 */
class AutoInvoice extends Base
{
    use Task;
}
