<?php

declare(strict_types=1);

namespace Tests\Domain\Commande;

use App\Domain\Commande\ReceptionService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\Database\BaseConnection;
use PHPUnit\Framework\TestCase;

final class FauxAuditLivraison
{
    public array $logs = [];

    public function log(?int $idUtilisateur, string $action, string $typeCible, int $idCible, array $details = []): void
    {
        $this->logs[] = $action;
    }
}

final class FauxNotifLivraison
{
    public function notifierRole(string $role, string $type, string $message, ?string $typeCible = null, ?int $idCible = null, ?int $sauf = null): void
    {
    }
}

final class ReceptionLivraisonTest extends TestCase
{
    private BaseConnection $db;
    private ReceptionService $service;
    private FauxAuditLivraison $audit;

    /** @var array<string, int> */
    private array $f;

    protected function setUp(): void
    {
        if (! extension_loaded('bcmath')) {
            $this->markTestSkipped("L'extension PHP bcmath est requise.");
        }

        $this->db = \Config\Database::connect();
        $this->db->transBegin();

        $this->audit   = new FauxAuditLivraison();
        $this->service = new ReceptionService($this->audit, new FauxNotifLivraison(), $this->db);
        $this->f       = $this->creerCommande();
    }

    protected function tearDown(): void
    {
        $this->db->transRollback();
    }

    /** @return array<string, int> */
    private function creerCommande(): array
    {
        $this->db->table('fournisseur')->insert(['nom' => 'Fournisseur test BL']);
        $idFournisseur = (int) $this->db->insertID();

        $statut = (int) $this->db->table('statut_demande_achat')->where('libelle', 'COMMANDEE')->get()->getRow('id_statut');
        $this->db->table('demande_achat')->insert([
            'reference' => 'DA-T-' . uniqid(), 'id_demandeur' => 4, 'id_departement' => 3, 'id_statut' => $statut,
        ]);
        $idDemande = (int) $this->db->insertID();

        $this->db->table('bon_commande')->insert([
            'reference' => 'BC-T-' . uniqid(), 'id_demande_achat' => $idDemande,
            'id_fournisseur' => $idFournisseur, 'id_emetteur' => 5, 'delai_paiement_jours' => 30,
        ]);
        $idBc = (int) $this->db->insertID();

        $this->db->table('bon_commande_ligne')->insert([
            'id_bc' => $idBc, 'id_produit' => 1, 'quantite_commandee' => '10.000',
            'prix_unitaire' => '1005000.00', 'date_promise' => date('Y-m-d'),
        ]);
        $ligne1 = (int) $this->db->insertID();

        $this->db->table('bon_commande_ligne')->insert([
            'id_bc' => $idBc, 'id_produit' => 2, 'quantite_commandee' => '5.000',
            'prix_unitaire' => '20000.00', 'date_promise' => date('Y-m-d'), 'statut_ligne' => 'CLOTUREE',
        ]);
        $ligneFermee = (int) $this->db->insertID();

        return ['bc' => $idBc, 'ligne' => $ligne1, 'ligneFermee' => $ligneFermee];
    }

    private function codeErreur(callable $action): string
    {
        try {
            $action();
        } catch (RegleMetierException $e) {
            return $e->codeErreur();
        }

        $this->fail('Une RegleMetierException était attendue.');
    }

    public function testSaisirLivraison(): void
    {
        $idBl = $this->service->saisirLivraison(
            $this->f['bc'], 'BL-F-001', date('Y-m-d'),
            [['id_bc_ligne' => $this->f['ligne'], 'quantite_annoncee' => '20']],
            5
        );

        $this->assertGreaterThan(0, $idBl);

        $bl = $this->service->obtenirLivraison($idBl);
        $this->assertSame('BL-F-001', $bl['reference_fournisseur']);
        $this->assertCount(1, $bl['lignes']);
        $this->assertSame('20.000', $bl['lignes'][0]['quantite_annoncee']);
        $this->assertContains('BL_SAISI', $this->audit->logs);
    }

    public function testBlEnDoubleEstRefuse(): void
    {
        $lignes = [['id_bc_ligne' => $this->f['ligne'], 'quantite_annoncee' => '20']];
        $this->service->saisirLivraison($this->f['bc'], 'BL-F-001', date('Y-m-d'), $lignes, 5);

        $this->assertSame('BL_DEJA_SAISI', $this->codeErreur(
            fn () => $this->service->saisirLivraison($this->f['bc'], 'BL-F-001', date('Y-m-d'), $lignes, 5)
        ));
    }

    public function testLigneQuiNAppartientPasAuBcEstRefusee(): void
    {
        $this->assertSame('LIGNE_HORS_COMMANDE', $this->codeErreur(
            fn () => $this->service->saisirLivraison(
                $this->f['bc'], 'BL-F-002', date('Y-m-d'),
                [['id_bc_ligne' => 99999999, 'quantite_annoncee' => '1']], 5
            )
        ));
    }

    public function testLigneClotureeEstRefusee(): void
    {
        $this->assertSame('LIGNE_NON_OUVERTE', $this->codeErreur(
            fn () => $this->service->saisirLivraison(
                $this->f['bc'], 'BL-F-003', date('Y-m-d'),
                [['id_bc_ligne' => $this->f['ligneFermee'], 'quantite_annoncee' => '1']], 5
            )
        ));
    }

    public function testQuantiteNegativeOuTexteEstRefuse(): void
    {
        foreach (['-1', 'abc', '1e3', ''] as $q) {
            $this->assertSame('QUANTITE_INVALIDE', $this->codeErreur(
                fn () => $this->service->saisirLivraison(
                    $this->f['bc'], 'BL-F-Q', date('Y-m-d'),
                    [['id_bc_ligne' => $this->f['ligne'], 'quantite_annoncee' => $q]], 5
                )
            ));
        }
    }

    public function testBcInexistantDateInvalideEtLignesVides(): void
    {
        $lignes = [['id_bc_ligne' => $this->f['ligne'], 'quantite_annoncee' => '1']];

        $this->assertSame('BC_INTROUVABLE', $this->codeErreur(
            fn () => $this->service->saisirLivraison(99999999, 'BL-X', date('Y-m-d'), $lignes, 5)
        ));
        $this->assertSame('DATE_INVALIDE', $this->codeErreur(
            fn () => $this->service->saisirLivraison($this->f['bc'], 'BL-X', '12/12/2026', $lignes, 5)
        ));
        $this->assertSame('LIGNES_REQUISES', $this->codeErreur(
            fn () => $this->service->saisirLivraison($this->f['bc'], 'BL-X', date('Y-m-d'), [], 5)
        ));
    }
}