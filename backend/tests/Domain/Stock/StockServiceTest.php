<?php

namespace Tests\Domain\Stock;

use App\Domain\Stock\StockService;
use App\Exceptions\RegleMetierException;
use App\Models\Stock\MouvementStockModel;
use App\Models\Stock\StockModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Throwable;

if (! class_exists(RegleMetierException::class)) {
    class RegleMetierExceptionTestStub extends \RuntimeException
    {
        public function __construct(
            private string $codeErreur,
            string $message,
            private int $statutHttp = 422,
        ) {
            parent::__construct($message);
        }

        public function codeErreur(): string
        {
            return $this->codeErreur;
        }

        public function statutHttp(): int
        {
            return $this->statutHttp;
        }
    }

    class_alias(RegleMetierExceptionTestStub::class, RegleMetierException::class);
}

class StockModelForTest extends StockModel
{
    protected $DBGroup = 'tests';
}

class MouvementStockModelForTest extends MouvementStockModel
{
    protected $DBGroup = 'tests';
}

/**
 * @internal
 */
final class StockServiceTest extends CIUnitTestCase
{
    private $stockDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stockDb = Database::connect('tests');
        $stockTable = $this->stockDb->protectIdentifiers('stock', true);
        $movementTable = $this->stockDb->protectIdentifiers('mouvement_stock', true);

