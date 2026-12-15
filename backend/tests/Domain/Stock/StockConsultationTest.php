<?php

namespace Tests\Domain\Stock;

use App\Models\Stock\MouvementStockModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

class MouvementStockModelForConsultationTest extends MouvementStockModel
{
    protected $DBGroup = 'tests';
}

/**
 * @internal
 */
final class StockConsultationTest extends CIUnitTestCase
{
    private $stockDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stockDb = Database::connect('tests');
        $table = $this->stockDb->protectIdentifiers('mouvement_stock', true);
        $this->stockDb->query("DROP TABLE IF EXISTS {$table}");
        $this->stockDb->query(
            "CREATE TABLE {$table} (
                id_mouvement INTEGER PRIMARY KEY AUTOINCREMENT,
                id_produit INTEGER NOT NULL,
                compteur_source VARCHAR(20) NULL,
                compteur_cible VARCHAR(20) NULL,
                quantite DECIMAL(12, 3) NOT NULL,
                type_document VARCHAR(30) NOT NULL,
                id_document INTEGER NOT NULL,
                id_utilisateur INTEGER NOT NULL,
                date_mouvement DATETIME NOT NULL
            )",
        );
    }

    protected function tearDown(): void
    {
        $table = $this->stockDb->protectIdentifiers('mouvement_stock', true);
        $this->stockDb->query("DROP TABLE IF EXISTS {$table}");

        parent::tearDown();
    }

    public function testListerFiltreParProduitEtParPeriode(): void
    {
        $this->ajouterMouvement(1, '2026-12-10 10:00:00');
        $this->ajouterMouvement(1, '2026-12-11 11:00:00');
        $this->ajouterMouvement(2, '2026-12-11 12:00:00');

        $mouvements = (new MouvementStockModelForConsultationTest())->lister(
            1,
            '2026-12-10',
            '2026-12-11',
        );

        $this->assertCount(2, $mouvements);
        $this->assertSame('2026-12-11 11:00:00', $mouvements[0]['date_mouvement']);
        $this->assertSame(1, (int) $mouvements[0]['id_produit']);
        $this->assertSame('2026-12-10 10:00:00', $mouvements[1]['date_mouvement']);
    }

    public function testListerSansFiltresRetourneTousLesMouvementsDuPlusRecentAuPlusAncien(): void
    {
        $this->ajouterMouvement(1, '2026-12-10 10:00:00');
        $this->ajouterMouvement(2, '2026-12-11 12:00:00');

        $mouvements = (new MouvementStockModelForConsultationTest())->lister();

        $this->assertCount(2, $mouvements);
        $this->assertSame('2026-12-11 12:00:00', $mouvements[0]['date_mouvement']);
    }

    private function ajouterMouvement(int $idProduit, string $date): void
    {
        $this->stockDb->table('mouvement_stock')->insert([
            'id_produit'      => $idProduit,
            'compteur_source' => null,
            'compteur_cible'  => 'DISPONIBLE',
            'quantite'        => '1.000',
            'type_document'   => 'BR',
            'id_document'     => 1,
            'id_utilisateur'  => 1,
            'date_mouvement'  => $date,
        ]);
    }
}
