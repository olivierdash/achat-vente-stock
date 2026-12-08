<?php

namespace Tests\Domain\Facturation;

use App\Domain\Facturation\FactureService;
use App\Models\Facturation\FactureModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use DomainException;

/**
 * Test du service de facturation.
 *
 * Ce test utilise la VRAIE structure de la base (schema_achat.sql).
 * Il n'invente aucune table.
 *
 * ATTENTION : avant chaque test, les tables sont VIDÉES.
 *
 * @internal
 */
final class FactureServiceTest extends CIUnitTestCase
{
    private BaseConnection $connection;
    private FactureService $service;
    private FactureModel $factures;

    // Les personnes créées pour le test
    private const ACHAT      = 1;
    private const FINANCE    = 2;
    private const EMPLOYE    = 3;
    private const MAGASINIER = 4;

    // Les numéros utilisés pour la commande et la réception
    private const BC       = 100;
    private const BR_LIGNE = 500;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = \Config\Database::connect();

        // Sécurité : autorise uniquement avs ou une base se terminant par _test
        $nomBase = (string) $this->connection->getDatabase();
        if ($nomBase !== 'avs' && ! str_ends_with($nomBase, '_test')) {
            $this->fail(
                "Sécurité : ce test vide les tables. Base non autorisée ici : '{$nomBase}'. "
                . "Vérifiez les lignes database.tests.* du fichier .env."
            );
        }

        $this->viderLesTables();
        $this->creerLesDonnees();

