<?php

declare(strict_types=1);

namespace Tests\Domain\Stock;

use App\Domain\Stock\QuarantaineService;
use App\Domain\Stock\SuiviQuarantaine;
use App\Exceptions\RegleMetierException;
use App\Models\Stock\LotQuarantaineModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use RuntimeException;

final class LotQuarantaineModelForTest extends LotQuarantaineModel
{
    protected $DBGroup = 'tests';
}

final class FauxStockQuarantaine
{
    public array $appels = [];
    public array $compteurs = [
        'DISPONIBLE'  => '4.000',
        'QUARANTAINE' => '1.000',
        'EN_ROUTE'    => '1.000',
        'A_RETOURNER' => '0.000',
    ];
    public bool $echouer = false;

    public function deplacer(
        int $idProduit,
        ?string $source,
        ?string $cible,
        string $quantite,
        string $typeDocument,
        int $idDocument,
        int $idUtilisateur,
    ): void {
        $this->appels[] = compact(
            'idProduit',
            'source',
            'cible',
            'quantite',
            'typeDocument',
            'idDocument',
            'idUtilisateur',
        );

        if ($this->echouer) {
            throw new RuntimeException('Échec simulé du mouvement.');
        }

        if ($source !== null) {
            $this->compteurs[$source] = bcsub($this->compteurs[$source], $quantite, 3);
        }
        if ($cible !== null) {
            $this->compteurs[$cible] = bcadd($this->compteurs[$cible], $quantite, 3);
        }
    }
}

final class FauxReceptionQuarantaine
{
    public array $appels = [];

    public function accepterApresQuarantaine(int $idBcLigne, string $quantite, int $idUtilisateur): string
    {
        $this->appels[] = compact('idBcLigne', 'quantite', 'idUtilisateur');

        return '1.000';
    }
}

final class FauxRetourQuarantaine
{
    public array $appels = [];

    public function creerRetour(int $idBrLigne, string $quantite, string $motif): int
    {
        $this->appels[] = compact('idBrLigne', 'quantite', 'motif');

        return count($this->appels);
    }
}

final class FauxAuditQuarantaine
{
    public array $appels = [];

    public function log(?int $idUtilisateur, string $action, string $typeCible, int $idCible, array $details = []): void
    {
        $this->appels[] = compact('idUtilisateur', 'action', 'typeCible', 'idCible', 'details');
    }
}

final class FauxHierarchieQuarantaine
{
    public function superieurDe(int $idUtilisateur): array
    {
        return ['id_utilisateur' => 2];
    }
}

/**
 * @internal
 */
final class QuarantaineServiceTest extends CIUnitTestCase
{
    private BaseConnection $quarantineDb;
    private FauxStockQuarantaine $stock;
    private FauxReceptionQuarantaine $reception;
    private FauxRetourQuarantaine $retour;
    private FauxAuditQuarantaine $audit;
    private QuarantaineService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->quarantineDb = Database::connect('tests');
        $this->creerTables();
        $this->creerDonnees();

