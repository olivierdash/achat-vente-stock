<?php

use App\Domain\Demande\BesoinService;
use App\Domain\Stock\StockService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BesoinServiceTest extends CIUnitTestCase
{
    public function testCalculeLaQuantiteManquanteSansCompterEnRoute(): void
    {
        $service = new BesoinService($this->stockFactice([
            'disponible' => '30.000',
            'reserve'    => '5.000',
            'en_route'   => '40.000',
        ]));

        $this->assertSame('75.000', $service->calculerQuantiteAAcheter(1, '100'));
    }

    public function testRetourneZeroQuandLeStockDisponibleCouvreLeBesoin(): void
    {
        $service = new BesoinService($this->stockFactice([
            'disponible' => '100.000',
            'reserve'    => '20.000',
            'en_route'   => '0.000',
        ]));

        $this->assertSame('0.000', $service->calculerQuantiteAAcheter(1, '50'));
    }

    public function testStockInexistantRetourneLeBesoinComplet(): void
    {
        $service = new BesoinService($this->stockFactice([
            'disponible' => '0.000',
            'reserve'    => '0.000',
            'en_route'   => '0.000',
        ]));

        $this->assertSame('12.500', $service->calculerQuantiteAAcheter(1, '12.5'));
    }

    public function testQuantiteNulleRefusee(): void
    {
        $service = new BesoinService($this->stockFactice([
            'disponible' => '0.000',
            'reserve'    => '0.000',
            'en_route'   => '0.000',
        ]));

        $this->expectException(RegleMetierException::class);
        $this->expectExceptionMessage('supérieure à 0');

        $service->calculerQuantiteAAcheter(1, '0');
    }

    /**
     * @param array{disponible: string, reserve: string, en_route: string} $compteurs
     */
    private function stockFactice(array $compteurs): StockService
    {
        return new class ($compteurs) extends StockService {
            /**
             * @param array{disponible: string, reserve: string, en_route: string} $compteurs
             */
            public function __construct(private array $compteurs)
            {
            }

            public function lire(int $idProduit): array
            {
                return [
                    'id_produit'  => $idProduit,
                    'disponible'  => $this->compteurs['disponible'],
                    'reserve'     => $this->compteurs['reserve'],
                    'en_route'    => $this->compteurs['en_route'],
                    'quarantaine' => '0.000',
                    'a_retourner' => '0.000',
                    'utilisable'  => '0.000',
                ];
            }
        };
    }
}