        $this->stockDb->query("DROP TABLE IF EXISTS {$movementTable}");
        $this->stockDb->query("DROP TABLE IF EXISTS {$stockTable}");
        $this->stockDb->query(
            "CREATE TABLE {$stockTable} (
                id_produit INTEGER PRIMARY KEY,
                disponible DECIMAL(12, 3) NOT NULL DEFAULT 0,
                reserve DECIMAL(12, 3) NOT NULL DEFAULT 0,
                en_route DECIMAL(12, 3) NOT NULL DEFAULT 0,
                quarantaine DECIMAL(12, 3) NOT NULL DEFAULT 0,
                a_retourner DECIMAL(12, 3) NOT NULL DEFAULT 0
            )",
        );
        $this->stockDb->query(
            "CREATE TABLE {$movementTable} (
                id_mouvement INTEGER PRIMARY KEY AUTOINCREMENT,
                id_produit INTEGER NOT NULL,
                compteur_source VARCHAR(20) NULL,
                compteur_cible VARCHAR(20) NULL,
                quantite DECIMAL(12, 3) NOT NULL CHECK (quantite > 0),
                type_document VARCHAR(30) NOT NULL,
                id_document INTEGER NOT NULL,
                id_utilisateur INTEGER NOT NULL,
                date_mouvement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
        );
    }

    protected function tearDown(): void
    {
        $stockTable = $this->stockDb->protectIdentifiers('stock', true);
        $movementTable = $this->stockDb->protectIdentifiers('mouvement_stock', true);
        $this->stockDb->query("DROP TABLE IF EXISTS {$movementTable}");
        $this->stockDb->query("DROP TABLE IF EXISTS {$stockTable}");

        parent::tearDown();
    }

    public function testLireRetourneLesCinqCompteursEtLeStockUtilisable(): void
    {
        $this->insertStock(30, 5, 40, 2, 1);

        $stock = $this->stockService()->lire(1);

        $this->assertSame('30', $stock['disponible']);
        $this->assertSame('5', $stock['reserve']);
        $this->assertSame('40', $stock['en_route']);
        $this->assertSame('2', $stock['quarantaine']);
        $this->assertSame('1', $stock['a_retourner']);
        $this->assertSame('65.000', $stock['utilisable']);
    }

    public function testDeplacerMetAJourLeCompteurEtLeJournalDansLaMemeTransaction(): void
    {
        $this->insertStock(0);

        $this->stockService()->deplacer(1, null, 'DISPONIBLE', '12.5', 'BR', 7, 9);

        $this->assertSame('12.5', (string) $this->stockRow()['disponible']);
        $this->assertSame(1, $this->stockDb->table('mouvement_stock')->countAllResults());

        $mouvement = $this->stockDb->table('mouvement_stock')->get()->getRowArray();
        $this->assertNull($mouvement['compteur_source']);
        $this->assertSame('DISPONIBLE', $mouvement['compteur_cible']);
        $this->assertSame('BR', $mouvement['type_document']);
        $this->assertSame('12.5', (string) $mouvement['quantite']);
    }

    public function testDeplacementRefuseUnRetraitSuperieurAuStockEtNeJournalisePas(): void
    {
        $this->insertStock(30, 5);

        $this->expectException(RegleMetierException::class);
        try {
            $this->stockService()->deplacer(1, 'DISPONIBLE', null, '26', 'BR', 7, 9);
        } catch (RegleMetierException $e) {
            $this->assertSame('STOCK_INSUFFISANT', $e->codeErreur());
            $this->assertSame('30', (string) $this->stockRow()['disponible']);
            $this->assertSame(0, $this->stockDb->table('mouvement_stock')->countAllResults());
            throw $e;
        }
    }

    public function testReservationNePeutPasDepasserLeDisponible(): void
    {
        $this->insertStock(30, 5);

        try {
            $this->stockService()->deplacer(1, null, 'RESERVE', '26', 'RESERVATION', 7, 9);
            $this->fail('Une réservation supérieure au disponible aurait dû être refusée.');
        } catch (RegleMetierException $e) {
            $this->assertSame('RESERVE_SUPERIEUR_DISPONIBLE', $e->codeErreur());
        }

        $this->assertSame('5', (string) $this->stockRow()['reserve']);
        $this->assertSame(0, $this->stockDb->table('mouvement_stock')->countAllResults());
    }

    public function testLireRefuseUneReservationDejaSuperieureAuDisponible(): void
    {
        $this->insertStock(30, 31);

        try {
            $this->stockService()->lire(1);
            $this->fail('Une réservation supérieure au disponible aurait dû être refusée.');
        } catch (RegleMetierException $e) {
            $this->assertSame('RESERVE_SUPERIEUR_DISPONIBLE', $e->codeErreur());
        }
    }

    public function testEchecDeLaDestinationAnnuleLeRetraitDeLaSource(): void
    {
        $this->insertStock(30, 20);

        try {
            $this->stockService()->deplacer(1, 'DISPONIBLE', 'RESERVE', '6', 'RESERVATION', 7, 9);
            $this->fail('La réservation aurait dû dépasser le disponible après le retrait.');
        } catch (RegleMetierException $e) {
            $this->assertSame('RESERVE_SUPERIEUR_DISPONIBLE', $e->codeErreur());
        }

        $stock = $this->stockRow();
        $this->assertSame('30', (string) $stock['disponible']);
        $this->assertSame('20', (string) $stock['reserve']);
        $this->assertSame(0, $this->stockDb->table('mouvement_stock')->countAllResults());
    }

    public function testEchecDuJournalAnnuleLeChangementDuCompteur(): void
    {
        $this->insertStock(0);
        $movementTable = $this->stockDb->protectIdentifiers('mouvement_stock', true);
        $this->stockDb->query(
            "CREATE TRIGGER test_echec_journal
             BEFORE INSERT ON {$movementTable}
             WHEN NEW.type_document = 'ECHEC'
             BEGIN
                 SELECT RAISE(ABORT, 'échec simulé du journal');
             END",
        );

        try {
            $this->stockService()->deplacer(1, null, 'DISPONIBLE', '10', 'ECHEC', 7, 9);
            $this->fail('L’échec du journal aurait dû interrompre le déplacement.');
        } catch (Throwable $e) {
            $this->assertSame('0', (string) $this->stockRow()['disponible']);
            $this->assertSame(0, $this->stockDb->table('mouvement_stock')->countAllResults());
        }
    }

    private function insertStock(
        int|float $disponible,
        int|float $reserve = 0,
        int|float $enRoute = 0,
        int|float $quarantaine = 0,
        int|float $aRetourner = 0,
    ): void {
        $this->stockDb->table('stock')->insert([
            'id_produit'  => 1,
            'disponible'  => $disponible,
            'reserve'     => $reserve,
            'en_route'    => $enRoute,
            'quarantaine' => $quarantaine,
            'a_retourner' => $aRetourner,
        ]);
    }

    private function stockRow(): array
    {
        return $this->stockDb->table('stock')->where('id_produit', 1)->get()->getRowArray();
    }

    private function stockService(): StockService
    {
        return new StockService(new StockModelForTest(), new MouvementStockModelForTest());
    }
}
