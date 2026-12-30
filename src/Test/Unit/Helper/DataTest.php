<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\OrderAutoInvoice\Test\Unit\Helper;

use FeWeDev\Base\Json;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Infrangible\OrderAutoInvoice\Helper\Data;
use Infrangible\OrderAutoInvoice\Model\Rule;
use PHPUnit\Framework\TestCase;

/**
 * Tests the settings.
 */
class DataTest extends TestCase
{
    /**
     * Checks that the order of the rules is kept and incomplete rows are left out.
     *
     * @return void
     */
    public function testRules(): void
    {
        $rows = [
            ['method' => 'checkmo', 'status' => 'pending', 'invoice' => 'paid', 'shipment' => '1'],
            ['method' => 'provider', 'status' => 'processing', 'invoice' => 'online', 'shipment' => '0'],
            ['method' => 'provider', 'status' => 'processing', 'invoice' => 'none', 'shipment' => '1'],
            ['method' => 'later', 'status' => 'pending', 'invoice' => 'open'],
            ['method' => 'nothing', 'status' => 'pending', 'invoice' => 'none', 'shipment' => '0'],
            ['method' => '', 'status' => 'pending', 'invoice' => 'paid', 'shipment' => '1'],
            ['method' => 'no_status', 'status' => '', 'invoice' => 'paid', 'shipment' => '1'],
            ['method' => 'other_invoice', 'status' => 'pending', 'invoice' => 'other', 'shipment' => '1'],
            ['method' => 'no_invoice', 'status' => 'pending', 'shipment' => '1'],
            'text'
        ];

        $this->assertEquals(
            [
                new Rule('checkmo', 'pending', Rule::INVOICE_PAID, true),
                new Rule('provider', 'processing', Rule::INVOICE_ONLINE, false),
                new Rule('provider', 'processing', Rule::INVOICE_NONE, true),
                new Rule('later', 'pending', Rule::INVOICE_OPEN, false)
            ],
            $this->getSettings((string)json_encode($rows))->getRules(1)
        );
    }

    /**
     * Checks that a missing or broken setting has no rules.
     *
     * @return void
     */
    public function testNoRules(): void
    {
        $this->assertSame([], $this->getSettings('')->getRules(1));
        $this->assertSame([], $this->getSettings('[]')->getRules(1));
        $this->assertSame([], $this->getSettings('"text"')->getRules(1));
    }

    /**
     * Returns the settings with a value for all paths.
     *
     * @param string $value
     *
     * @return Data
     */
    private function getSettings(string $value): Data
    {
        $stores = $this->createStub(Stores::class);
        $stores->method('getStoreConfig')->willReturn($value);

        return new Data($stores, new Variables(), new Json());
    }
}
