<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Console\Command;

use Infrangible\Task\Console\Command\Task;

/**
 * The command task:order_auto_invoice, which creates the invoices and shipments.
 */
class AutoInvoice extends Task
{
    use \Infrangible\OrderAutoInvoice\Traits\Task;

    /**
     * Returns the class of the script that runs the task.
     *
     * @return string
     */
    protected function getClassName(): string
    {
        return Script\AutoInvoice::class;
    }

    /**
     * Returns the description of the command.
     *
     * @return string
     */
    protected function getCommandDescription(): string
    {
        return 'Create the invoices and shipments of orders';
    }
}
