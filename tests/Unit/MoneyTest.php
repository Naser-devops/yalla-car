<?php

namespace Tests\Unit;

use App\Services\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_fils_and_half_up_percentage_are_exact(): void
    {
        $this->assertSame(25501, Money::minor('25.501'));
        $this->assertSame('25.501', Money::decimal(25501));
        $this->assertSame(2550, Money::percentage(25501, '10.00'));
        $this->assertSame(1, Money::percentage(5, '10.00'));
    }

    public function test_excess_precision_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Money::minor('1.0001');
    }
}
