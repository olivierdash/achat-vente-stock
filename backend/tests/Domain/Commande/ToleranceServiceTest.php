<?php

declare(strict_types=1);

namespace Tests\Domain\Commande;

use App\Domain\Commande\ToleranceService;
use App\Exceptions\RegleMetierException;
use App\Models\Socle\ProduitModel;
use CodeIgniter\Test\CIUnitTestCase;

class FakeProduitToleranceModel extends ProduitModel
{
    /** @var array<int, array<string, mixed>> */
    private array $produits;

    /** @param array<int, array<string, mixed>> $produits */
    public function __construct(array $produits)
    {
        $this->produits = $produits;
    }

    public function find($id = null)
    {
        return $this->produits[(int) $id] ?? null;
    }
}

/**
 * @internal
 */
final class ToleranceServiceTest extends CIUnitTestCase
{
    private ToleranceService $service;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('bcmath')) {
            $this->markTestSkipped("L'extension PHP bcmath est requise.");
        }

        $this->service = new ToleranceService(new FakeProduitToleranceModel([
            1 => ['id_produit' => 1, 'surplus_autorise' => true, 'tolerance_pct' => '20.00', 'actif' => true],
            2 => ['id_produit' => 2, 'surplus_autorise' => false, 'tolerance_pct' => '20.00', 'actif' => true],
            3 => ['id_produit' => 3, 'surplus_autorise' => true, 'tolerance_pct' => '0.00', 'actif' => true],
            4 => ['id_produit' => 4, 'surplus_autorise' => true, 'tolerance_pct' => '20.00', 'actif' => false],
        ]));
    }

    public function testAppliqueLaToleranceQuandLeSurplusEstAutorise(): void
    {
        $this->assertSame('12.000', $this->service->maxAccepte(1, '10.000'));
    }

    public function testIgnoreLaToleranceQuandLeSurplusEstInterdit(): void
    {
        $this->assertSame('10.000', $this->service->maxAccepte(2, '10.000'));
    }

    public function testUneToleranceNulleNeChangePasLaCommande(): void
    {
        $this->assertSame('10.000', $this->service->maxAccepte(3, '10'));
    }

    public function testConserveLaPrecisionSansArrondiFlottant(): void
    {
        $this->assertSame('0.110', $this->service->maxAccepte(1, '0.1'));
    }

    public function testRefuseUnProduitIntrouvable(): void
    {
        try {
            $this->service->maxAccepte(99, '10.000');
            $this->fail('Le produit absent aurait dû être refusé.');
        } catch (RegleMetierException $e) {
            $this->assertSame('PRODUIT_INTROUVABLE', $e->codeErreur());
            $this->assertSame(404, $e->statutHttp());
        }
    }

    public function testRefuseUnProduitInactif(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->expectExceptionMessage('Produit introuvable.');

        $this->service->maxAccepte(4, '10');
    }

    public function testRefuseUneQuantiteNulleOuInvalide(): void
    {
        foreach (['0', '-1', '1.2345', 'abc'] as $quantite) {
            try {
                $this->service->maxAccepte(1, $quantite);
                $this->fail("La quantité {$quantite} aurait dû être refusée.");
            } catch (RegleMetierException $e) {
                $this->assertSame('QUANTITE_INVALIDE', $e->codeErreur());
            }
        }
    }
}
