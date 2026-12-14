<?php

declare(strict_types=1);

namespace Tests\Domain\Commande;

use App\Domain\Commande\ToleranceService;
use App\Exceptions\RegleMetierException;
use App\Models\Socle\ProduitModel;
use PHPUnit\Framework\TestCase;

/**
 * Faux modèle : aucune connexion à la base de données.
 */
class FauxProduitModel extends ProduitModel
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
        return $this->produits[$id] ?? null;
    }
}

final class ToleranceServiceTest extends TestCase
{
    private ToleranceService $service;

    protected function setUp(): void
    {
        if (! extension_loaded('bcmath')) {
            $this->markTestSkipped("L'extension PHP bcmath est requise.");
        }

        $this->service = new ToleranceService(new FauxProduitModel([
            1 => ['id_produit' => 1, 'surplus_autorise' => 1, 'tolerance_pct' => '20.00', 'actif' => 1], // sucre
            2 => ['id_produit' => 2, 'surplus_autorise' => 0, 'tolerance_pct' => '0.00',  'actif' => 1], // ordinateur
            3 => ['id_produit' => 3, 'surplus_autorise' => 1, 'tolerance_pct' => '0.00',  'actif' => 1], // surplus, tolérance 0
            4 => ['id_produit' => 4, 'surplus_autorise' => 1, 'tolerance_pct' => '10.00', 'actif' => 1], // 10 %
            5 => ['id_produit' => 5, 'surplus_autorise' => 1, 'tolerance_pct' => '20.00', 'actif' => 0], // inactif
        ]));
    }

    public function testSucreSurplusAutoriseTolerance20Pct(): void
    {
        $this->assertSame('12.000', $this->service->maxAccepte(1, '10'));
    }

    public function testOrdinateurSurplusNonAutorise(): void
    {
        $this->assertSame('10.000', $this->service->maxAccepte(2, '10'));
    }

    public function testSurplusAutoriseToleranceZeroEgaleLaCommande(): void
    {
        $this->assertSame('10.000', $this->service->maxAccepte(3, '10'));
    }

    public function testPasDErreurDArrondi(): void
    {
        $this->assertSame('0.110', $this->service->maxAccepte(4, '0.1'));
    }

    public function testQuantiteDecimale(): void
    {
        $this->assertSame('13.800', $this->service->maxAccepte(1, '11.5'));
    }

    public function testProduitInexistantEstRefuse(): void
    {
        try {
            $this->service->maxAccepte(999, '10');
            $this->fail('Une RegleMetierException était attendue.');
        } catch (RegleMetierException $e) {
            $this->assertSame('PRODUIT_INTROUVABLE', $e->codeErreur());
        }
    }

    public function testProduitInactifEstRefuse(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->service->maxAccepte(5, '10');
    }

    public function testQuantiteNegativeEstRefusee(): void
    {
        try {
            $this->service->maxAccepte(1, '-5');
            $this->fail('Une RegleMetierException était attendue.');
        } catch (RegleMetierException $e) {
            $this->assertSame('QUANTITE_INVALIDE', $e->codeErreur());
        }
    }
}