        $this->stock     = new FauxStockQuarantaine();
        $this->reception = new FauxReceptionQuarantaine();
        $this->retour    = new FauxRetourQuarantaine();
        $this->audit     = new FauxAuditQuarantaine();
        $this->service  = $this->nouveauService();
    }

    protected function tearDown(): void
    {
        $vue = $this->quarantineDb->protectIdentifiers('v_br_ligne_facturable', true);
        $this->quarantineDb->query("DROP VIEW IF EXISTS {$vue}");

        foreach ([
            'lot_quarantaine',
            'bon_reception_ligne',
            'bon_reception',
            'bon_commande_ligne',
            'bon_commande',
            'produit',
            'utilisateur',
            'roles',
        ] as $table) {
            $this->quarantineDb->query('DROP TABLE IF EXISTS ' . $this->quarantineDb->protectIdentifiers($table, true));
        }

        parent::tearDown();
    }

    public function testCreerLotUtiliseLaPremiereDateLimiteAtteinte(): void
    {
        $this->quarantineDb->table('bon_reception_ligne')->where('id_br_ligne', 1)->update([
            'quantite_quarantaine' => '5.000',
        ]);
        $datePeremption = date('Y-m-d', strtotime('+2 days'));

        $idLot = $this->service->creerLot(1, 1, '1.25', $datePeremption);
        $lot = $this->quarantineDb->table('lot_quarantaine')->where('id_lot', $idLot)->get()->getRowArray();

        $this->assertSame(0, bccomp('1.250', (string) $lot['quantite'], 3));
        $this->assertSame($datePeremption, $lot['date_limite']);
        $this->assertSame('EN_COURS', $lot['statut']);

        $idSecondLot = $this->service->creerLot(1, 1, '1', date('Y-m-d', strtotime('+9 days')));
        $secondLot = $this->quarantineDb->table('lot_quarantaine')->where('id_lot', $idSecondLot)->get()->getRowArray();
        $this->assertSame(date('Y-m-d', strtotime('+7 days')), $secondLot['date_limite']);
    }

    public function testRemiseEnStockAccepteLaLigneEtRetireLaPartEnRoute(): void
    {
        $idLot = $this->creerLotEnCours();

        $this->service->sortir($idLot, 1, 'REMIS_EN_STOCK', null);

        $this->assertSame('5.000', $this->stock->compteurs['DISPONIBLE']);
        $this->assertSame('0.000', $this->stock->compteurs['QUARANTAINE']);
        $this->assertSame('0.000', $this->stock->compteurs['EN_ROUTE']);
        $this->assertSame(1, $this->reception->appels[0]['idBcLigne']);
        $this->assertSame('1.000', $this->reception->appels[0]['quantite']);
        $this->assertSame('EN_ROUTE', $this->stock->appels[1]['source']);
        $this->assertNull($this->stock->appels[1]['cible']);
        $this->assertSame('REMIS_EN_STOCK', $this->lot($idLot)['statut']);
        $facturable = $this->quarantineDb->table('v_br_ligne_facturable')
            ->where('id_br_ligne', 1)
            ->get()
            ->getRow('quantite_facturable');
        $this->assertSame(0, bccomp('5.000', (string) $facturable, 3));

        try {
            $this->service->sortir($idLot, 1, 'REMIS_EN_STOCK', null);
            $this->fail('Un lot déjà traité ne peut pas être traité une seconde fois.');
        } catch (RegleMetierException $e) {
            $this->assertSame('LOT_DEJA_TRAITE', $e->codeErreur());
        }
    }

    public function testRetourneDeplaceLeLotEtCreeUnRetourQualite(): void
    {
        $idLot = $this->creerLotEnCours();

        $this->service->sortir($idLot, 1, 'RETOURNE', null);

        $this->assertSame('1.000', $this->stock->compteurs['A_RETOURNER']);
        $this->assertSame('0.000', $this->stock->compteurs['QUARANTAINE']);
        $this->assertSame([
            'idBrLigne' => 1,
            'quantite'  => '1.000',
            'motif'     => 'QUALITE',
        ], $this->retour->appels[0]);
        $this->assertSame('RETOURNE', $this->lot($idLot)['statut']);
    }

    public function testRebutExigeUnCommentaireEtJournaliseLaPerte(): void
    {
        $idLot = $this->creerLotEnCours();

        try {
            $this->service->sortir($idLot, 1, 'REBUT', '  ');
            $this->fail('Le commentaire de rebut devrait être obligatoire.');
        } catch (RegleMetierException $e) {
            $this->assertSame('COMMENTAIRE_REQUIS', $e->codeErreur());
        }

        $this->service->sortir($idLot, 1, 'REBUT', 'Produit endommagé');

        $this->assertSame('0.000', $this->stock->compteurs['QUARANTAINE']);
        $this->assertNull($this->stock->appels[0]['cible']);
        $this->assertSame('QUARANTAINE_REBUT', $this->audit->appels[0]['action']);
        $this->assertSame('10.25', $this->audit->appels[0]['details']['perte']);
        $this->assertSame('Produit endommagé', $this->audit->appels[0]['details']['commentaire']);
    }

    public function testSeuleUneMagasiniereOuLaCibleDescaladePeutTraiterLeLot(): void
    {
        $idLot = $this->creerLotEnCours();

        try {
            $this->service->sortir($idLot, 3, 'RETOURNE', null);
            $this->fail('Un utilisateur non autorisé ne devrait pas traiter le lot.');
        } catch (RegleMetierException $e) {
            $this->assertSame('NON_AUTORISE', $e->codeErreur());
        }

        $this->quarantineDb->table('lot_quarantaine')->where('id_lot', $idLot)->update(['id_escalade_vers' => 2]);
        $this->service->sortir($idLot, 2, 'RETOURNE', null);

        $this->assertSame('RETOURNE', $this->lot($idLot)['statut']);
    }

    public function testEchecDuMouvementAnnuleLeChangementDuLot(): void
    {
        $idLot = $this->creerLotEnCours();
        $this->stock->echouer = true;

        try {
            $this->service->sortir($idLot, 1, 'RETOURNE', null);
            $this->fail('Le mouvement aurait dû échouer.');
        } catch (RuntimeException $e) {
            $this->assertSame('Échec simulé du mouvement.', $e->getMessage());
        }

        $this->assertSame('EN_COURS', $this->lot($idLot)['statut']);
    }

    public function testSuiviMarqueLeRappelEtLassignationDescaladeUneSeuleFois(): void
    {
        $idLot = $this->creerLotEnCours();
        $suivi = new SuiviQuarantaine($this->quarantineDb, new FauxHierarchieQuarantaine());

        $elements = $suivi->elementsASurveiller();
        $lots = $this->service->lister();

        $this->assertSame($idLot, $elements[0]['id']);
        $this->assertSame('Sucre', $lots[0]['produit_nom']);
        $this->assertSame([1], $elements[0]['destinataires_rappel']);
        $this->assertSame(2, $elements[0]['cible_escalade']);
        $this->assertTrue($suivi->marquerRappel($idLot));
        $this->assertFalse($suivi->marquerRappel($idLot));
        $this->assertTrue($suivi->marquerEscalade($idLot, 2));
        $this->assertFalse($suivi->marquerEscalade($idLot, 2));
    }

    private function nouveauService(): QuarantaineService
    {
        return new QuarantaineService(
            stock: $this->stock,
            reception: $this->reception,
            retour: $this->retour,
            audit: $this->audit,
            db: $this->quarantineDb,
            lots: new LotQuarantaineModelForTest(),
        );
    }

    private function creerTables(): void
    {
        $tables = [
            'roles' => 'id_role INTEGER PRIMARY KEY, libelle VARCHAR(50) NOT NULL',
            'utilisateur' => 'id_utilisateur INTEGER PRIMARY KEY, id_role INTEGER NOT NULL, actif INTEGER NOT NULL',
            'produit' => 'id_produit INTEGER PRIMARY KEY, code VARCHAR(30), nom VARCHAR(150), unite VARCHAR(20), duree_max_quarantaine_jours INTEGER NOT NULL',
            'bon_commande' => 'id_bc INTEGER PRIMARY KEY, reference VARCHAR(30)',
            'bon_commande_ligne' => 'id_bc_ligne INTEGER PRIMARY KEY, id_bc INTEGER NOT NULL, id_produit INTEGER NOT NULL, prix_unitaire DECIMAL(15,2) NOT NULL',
            'bon_reception' => 'id_br INTEGER PRIMARY KEY, reference VARCHAR(30)',
            'bon_reception_ligne' => 'id_br_ligne INTEGER PRIMARY KEY, id_br INTEGER NOT NULL, id_bc_ligne INTEGER NOT NULL, quantite_acceptee DECIMAL(12,3) NOT NULL, quantite_quarantaine DECIMAL(12,3) NOT NULL, date_peremption DATE NULL',
            'lot_quarantaine' => 'id_lot INTEGER PRIMARY KEY AUTOINCREMENT, id_br_ligne INTEGER NOT NULL, id_produit INTEGER NOT NULL, quantite DECIMAL(12,3) NOT NULL, date_entree DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, date_limite DATE NOT NULL, rappel_envoye INTEGER NOT NULL DEFAULT 0, id_escalade_vers INTEGER NULL, date_escalade DATETIME NULL, statut VARCHAR(20) NOT NULL DEFAULT "EN_COURS", id_decideur INTEGER NULL, date_sortie DATETIME NULL, commentaire TEXT NULL',
        ];

        foreach ($tables as $table => $definition) {
            $nom = $this->quarantineDb->protectIdentifiers($table, true);
            $this->quarantineDb->query("CREATE TABLE {$nom} ({$definition})");
        }
    }

    private function creerDonnees(): void
    {
        $this->quarantineDb->table('roles')->insertBatch([
            ['id_role' => 1, 'libelle' => 'MAGASINIER'],
            ['id_role' => 2, 'libelle' => 'ACHAT'],
        ]);
        $this->quarantineDb->table('utilisateur')->insertBatch([
            ['id_utilisateur' => 1, 'id_role' => 1, 'actif' => 1],
            ['id_utilisateur' => 2, 'id_role' => 2, 'actif' => 1],
            ['id_utilisateur' => 3, 'id_role' => 2, 'actif' => 1],
        ]);
        $this->quarantineDb->table('produit')->insert([
            'id_produit' => 1,
            'code' => 'SUC-001',
            'nom' => 'Sucre',
            'unite' => 't',
            'duree_max_quarantaine_jours' => 7,
        ]);
        $this->quarantineDb->table('bon_commande')->insert(['id_bc' => 1, 'reference' => 'BC-1']);
        $this->quarantineDb->table('bon_commande_ligne')->insert([
            'id_bc_ligne' => 1,
            'id_bc' => 1,
            'id_produit' => 1,
            'prix_unitaire' => '10.25',
        ]);
        $this->quarantineDb->table('bon_reception')->insert(['id_br' => 1, 'reference' => 'BR-1']);
        $this->quarantineDb->table('bon_reception_ligne')->insert([
            'id_br_ligne' => 1,
            'id_br' => 1,
            'id_bc_ligne' => 1,
            'quantite_acceptee' => '4.000',
            'quantite_quarantaine' => '1.000',
            'date_peremption' => null,
        ]);

        $vue = $this->quarantineDb->protectIdentifiers('v_br_ligne_facturable', true);
        $lignesReception = $this->quarantineDb->protectIdentifiers('bon_reception_ligne', true);
        $lots = $this->quarantineDb->protectIdentifiers('lot_quarantaine', true);
        $this->quarantineDb->query(
            "CREATE VIEW {$vue} AS
             SELECT brl.id_br_ligne,
                    brl.quantite_acceptee + COALESCE(
                        (SELECT SUM(lq.quantite) FROM {$lots} lq
                         WHERE lq.id_br_ligne = brl.id_br_ligne AND lq.statut = 'REMIS_EN_STOCK'),
                        0
                    ) AS quantite_facturable
             FROM {$lignesReception} brl",
        );
    }

    private function creerLotEnCours(): int
    {
        $this->quarantineDb->table('lot_quarantaine')->insert([
            'id_br_ligne' => 1,
            'id_produit' => 1,
            'quantite' => '1.000',
            'date_limite' => date('Y-m-d', strtotime('+7 days')),
            'statut' => 'EN_COURS',
        ]);

        return (int) $this->quarantineDb->insertID();
    }

    private function lot(int $idLot): array
    {
        return $this->quarantineDb->table('lot_quarantaine')->where('id_lot', $idLot)->get()->getRowArray();
    }
}
