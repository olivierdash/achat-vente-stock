<?php

namespace Tests\Domain\Stock;

use App\Domain\Stock\ReservationService;
use App\Domain\Stock\StockService;
use App\Exceptions\RegleMetierException;
use App\Models\Stock\ReservationModel;
use App\Models\Stock\StockModel;
use App\Models\Stock\MouvementStockModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Throwable;

if (! class_exists(RegleMetierException::class)) {
    class ReservationRegleMetierExceptionTestStub extends \RuntimeException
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

    class_alias(ReservationRegleMetierExceptionTestStub::class, RegleMetierException::class);
}

class ReservationStockModelForTest extends StockModel
{
    protected $DBGroup = 'tests';
}

class ReservationMouvementStockModelForTest extends MouvementStockModel
{
    protected $DBGroup = 'tests';
}

class ReservationModelForTest extends ReservationModel
{
    protected $DBGroup = 'tests';
}

/**
 * @internal
 */
final class ReservationServiceTest extends CIUnitTestCase
{
    private $reservationDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reservationDb = Database::connect('tests');
        foreach (['mouvement_stock', 'reservation', 'stock', 'utilisateur', 'departement', 'produit'] as $table) {
            $this->reservationDb->query(
                'DROP TABLE IF EXISTS ' . $this->reservationDb->protectIdentifiers($table, true),
            );
        }

