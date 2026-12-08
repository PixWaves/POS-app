<?php

namespace Tests\Unit;

use App\Support\MoneyFormat;
use PHPUnit\Framework\TestCase;

class MoneyFormatTest extends TestCase
{
    public function test_whole_amounts_do_not_show_unnecessary_decimal_zeroes(): void
    {
        self::assertSame('31,746', MoneyFormat::display(31746.00));
        self::assertSame('475', MoneyFormat::display(475.00));
        self::assertSame('475.50', MoneyFormat::display(475.50));
        self::assertSame('475.25', MoneyFormat::display(475.25));
    }
}
