<?php

use App\Domain\Socle\Decimal;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class DecimalTest extends CIUnitTestCase
{
    public function testAdditionExacte(): void
    {
        $this->assertSame('0.300', Decimal::ajouter('0.1', '0.2'));
    }

    public function testSoustractionEtPlancherAZero(): void
    {
        $this->assertSame('0.000', Decimal::maxZero(Decimal::soustraire('5', '8')));
    }

    public function testComparaison(): void
    {
        $this->assertSame(1, Decimal::comparer('10', '9.999'));
        $this->assertSame(0, Decimal::comparer('10.000', '10'));
        $this->assertSame(-1, Decimal::comparer('9.999', '10'));
    }

    public function testTropDeDecimalesRefuse(): void
    {
        $this->expectException(Throwable::class);

        Decimal::normaliser('1.2345');
    }
}