        $this->reservationDb->query(
            'CREATE TABLE ' . $this->reservationDb->protectIdentifiers('stock', true) . ' (
                id_produit INTEGER PRIMARY KEY,
                disponible DECIMAL(12, 3) NOT NULL DEFAULT 0,
                reserve DECIMAL(12, 3) NOT NULL DEFAULT 0,
                en_route DECIMAL(12, 3) NOT NULL DEFAULT 0,
                quarantaine DECIMAL(12, 3) NOT NULL DEFAULT 0,
                a_retourner DECIMAL(12, 3) NOT NULL DEFAULT 0
            )',
        );
        $this->reservationDb->query(
            'CREATE TABLE ' . $this->reservationDb->protectIdentifiers('mouvement_stock', true) . ' (
                id_mouvement INTEGER PRIMARY KEY AUTOINCREMENT,
                id_produit INTEGER NOT NULL,
                compteur_source VARCHAR(20) NULL,
                compteur_cible VARCHAR(20) NULL,
                quantite DECIMAL(12, 3) NOT NULL CHECK (quantite > 0),
                type_document VARCHAR(30) NOT NULL,
                id_document INTEGER NOT NULL,
                id_utilisateur INTEGER NOT NULL,
                date_mouvement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
        );
        $this->reservationDb->query(
            'CREATE TABLE ' . $this->reservationDb->protectIdentifiers('utilisateur', true) . ' (
                id_utilisateur INTEGER PRIMARY KEY,
                nom VARCHAR(255) NOT NULL,
                id_departement INTEGER NOT NULL
            )',
        );
        $this->reservationDb->query(
            'CREATE TABLE ' . $this->reservationDb->protectIdentifiers('departement', true) . ' (
                id_departement INTEGER PRIMARY KEY,
                titre VARCHAR(255) NOT NULL
            )',
        );
        $this->reservationDb->query(
            'CREATE TABLE ' . $this->reservationDb->protectIdentifiers('produit', true) . ' (
                id_produit INTEGER PRIMARY KEY,
                code VARCHAR(30) NOT NULL,
                nom VARCHAR(150) NOT NULL,
                unite VARCHAR(30) NOT NULL
            )',
        );
        $this->reservationDb->query(
            'CREATE TABLE ' . $this->reservationDb->protectIdentifiers('reservation', true) . ' (
                id_reservation INTEGER PRIMARY KEY AUTOINCREMENT,
                id_produit INTEGER NOT NULL,
                quantite DECIMAL(12, 3) NOT NULL,
                id_demandeur INTEGER NOT NULL,
                id_departement INTEGER NOT NULL,
                motif VARCHAR(255) NULL,
                statut VARCHAR(20) NOT NULL DEFAULT "ACTIVE",
                date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                date_sortie DATETIME NULL
            )',
        );

        $this->reservationDb->table('utilisateur')->insert([
            'id_utilisateur' => 9,
            'nom' => 'Utilisateur test',
            'id_departement' => 4,
        ]);
        $this->reservationDb->table('departement')->insert([
            'id_departement' => 4,
            'titre' => 'Approvisionnement',
        ]);
        $this->reservationDb->table('produit')->insert([
            'id_produit' => 1,
            'code' => 'PROD-001',
            'nom' => 'Produit test',
            'unite' => 'kg',
        ]);
        $this->reservationDb->table('stock')->insert([
            'id_produit'  => 1,
            'disponible'  => '30',
            'reserve'     => '5',
            'en_route'    => '0',
            'quarantaine' => '0',
            'a_retourner' => '0',
        ]);
    }

    protected function tearDown(): void
    {
        foreach (['mouvement_stock', 'reservation', 'stock', 'utilisateur', 'departement', 'produit'] as $table) {
            $this->reservationDb->query(
                'DROP TABLE IF EXISTS ' . $this->reservationDb->protectIdentifiers($table, true),
            );
        }

        parent::tearDown();
    }

    public function testReserverAugmenteLeCompteurEtEnregistreLeDepartementDuDemandeur(): void
    {
        $idReservation = $this->service()->reserver(1, '10', 9, 'Préparation commande');

        $reservation = $this->reservationDb->table('reservation')
            ->where('id_reservation', $idReservation)
            ->get()
            ->getRowArray();

        $this->assertSame('15', (string) $this->stockRow()['reserve']);
        $this->assertSame(4, (int) $reservation['id_departement']);
        $this->assertSame('ACTIVE', $reservation['statut']);
        $this->assertSame(1, $this->reservationDb->table('mouvement_stock')->countAllResults());
    }

    public function testListerAjouteLesInformationsDuProduitEtDuDemandeur(): void
    {
        $this->service()->reserver(1, '10', 9, 'Préparation commande');

        $reservations = (new ReservationModelForTest())->lister();

        $this->assertCount(1, $reservations);
        $this->assertSame('PROD-001', $reservations[0]['code_produit']);
        $this->assertSame('Produit test', $reservations[0]['nom_produit']);
        $this->assertSame('Approvisionnement', $reservations[0]['nom_departement']);
    }

    public function testReserverUneQuantiteIndisponibleNeCreeNiReservationNiMouvement(): void
    {
        try {
            $this->service()->reserver(1, '30', 9, null);
            $this->fail('Une quantité supérieure au stock utilisable aurait dû être refusée.');
        } catch (RegleMetierException $e) {
            $this->assertSame('STOCK_INSUFFISANT', $e->codeErreur());
        }

        $this->assertSame(0, $this->reservationDb->table('reservation')->countAllResults());
        $this->assertSame(0, $this->reservationDb->table('mouvement_stock')->countAllResults());
        $this->assertSame('5', (string) $this->stockRow()['reserve']);
    }

    public function testConsommerRetireDabordLeReservePuisLeDisponible(): void
    {
        $idReservation = $this->service()->reserver(1, '10', 9, null);

        $this->service()->consommer($idReservation, 9);

        $reservation = $this->reservationDb->table('reservation')
            ->where('id_reservation', $idReservation)
            ->get()
            ->getRowArray();

        $this->assertSame('20', (string) $this->stockRow()['disponible']);
        $this->assertSame('5', (string) $this->stockRow()['reserve']);
        $this->assertSame('CONSOMMEE', $reservation['statut']);
        $this->assertSame(3, $this->reservationDb->table('mouvement_stock')->countAllResults());
    }

    public function testLibererNeGonflePasLeDisponibleEtUneReservationClotureeNePeutPasEtreConsommee(): void
    {
        $idReservation = $this->service()->reserver(1, '10', 9, null);

        $this->service()->liberer($idReservation, 9);

        $this->assertSame('30', (string) $this->stockRow()['disponible']);
        $this->assertSame('5', (string) $this->stockRow()['reserve']);

        try {
            $this->service()->consommer($idReservation, 9);
            $this->fail('Une réservation libérée ne peut pas être consommée.');
        } catch (RegleMetierException $e) {
            $this->assertSame('RESERVATION_NON_ACTIVE', $e->codeErreur());
        }
    }

    public function testEchecDuMouvementAnnuleLaReservationEtLeChangementDeStatut(): void
    {
        $idReservation = $this->service()->reserver(1, '10', 9, null);
        $movementTable = $this->reservationDb->protectIdentifiers('mouvement_stock', true);
        $this->reservationDb->query(
            "CREATE TRIGGER test_echec_mouvement_reservation
             BEFORE INSERT ON {$movementTable}
             WHEN NEW.compteur_source = 'RESERVE'
             BEGIN
                 SELECT RAISE(ABORT, 'échec simulé du mouvement');
             END",
        );

        try {
            $this->service()->liberer($idReservation, 9);
            $this->fail('L’échec du mouvement aurait dû annuler la libération.');
        } catch (Throwable) {
            $reservation = $this->reservationDb->table('reservation')
                ->where('id_reservation', $idReservation)
                ->get()
                ->getRowArray();

            $this->assertSame('ACTIVE', $reservation['statut']);
            $this->assertSame('15', (string) $this->stockRow()['reserve']);
            $this->assertSame(1, $this->reservationDb->table('mouvement_stock')->countAllResults());
        }
    }

    private function stockRow(): array
    {
        return $this->reservationDb->table('stock')->where('id_produit', 1)->get()->getRowArray();
    }

    private function service(): ReservationService
    {
        $stockService = new StockService(
            new ReservationStockModelForTest(),
            new ReservationMouvementStockModelForTest(),
        );

        return new ReservationService(new ReservationModelForTest(), $stockService);
    }
}
