<?php

namespace Tests\Unit\Support;

use App\Support\Money;
use InvalidArgumentException;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    public function test_amounts_are_converted_to_integer_minor_units(): void
    {
        $this->assertSame(12000, Money::toMinor('120'));
        $this->assertSame(12000, Money::toMinor('120.00'));
        $this->assertSame(12005, Money::toMinor('120.05'));
        $this->assertSame(12050, Money::toMinor('120.5'));
        $this->assertSame(1, Money::toMinor('0.01'));
    }

    public function test_minor_units_are_converted_back_to_decimal_strings(): void
    {
        $this->assertSame('120.00', Money::toDecimal(12000));
        $this->assertSame('120.05', Money::toDecimal(12005));
        $this->assertSame('0.01', Money::toDecimal(1));
    }

    public function test_amounts_are_formatted_with_the_supported_currency(): void
    {
        $this->assertSame('USD 120.00', Money::format(12000));
        $this->assertSame('USD 1,234,567.89', Money::format(123456789));
        $this->assertSame('-USD 1.00', Money::format(-100));
    }

    public function test_invalid_amounts_are_rejected(): void
    {
        foreach (['1.234', '-1.00', '1,000.00', 'abc', ''] as $amount) {
            try {
                Money::toMinor($amount);
                $this->fail("Expected [{$amount}] to be rejected.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_only_the_supported_currency_is_accepted(): void
    {
        $this->assertSame('USD', Money::assertSupportedCurrency('usd'));

        $this->expectException(InvalidArgumentException::class);
        Money::assertSupportedCurrency('KHR');
    }
}
