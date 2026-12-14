<?php

declare(strict_types=1);

namespace Tests\Domain\Stock;

use App\Domain\Stock\ReclamationService;
use App\Exceptions\RegleMetierException;
use App\Models\Stock\ReclamationModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use RuntimeException;

final class ReclamationModelForTest extends ReclamationModel
{
    protected $DBGroup = 'tests';
}

final class FauxAuditReclamation
{
    public array $appels = [];
    public bool $echouer = false;

    public function log(?int $idUtilisateur, string $action, string $typeCible, int $idCible, array $details = []): void
    {
        if ($this->echouer) {
            throw new RuntimeException('Échec simulé de l’audit.');
        }

        $this->appels[] = compact('idUtilisateur', 'action', 'typeCible', 'idCible', 'details');
    }
}

/**
 * @internal
 */
final class ReclamationServiceTest extends CIUnitTestCase
{
    private BaseConnection $reclamationDb;
    private FauxAuditReclamation $audit;
    private ReclamationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reclamationDb = Database::connect('tests');
        $this->creerTables();
        $this->creerDonnees();

        $this->audit = new FauxAuditReclamation();
        $this->service = new ReclamationService(
            audit: $this->audit,
            db: $this->reclamationDb,
            reclamations: new ReclamationModelForTest(),
        );
    }

    protected function tearDown(): void
    {
        foreach (['reclamation', 'bon_commande_ligne', 'bon_commande', 'produit', 'utilisateur'] as $table) {
            $this->reclamationDb->query(
                'DROP TABLE IF EXISTS ' . $this->reclamationDb->protectIdentifiers($table, true),
            );
        }

        parent::tearDown();
    }

    public function testCreerEnregistreLaReclamationEtLaRendVisibleDansLaListe(): void
    {
        $id = $this->service->creer(2, 'DETERIORATION', '  Huit sacs déchirés  ', '8', 1);
        $reclamation = $this->reclamationDb->table('reclamation')
            ->where('id_reclamation', $id)
            ->get()
            ->getRowArray();
        $liste = $this->service->lister();

        $this->assertSame(2, (int) $reclamation['id_bc_ligne']);
        $this->assertSame('DETERIORATION', $reclamation['type']);
        $this->assertSame('Huit sacs déchirés', $reclamation['commentaire']);
        $this->assertSame(0, bccomp('8.000', (string) $reclamation['quantite_concernee'], 3));
        $this->assertSame('OUVERTE', $reclamation['statut']);
        $this->assertSame(125, (int) $liste[0]['id_bc']);
        $this->assertSame(2, (int) $liste[0]['id_bc_ligne']);
        $this->assertSame('RECLAMATION_CREEE', $this->audit->appels[0]['action']);
    }

    public function testValideLesTypesCommentairesQuantitesEtLigne(): void
    {
        $this->assertCodeErreur(
            'TYPE_RECLAMATION_INVALIDE',
            fn () => $this->service->creer(2, 'CASSE', 'Sacs abîmés', null, 1),
        );
        $this->assertCodeErreur(
            'COMMENTAIRE_REQUIS',
            fn () => $this->service->creer(2, 'AUTRE', '  ', null, 1),
        );
        $this->assertCodeErreur(
            'QUANTITE_INVALIDE',
            fn () => $this->service->creer(2, 'AUTRE', 'Commentaire', '0', 1),
        );
        $this->assertCodeErreur(
            'QUANTITE_INVALIDE',
            fn () => $this->service->creer(2, 'AUTRE', 'Commentaire', '1.0001', 1),
        );
        $this->assertCodeErreur(
            'LIGNE_COMMANDE_INTROUVABLE',
            fn () => $this->service->creer(999, 'AUTRE', 'Commentaire', null, 1),
        );
    }

    public function testChangerStatutEnregistreLaResolutionEtLaDate(): void
    {
        $id = $this->service->creer(2, 'MAUVAISE_QUALITE', 'Qualité non conforme', null, 1);

        $this->service->changerStatut($id, 'RESOLUE', 'Fournisseur a remplacé les sacs', 2);

        $reclamation = $this->reclamationDb->table('reclamation')
            ->where('id_reclamation', $id)
            ->get()
            ->getRowArray();
        $this->assertSame('RESOLUE', $reclamation['statut']);
        $this->assertSame('Fournisseur a remplacé les sacs', $reclamation['resolution']);
        $this->assertNotNull($reclamation['date_resolution']);
        $this->assertSame('RECLAMATION_STATUT_CHANGE', $this->audit->appels[1]['action']);
    }

    public function testStatutInvalideEtReclamationIntrouvableSontRefuses(): void
    {
        $id = $this->service->creer(2, 'AUTRE', 'Détail', null, 1);

        $this->assertCodeErreur(
            'STATUT_RECLAMATION_INVALIDE',
            fn () => $this->service->changerStatut($id, 'FERMEE', null, 2),
        );
        $this->assertCodeErreur(
            'RECLAMATION_INTROUVABLE',
            fn () => $this->service->changerStatut(999, 'RESOLUE', null, 2),
        );
    }

    public function testEchecAuditAnnuleLaCreation(): void
    {
        $this->audit->echouer = true;

        try {
            $this->service->creer(2, 'AUTRE', 'Détail', null, 1);
            $this->fail('L’échec de l’audit aurait dû annuler la création.');
        } catch (RuntimeException $e) {
            $this->assertSame('Échec simulé de l’audit.', $e->getMessage());
        }

        $this->assertSame(0, $this->reclamationDb->table('reclamation')->countAllResults());
    }

    private function creerTables(): void
    {
        $tables = [
            'utilisateur' => 'id_utilisateur INTEGER PRIMARY KEY, nom VARCHAR(100) NOT NULL',
            'produit' => 'id_produit INTEGER PRIMARY KEY, nom VARCHAR(150) NOT NULL, unite VARCHAR(20) NOT NULL',
            'bon_commande' => 'id_bc INTEGER PRIMARY KEY, reference VARCHAR(30) NOT NULL',
            'bon_commande_ligne' => 'id_bc_ligne INTEGER PRIMARY KEY, id_bc INTEGER NOT NULL, id_produit INTEGER NOT NULL',
            'reclamation' => 'id_reclamation INTEGER PRIMARY KEY AUTOINCREMENT, id_bc_ligne INTEGER NOT NULL, type VARCHAR(30) NOT NULL, commentaire TEXT NOT NULL, quantite_concernee DECIMAL(12,3) NULL, statut VARCHAR(20) NOT NULL DEFAULT "OUVERTE", id_auteur INTEGER NOT NULL, date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, resolution TEXT NULL, date_resolution DATETIME NULL',
        ];

        foreach ($tables as $table => $definition) {
            $nom = $this->reclamationDb->protectIdentifiers($table, true);
            $this->reclamationDb->query("CREATE TABLE {$nom} ({$definition})");
        }
    }

    private function creerDonnees(): void
    {
        $this->reclamationDb->table('utilisateur')->insertBatch([
            ['id_utilisateur' => 1, 'nom' => 'Auteur'],
            ['id_utilisateur' => 2, 'nom' => 'Responsable'],
        ]);
        $this->reclamationDb->table('produit')->insert([
            'id_produit' => 8,
            'nom' => 'Sac de sucre',
            'unite' => 'sac',
        ]);
        $this->reclamationDb->table('bon_commande')->insert([
            'id_bc' => 125,
            'reference' => 'BC-2026-0125',
        ]);
        $this->reclamationDb->table('bon_commande_ligne')->insert([
            'id_bc_ligne' => 2,
            'id_bc' => 125,
            'id_produit' => 8,
        ]);
    }

    private function assertCodeErreur(string $code, callable $action): void
    {
        try {
            $action();
            $this->fail('Une erreur métier aurait dû être levée.');
        } catch (RegleMetierException $e) {
            $this->assertSame($code, $e->codeErreur());
        }
    }
}