        $this->service  = new FactureService();
        $this->factures = new FactureModel();
    }

    // =====================================================================
    // LES TESTS
    // =====================================================================

    /** Exemple du sucre : 12 t reçues, facture de 20 t -> bloquée. */
    public function testFactureDe20TonnesEstBloquee(): void
    {
        $id = $this->saisir('FAC-SUCRE-20T', '20');

        $facture = $this->factures->find($id);

        $this->assertSame(FactureModel::BLOQUEE, $facture['statut']);
        $this->assertStringContainsString('quantité facturée', $facture['motif_blocage']);
        $this->assertStringContainsString('Sucre blanc', $facture['motif_blocage']);

        // L'équipe ACHAT a reçu une alerte
        $nbAlertes = $this->connection->table('notification')
            ->where('id_destinataire', self::ACHAT)
            ->where('id_cible', $id)
            ->countAllResults();
        $this->assertSame(1, $nbAlertes);
    }

    /** Facture corrigée : 12 t à 1 005 000 Ar -> validée, total 12 060 000 Ar. */
    public function testFactureCorrigeeDe12TonnesEstValidee(): void
    {
        // La première facture (20 t) est bloquée : elle ne doit pas gêner la suivante
        $this->saisir('FAC-SUCRE-20T', '20');

        $id      = $this->saisir('FAC-SUCRE-12T', '12');
        $facture = $this->factures->find($id);

        $this->assertSame(FactureModel::VALIDEE, $facture['statut']);
        $this->assertNull($facture['motif_blocage']);
        $this->assertSame('2026-12-31', $facture['date_echeance']); // 1er décembre + 30 jours

        $solde = $this->factures->solde($id);
        $this->assertSame(0, bccomp($solde['montant_total'], '12060000', 2));
        $this->assertSame(0, bccomp($solde['reste_a_payer'], '12060000', 2));
    }

    /** Le même numéro de facture, chez le même fournisseur, est refusé. */
    public function testMemeNumeroDeFactureEstRefuse(): void
    {
        $this->saisir('REF-UNIQUE', '5');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('déjà enregistrée');

        $this->saisir('REF-UNIQUE', '5');
    }

    /** Un prix différent du bon de commande bloque la facture. */
    public function testPrixDifferentDuBonDeCommandeEstBloque(): void
    {
        $id      = $this->saisir('FAC-PRIX', '10', '1000000');
        $facture = $this->factures->find($id);

        $this->assertSame(FactureModel::BLOQUEE, $facture['statut']);
        $this->assertStringContainsString('prix facturé', $facture['motif_blocage']);
    }

    /** 8 t déjà facturées + 5 t demandées = 13 t, alors que 12 t seulement sont facturables. */
    public function testQuantiteDejaFactureeDansUneAutreFactureEstPriseEnCompte(): void
    {
        $premiere = $this->saisir('FAC-8T', '8');
        $this->assertSame(FactureModel::VALIDEE, $this->factures->find($premiere)['statut']);

        $seconde = $this->saisir('FAC-5T', '5');
        $this->assertSame(FactureModel::BLOQUEE, $this->factures->find($seconde)['statut']);
    }

    /** Seul le rôle ACHAT peut saisir une facture. */
    public function testUnEmployeNePeutPasSaisirUneFacture(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('réservée');

        $this->saisir('FAC-EMPLOYE', '5', '1005000', self::EMPLOYE);
    }

    /** FINANCE peut annuler ; une facture déjà annulée ne peut pas l'être deux fois. */
    public function testAnnulationDUneFacture(): void
    {
        $id = $this->saisir('FAC-A-ANNULER', '10');

        $this->service->annuler($id, self::FINANCE);
        $this->assertSame(FactureModel::ANNULEE, $this->factures->find($id)['statut']);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('déjà annulée');

        $this->service->annuler($id, self::ACHAT);
    }

    // =====================================================================
    // PETITES AIDES POUR LES TESTS
    // =====================================================================

    /** Saisit une facture d'une seule ligne sur la réception du sucre. */
    private function saisir(string $reference, string $quantite, string $prix = '1005000', int $utilisateur = self::ACHAT): int
    {
        return $this->service->saisir(
            self::BC,
            $reference,
            '2026-12-01',
            [[
                'id_br_ligne'       => self::BR_LIGNE,
                'quantite_facturee' => $quantite,
                'prix_unitaire'     => $prix,
            ]],
            $utilisateur
        );
    }

    /** Vide toutes les tables utilisées par le test. */
    private function viderLesTables(): void
    {
        $tables = [
            'paiement', 'facture_ligne', 'facture',
            'notification', 'audit_log',
            'bon_reception_ligne', 'bon_reception',
            'bon_livraison_ligne', 'bon_livraison',
            'bon_commande_ligne', 'bon_commande',
            'demande_achat_ligne', 'demande_achat',
            'produit', 'categorie_produit', 'fournisseur',
            'utilisateur', 'departement',
        ];

        $this->connection->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $table) {
            $this->connection->query("TRUNCATE TABLE `{$table}`");
        }
        $this->connection->query('SET FOREIGN_KEY_CHECKS = 1');
    }

    /**
     * Crée de quoi tester : 1 fournisseur, 1 commande de 15 t de sucre à 1 005 000 Ar la tonne
     * (paiement à 30 jours), et une réception validée de 12 t acceptées.
     */
    private function creerLesDonnees(): void
    {
        // Les rôles existent déjà (ils sont créés par schema_achat.sql)
        $role = fn (string $libelle): int => (int) $this->connection->table('roles')
            ->where('libelle', $libelle)->get()->getRow()->id_role;

        $statutCommandee = (int) $this->connection->table('statut_demande_achat')
            ->where('libelle', 'COMMANDEE')->get()->getRow()->id_statut;

        $this->connection->table('departement')->insert(['id_departement' => 1, 'titre' => 'Direction']);

        $this->connection->table('utilisateur')->insertBatch([
            ['id_utilisateur' => self::ACHAT,      'nom' => 'Achat Test',      'email' => 'achat@test.mg',      'mot_de_passe' => 'x', 'id_role' => $role('ACHAT'),      'id_departement' => 1],
            ['id_utilisateur' => self::FINANCE,    'nom' => 'Finance Test',    'email' => 'finance@test.mg',    'mot_de_passe' => 'x', 'id_role' => $role('FINANCE'),    'id_departement' => 1],
            ['id_utilisateur' => self::EMPLOYE,    'nom' => 'Employe Test',    'email' => 'employe@test.mg',    'mot_de_passe' => 'x', 'id_role' => $role('EMPLOYE'),    'id_departement' => 1],
            ['id_utilisateur' => self::MAGASINIER, 'nom' => 'Magasinier Test', 'email' => 'magasinier@test.mg', 'mot_de_passe' => 'x', 'id_role' => $role('MAGASINIER'), 'id_departement' => 1],
        ]);

        $this->connection->table('fournisseur')->insert(['id_fournisseur' => 1, 'nom' => 'Fournisseur Sucre SA']);
        $this->connection->table('categorie_produit')->insert(['id_categorie' => 1, 'nom' => 'Alimentaire']);

        $this->connection->table('produit')->insert([
            'id_produit'   => 50,
            'code'         => 'SUCRE',
            'nom'          => 'Sucre blanc',
            'unite'        => 'tonne',
            'id_categorie' => 1,
        ]);

        $this->connection->table('demande_achat')->insert([
            'id_demande_achat' => 10,
            'reference'        => 'DA-2026-0001',
            'id_demandeur'     => self::EMPLOYE,
            'id_departement'   => 1,
            'id_statut'        => $statutCommandee,
        ]);

        $this->connection->table('bon_commande')->insert([
            'id_bc'                => self::BC,
            'reference'            => 'BC-2026-0001',
            'id_demande_achat'     => 10,
            'id_fournisseur'       => 1,
            'id_emetteur'          => self::ACHAT,
            'delai_paiement_jours' => 30,
        ]);

        $this->connection->table('bon_commande_ligne')->insert([
            'id_bc_ligne'        => 200,
            'id_bc'              => self::BC,
            'id_produit'         => 50,
            'quantite_commandee' => '15.000',
            'prix_unitaire'      => '1005000.00',
            'date_promise'       => '2026-12-15',
        ]);

        $this->connection->table('bon_livraison')->insert([
            'id_bl'                 => 300,
            'id_bc'                 => self::BC,
            'reference_fournisseur' => 'BL-001',
            'date_livraison'        => '2026-11-30',
            'id_saisi_par'          => self::ACHAT,
        ]);

        $this->connection->table('bon_reception')->insert([
            'id_br'         => 400,
            'reference'     => 'BR-2026-0001',
            'id_bl'         => 300,
            'id_magasinier' => self::MAGASINIER,
            'statut'        => 'VALIDE',
        ]);

        // 12 t reçues et acceptées : c'est ce qui est facturable
        $this->connection->table('bon_reception_ligne')->insert([
            'id_br_ligne'       => self::BR_LIGNE,
            'id_br'             => 400,
            'id_bc_ligne'       => 200,
            'quantite_recue'    => '12.000',
            'quantite_acceptee' => '12.000',
        ]);
    }
}