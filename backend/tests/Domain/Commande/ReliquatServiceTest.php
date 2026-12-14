<?php

declare(strict_types=1);

namespace Tests\Domain\Commande;

use App\Domain\Commande\ReliquatService;
use App\Domain\Commande\SuiviReliquat;
use App\Exceptions\RegleMetierException;
use CodeIgniter\Database\BaseConnection;
use PHPUnit\Framework\TestCase;

final class FauxStockReliquat
{
    public array $appels = [];

    public function deplacer(int $idProduit, ?string $source, ?string $cible, string $quantite, string $typeDoc, int $idDoc, int $idUtilisateur): void
    {
        $this->appels[] = compact('idProduit', 'source', 'cible', 'quantite', 'typeDoc', 'idDoc', 'idUtilisateur');
    }
}

final class FauxDemandeReliquat
{
    public array $brouillons = [];

    public function creerBrouillon(int $idProduit, string $quantite, string $priorite, string $motif, int $idUtilisateur): int
    {
        $this->brouillons[] = compact('idProduit', 'quantite', 'priorite', 'motif', 'idUtilisateur');

        return 4242;
    }
}

final class FauxAuditReliquat
{
    public array $logs = [];

    public function log(?int $idUtilisateur, string $action, string $typeCible, int $idCible, array $details = []): void
    {
        $this->logs[] = compact('action', 'typeCible', 'idCible', 'details');
    }
}

final class FauxParametreReliquat
{
    public function getInt(string $cle): int
    {
        return $cle === 'MAX_RELANCES' ? 2 : 0;
    }
}

final class FauxBonCommandeReliquat
{
    public array $maj = [];

    public function majStatutBc(int $idBc): void
    {
        $this->maj[] = $idBc;
    }
}

final class ReliquatServiceTest extends TestCase
{
    private BaseConnection $db;
    private ReliquatService $service;
    private FauxStockReliquat $stock;
    private FauxDemandeReliquat $demande;
    private FauxAuditReliquat $audit;
    private FauxBonCommandeReliquat $bc;

    protected function setUp(): void
    {
        if (! extension_loaded('bcmath')) {
            $this->markTestSkipped("L'extension PHP bcmath est requise.");
        }

        $this->db = \Config\Database::connect();
        $this->db->transBegin(); // tout est annulé dans tearDown

        $this->stock   = new FauxStockReliquat();
        $this->demande = new FauxDemandeReliquat();
        $this->audit   = new FauxAuditReliquat();
        $this->bc      = new FauxBonCommandeReliquat();

        $this->service = new ReliquatService(
            stock: $this->stock,
            demandeAchat: $this->demande,
            audit: $this->audit,
            parametre: new FauxParametreReliquat(),
            bonCommande: $this->bc,
            db: $this->db
        );
    }

    protected function tearDown(): void
    {
        $this->db->transRollback();
    }

    // ----- Jeu de données : sucre, commandé 100, accepté 70, prix 10 000, date promise dépassée -----

    /** @return array{bc:int, ligne:int} */
    private function preparer(string $commande = '100.000', string $cumul = '70.000', int $nbRelances = 0): array
    {
        $this->db->table('fournisseur')->insert(['nom' => 'Fournisseur test reliquat']);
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
            'id_bc'                     => $idBc,
            'id_produit'                => 1,
            'quantite_commandee'        => $commande,
            'prix_unitaire'             => '10000.00',
            'quantite_acceptee_cumulee' => $cumul,
            'date_promise'              => date('Y-m-d', strtotime('-2 days')),
            'nb_relances'               => $nbRelances,
        ]);

        return ['bc' => $idBc, 'ligne' => (int) $this->db->insertID()];
    }

    private function ligne(int $id): array
    {
        return $this->db->table('bon_commande_ligne')->where('id_bc_ligne', $id)->get()->getRowArray();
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

    // ----- Liste -----

    public function testListeLeReliquatEtLeBudget(): void
    {
        $f = $this->preparer();

        $trouve = null;
        foreach ($this->service->lister() as $r) {
            if ((int) $r['id_bc_ligne'] === $f['ligne']) {
                $trouve = $r;
            }
        }

        $this->assertNotNull($trouve);
        $this->assertSame('30.000', $trouve['reliquat']);
        $this->assertSame('300000.00', $trouve['budget_a_liberer']);
        $this->assertTrue($trouve['en_retard']);
        $this->assertTrue($trouve['partiel']);
        $this->assertSame(2, $trouve['relances_restantes']);
    }

    public function testUneLigneSansResteNEstPasListee(): void
    {
        $f = $this->preparer('100.000', '100.000');

        $ids = array_map('intval', array_column($this->service->lister(), 'id_bc_ligne'));
        $this->assertNotContains($f['ligne'], $ids);
    }

    // ----- Relancer -----

    public function testRelancerRemetLesRappelsAZero(): void
    {
        $f = $this->preparer();
        $this->db->table('bon_commande_ligne')->where('id_bc_ligne', $f['ligne'])->update([
            'rappel_reliquat_envoye' => 1, 'id_escalade_vers' => 1, 'date_escalade' => date('Y-m-d H:i:s'),
        ]);

        $nouvelle = date('Y-m-d', strtotime('+7 days'));
        $this->service->deciderReliquat($f['ligne'], 'RELANCER', null, $nouvelle, 5);

        $l = $this->ligne($f['ligne']);
        $this->assertSame($nouvelle, $l['date_promise']);
        $this->assertSame(1, (int) $l['nb_relances']);
        $this->assertSame(0, (int) $l['rappel_reliquat_envoye']);
        $this->assertNull($l['id_escalade_vers']);
        $this->assertNull($l['date_escalade']);
        $this->assertSame('OUVERTE', $l['statut_ligne']);
        $this->assertSame('RELIQUAT_RELANCE', $this->audit->logs[0]['action']);
    }

    public function testRelancerRefuseQuandLeMaximumEstAtteint(): void
    {
        $f = $this->preparer('100.000', '70.000', 2);

        $this->assertSame('RELANCES_EPUISEES', $this->codeErreur(
            fn () => $this->service->deciderReliquat($f['ligne'], 'RELANCER', null, date('Y-m-d', strtotime('+7 days')), 5)
        ));
        $this->assertSame(2, (int) $this->ligne($f['ligne'])['nb_relances']);
    }

    public function testRelancerExigeUneDateFuture(): void
    {
        $f = $this->preparer();

        foreach ([null, '', date('Y-m-d'), date('Y-m-d', strtotime('-1 day')), '14/12/2026'] as $date) {
            $this->assertSame('DATE_INVALIDE', $this->codeErreur(
                fn () => $this->service->deciderReliquat($f['ligne'], 'RELANCER', null, $date, 5)
            ));
        }
        $this->assertSame(0, (int) $this->ligne($f['ligne'])['nb_relances']);
    }

    // ----- Annuler le reste -----

    public function testAnnulerLeResteLibereLeBudget(): void
    {
        $f = $this->preparer();

        $this->service->deciderReliquat($f['ligne'], 'ANNULER_RESTE', 'Fournisseur défaillant', null, 5);

        $this->assertCount(1, $this->stock->appels);
        $appel = $this->stock->appels[0];
        $this->assertSame(1, $appel['idProduit']);
        $this->assertSame('EN_ROUTE', $appel['source']);
        $this->assertNull($appel['cible']);
        $this->assertSame('30.000', $appel['quantite']);
        $this->assertSame('RELIQUAT_ANNULE', $appel['typeDoc']);
        $this->assertSame($f['ligne'], $appel['idDoc']);

        $this->assertSame('CLOTUREE', $this->ligne($f['ligne'])['statut_ligne']);
        $this->assertSame([$f['bc']], $this->bc->maj);

        $log = $this->audit->logs[0];
        $this->assertSame('RELIQUAT_ANNULE', $log['action']);
        $this->assertSame('300000.00', $log['details']['budget_libere']);
    }

    public function testAnnulerUneLigneJamaisRecueLaMetEnAnnulee(): void
    {
        $f = $this->preparer('10.000', '0.000');

        $this->service->annulerReste($f['ligne'], 5);

        $this->assertSame('ANNULEE', $this->ligne($f['ligne'])['statut_ligne']);
        $this->assertSame('10.000', $this->stock->appels[0]['quantite']);
    }

    public function testAnnulerDeuxFoisEstRefuse(): void
    {
        $f = $this->preparer();
        $this->service->deciderReliquat($f['ligne'], 'ANNULER_RESTE', null, null, 5);

        $this->assertSame('LIGNE_NON_OUVERTE', $this->codeErreur(
            fn () => $this->service->deciderReliquat($f['ligne'], 'ANNULER_RESTE', null, null, 5)
        ));
        $this->assertCount(1, $this->stock->appels);
    }

    public function testAnnulerRefuseSiUnLotEstEnQuarantaine(): void
    {
        $f = $this->preparer('5.000', '4.000');

        $this->db->table('bon_livraison')->insert([
            'id_bc' => $f['bc'], 'reference_fournisseur' => 'BL-T-' . uniqid(),
            'date_livraison' => date('Y-m-d'), 'id_saisi_par' => 5,
        ]);
        $idBl = (int) $this->db->insertID();
        $this->db->table('bon_livraison_ligne')->insert(['id_bl' => $idBl, 'id_bc_ligne' => $f['ligne'], 'quantite_annoncee' => '5.000']);
        $this->db->table('bon_reception')->insert([
            'reference' => 'BR-T-' . uniqid(), 'id_bl' => $idBl, 'id_magasinier' => 6, 'statut' => 'VALIDE',
        ]);
        $idBr = (int) $this->db->insertID();
        $this->db->table('bon_reception_ligne')->insert([
            'id_br' => $idBr, 'id_bc_ligne' => $f['ligne'], 'quantite_recue' => '5.000',
            'quantite_acceptee' => '4.000', 'quantite_quarantaine' => '1.000',
        ]);
        $idBrLigne = (int) $this->db->insertID();
        $this->db->table('lot_quarantaine')->insert([
            'id_br_ligne' => $idBrLigne, 'id_produit' => 1, 'quantite' => '1.000',
            'date_limite' => date('Y-m-d', strtotime('+7 days')), 'statut' => 'EN_COURS',
        ]);

        $this->assertSame('QUARANTAINE_EN_COURS', $this->codeErreur(
            fn () => $this->service->deciderReliquat($f['ligne'], 'ANNULER_RESTE', null, null, 5)
        ));
        $this->assertCount(0, $this->stock->appels);
    }

    // ----- Commander ailleurs -----

    public function testCommanderAilleursAnnuleLeResteEtCreeLeBrouillon(): void
    {
        $f = $this->preparer();

        $this->service->deciderReliquat($f['ligne'], 'COMMANDER_AILLEURS', null, null, 5);

        $this->assertSame('EN_ROUTE', $this->stock->appels[0]['source']);
        $this->assertSame('30.000', $this->stock->appels[0]['quantite']);
        $this->assertSame('CLOTUREE', $this->ligne($f['ligne'])['statut_ligne']);

        $this->assertCount(1, $this->demande->brouillons);
        $b = $this->demande->brouillons[0];
        $this->assertSame(1, $b['idProduit']);
        $this->assertSame('30.000', $b['quantite']);
        $this->assertSame('NORMALE', $b['priorite']);
        $this->assertStringContainsString('Fournisseur test reliquat', $b['motif']);

        $actions = array_column($this->audit->logs, 'action');
        $this->assertContains('RELIQUAT_ANNULE', $actions);
        $this->assertContains('RELIQUAT_COMMANDE_AILLEURS', $actions);
    }

    // ----- Refus généraux -----

    public function testLigneSansResteEtDecisionInvalide(): void
    {
        $f = $this->preparer('100.000', '100.000');

        $this->assertSame('AUCUN_RELIQUAT', $this->codeErreur(
            fn () => $this->service->deciderReliquat($f['ligne'], 'ANNULER_RESTE', null, null, 5)
        ));
        $this->assertSame('DECISION_INVALIDE', $this->codeErreur(
            fn () => $this->service->deciderReliquat($f['ligne'], 'BIZARRE', null, null, 5)
        ));
        $this->assertSame('LIGNE_INTROUVABLE', $this->codeErreur(
            fn () => $this->service->deciderReliquat(99999999, 'ANNULER_RESTE', null, null, 5)
        ));
        $this->assertCount(0, $this->stock->appels);
    }

    // ----- Suivi automatique -----

    public function testSuiviListeLesReliquatsOuverts(): void
    {
        $f     = $this->preparer();
        $suivi = new SuiviReliquat($this->db);

        $trouve = null;
        foreach ($suivi->elementsASurveiller() as $e) {
            if ($e['id'] === $f['ligne']) {
                $trouve = $e;
            }
        }

        $this->assertNotNull($trouve);
        $this->assertSame(date('Y-m-d', strtotime('-2 days')), $trouve['date_limite']);
        $this->assertNotEmpty($trouve['destinataires_rappel']);
    }

    public function testSuiviIgnoreUneLigneSansReste(): void
    {
        $f     = $this->preparer('100.000', '100.000');
        $suivi = new SuiviReliquat($this->db);

        $this->assertNotContains($f['ligne'], array_column($suivi->elementsASurveiller(), 'id'));
    }

    public function testMarquerRappelEtEscaladeUneSeuleFois(): void
    {
        $f     = $this->preparer();
        $suivi = new SuiviReliquat($this->db);

        $this->assertTrue($suivi->marquerRappel($f['ligne']));
        $this->assertFalse($suivi->marquerRappel($f['ligne']));

        $this->assertTrue($suivi->marquerEscalade($f['ligne'], 1));
        $this->assertFalse($suivi->marquerEscalade($f['ligne'], 1));
    }
}