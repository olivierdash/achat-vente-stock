<?php

declare(strict_types=1);

namespace Tests\Domain\Commande;

use App\Domain\Commande\RetourService;
use App\Domain\Commande\SuiviRetour;
use App\Exceptions\RegleMetierException;
use CodeIgniter\Database\BaseConnection;
use PHPUnit\Framework\TestCase;

final class FauxStockRetour
{
    public array $appels = [];

    public function deplacer(int $idProduit, ?string $source, ?string $cible, string $quantite, string $typeDoc, int $idDoc, int $idUtilisateur): void
    {
        $this->appels[] = compact('idProduit', 'source', 'cible', 'quantite', 'typeDoc', 'idDoc', 'idUtilisateur');
    }
}

final class FauxDemandeRetour
{
    public array $appels = [];

    public function __construct(private int $idDemandeARenvoyer)
    {
    }

    public function creerRegularisation(int $idRetour, int $idProduit, string $quantite, int $idFournisseur, string $prixUnitaire, int $idUtilisateur): int
    {
        $this->appels[] = compact('idRetour', 'idProduit', 'quantite', 'idFournisseur', 'prixUnitaire', 'idUtilisateur');

        return $this->idDemandeARenvoyer;
    }
}

final class FauxNumeroRetour
{
    public function suivant(string $type): string
    {
        return $type . '-T-' . uniqid();
    }
}

final class FauxAuditRetour
{
    public array $logs = [];

    public function log(?int $idUtilisateur, string $action, string $typeCible, int $idCible, array $details = []): void
    {
        $this->logs[] = compact('action', 'typeCible', 'idCible', 'details');
    }
}

final class FauxNotifRetour
{
    public array $roles = [];

    public function notifierRole(string $role, string $type, string $message, ?string $typeCible = null, ?int $idCible = null, ?int $sauf = null): void
    {
        $this->roles[] = $role;
    }
}

final class RetourServiceTest extends TestCase
{
    private BaseConnection $db;
    private RetourService $service;
    private FauxStockRetour $stock;
    private FauxDemandeRetour $demande;
    private FauxNotifRetour $notif;

    /** @var array<string, int> */
    private array $f;

    protected function setUp(): void
    {
        if (! extension_loaded('bcmath')) {
            $this->markTestSkipped("L'extension PHP bcmath est requise.");
        }

        $this->db = \Config\Database::connect();
        $this->db->transBegin(); // tout est annulé dans tearDown

        $this->f       = $this->creerReceptionSucre();
        $this->stock   = new FauxStockRetour();
        $this->demande = new FauxDemandeRetour($this->f['demande']);
        $this->notif   = new FauxNotifRetour();

        $this->service = new RetourService(
            $this->stock,
            $this->demande,
            new FauxNumeroRetour(),
            new FauxAuditRetour(),
            $this->notif,
            $this->db
        );
    }

    protected function tearDown(): void
    {
        $this->db->transRollback();
    }

    // ----- Jeu de données : sucre, commandé 10, reçu 20 (12 acceptés, 2 refusés qualité, 6 surplus) -----

    /** @return array<string, int> */
    private function creerReceptionSucre(): array
    {
        $this->db->table('fournisseur')->insert(['nom' => 'Fournisseur test retour', 'delai_retour_jours' => 10]);
        $idFournisseur = (int) $this->db->insertID();

        $statut = (int) $this->db->table('statut_demande_achat')->where('libelle', 'COMMANDEE')->get()->getRow('id_statut');
        $this->db->table('demande_achat')->insert([
            'reference'      => 'DA-T-' . uniqid(),
            'id_demandeur'   => 4,
            'id_departement' => 3,
            'id_statut'      => $statut,
        ]);
        $idDemande = (int) $this->db->insertID();

        $this->db->table('bon_commande')->insert([
            'reference'            => 'BC-T-' . uniqid(),
            'id_demande_achat'     => $idDemande,
            'id_fournisseur'       => $idFournisseur,
            'id_emetteur'          => 5,
            'delai_paiement_jours' => 30,
        ]);
        $idBc = (int) $this->db->insertID();

        $this->db->table('bon_commande_ligne')->insert([
            'id_bc'                     => $idBc,
            'id_produit'                => 1,
            'quantite_commandee'        => '10.000',
            'prix_unitaire'             => '1005000.00',
            'quantite_acceptee_cumulee' => '12.000',
            'date_promise'              => date('Y-m-d'),
        ]);
        $idBcLigne = (int) $this->db->insertID();

        $this->db->table('bon_livraison')->insert([
            'id_bc'                 => $idBc,
            'reference_fournisseur' => 'BL-T-' . uniqid(),
            'date_livraison'        => date('Y-m-d'),
            'id_saisi_par'          => 5,
        ]);
        $idBl = (int) $this->db->insertID();

        $this->db->table('bon_livraison_ligne')->insert([
            'id_bl' => $idBl, 'id_bc_ligne' => $idBcLigne, 'quantite_annoncee' => '20.000',
        ]);

        $this->db->table('bon_reception')->insert([
            'reference'      => 'BR-T-' . uniqid(),
            'id_bl'          => $idBl,
            'id_magasinier'  => 6,
            'date_reception' => date('Y-m-d H:i:s'),
            'statut'         => 'VALIDE',
        ]);
        $idBr = (int) $this->db->insertID();

        $this->db->table('bon_reception_ligne')->insert([
            'id_br'                    => $idBr,
            'id_bc_ligne'              => $idBcLigne,
            'quantite_recue'           => '20.000',
            'quantite_acceptee'        => '12.000',
            'quantite_quarantaine'     => '0.000',
            'quantite_refusee_qualite' => '2.000',
            'quantite_refusee_surplus' => '6.000',
        ]);
        $idBrLigne = (int) $this->db->insertID();

        return [
            'fournisseur' => $idFournisseur,
            'demande'     => $idDemande,
            'bc'          => $idBc,
            'bcLigne'     => $idBcLigne,
            'br'          => $idBr,
            'brLigne'     => $idBrLigne,
        ];
    }

    private function retour(int $id): array
    {
        return $this->db->table('bon_retour')->where('id_retour', $id)->get()->getRowArray();
    }

    private function rendreEnRetard(int $idRetour): void
    {
        $this->db->table('bon_retour')->where('id_retour', $idRetour)
            ->update(['date_limite' => date('Y-m-d', strtotime('-3 days'))]);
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

    // ----- creerRetour -----

    public function testCreerRetourCalculeLaDateLimite(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '6', 'SURPLUS');
        $r  = $this->retour($id);

        $this->assertSame('PROPOSE', $r['statut']);
        $this->assertSame('6.000', $r['quantite']);
        $this->assertSame('SURPLUS', $r['motif']);
        $this->assertSame(date('Y-m-d', strtotime('+10 days')), $r['date_limite']);
        $this->assertContains('MAGASINIER', $this->notif->roles);
    }

    public function testDateLimiteDejaPasseeDonneDemain(): void
    {
        $this->db->table('bon_reception')->where('id_br', $this->f['br'])
            ->update(['date_reception' => date('Y-m-d H:i:s', strtotime('-40 days'))]);

        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');

        $this->assertSame(date('Y-m-d', strtotime('+1 day')), $this->retour($id)['date_limite']);
    }

    public function testQuantiteEtMotifInvalidesSontRefuses(): void
    {
        $this->assertSame('QUANTITE_INVALIDE', $this->codeErreur(fn () => $this->service->creerRetour($this->f['brLigne'], '0', 'SURPLUS')));
        $this->assertSame('QUANTITE_INVALIDE', $this->codeErreur(fn () => $this->service->creerRetour($this->f['brLigne'], '-2', 'SURPLUS')));
        $this->assertSame('MOTIF_INVALIDE', $this->codeErreur(fn () => $this->service->creerRetour($this->f['brLigne'], '2', 'BIZARRE')));
        $this->assertSame('LIGNE_RECEPTION_INTROUVABLE', $this->codeErreur(fn () => $this->service->creerRetour(99999999, '2', 'SURPLUS')));
    }

    // ----- accepter / confirmer l'enlèvement -----

    public function testAccepterPuisConfirmerEnlevement(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');

        $this->service->accepterRetour($id, date('Y-m-d', strtotime('+2 days')), 6);
        $this->assertSame('ACCEPTE', $this->retour($id)['statut']);

        $this->service->confirmerEnlevement($id, 6);
        $this->assertSame('CLOTURE', $this->retour($id)['statut']);

        $this->assertCount(1, $this->stock->appels);
        $appel = $this->stock->appels[0];
        $this->assertSame('A_RETOURNER', $appel['source']);
        $this->assertNull($appel['cible']);
        $this->assertSame('2.000', $appel['quantite']);
        $this->assertSame(1, $appel['idProduit']);
    }

    public function testConfirmerSansAccepterEstRefuse(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');

        $this->assertSame('RETOUR_NON_ACCEPTE', $this->codeErreur(fn () => $this->service->confirmerEnlevement($id, 6)));
        $this->assertCount(0, $this->stock->appels);
    }

    public function testConfirmerDeuxFoisEstRefuse(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');
        $this->service->accepterRetour($id, date('Y-m-d', strtotime('+2 days')), 6);
        $this->service->confirmerEnlevement($id, 6);

        $this->assertSame('RETOUR_NON_ACCEPTE', $this->codeErreur(fn () => $this->service->confirmerEnlevement($id, 6)));
        $this->assertCount(1, $this->stock->appels);
    }

    public function testDateEnlevementPasseeEstRefusee(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');

        $this->assertSame('DATE_PASSEE', $this->codeErreur(fn () => $this->service->accepterRetour($id, date('Y-m-d', strtotime('-1 day')), 6)));
    }

    // ----- surplus gardé -----

    public function testGarderSurplusCreeLaRegularisation(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '6', 'SURPLUS');
        $this->service->garderSurplus($id, 6);

        $this->assertSame('REFUSE', $this->retour($id)['statut']);

        $this->assertCount(1, $this->demande->appels);
        $appel = $this->demande->appels[0];
        $this->assertSame($id, $appel['idRetour']);
        $this->assertSame(1, $appel['idProduit']);
        $this->assertSame('6.000', $appel['quantite']);
        $this->assertSame('1005000.00', $appel['prixUnitaire']);

        $surplus = $this->db->table('surplus_conserve')->where('id_retour', $id)->get()->getRowArray();
        $this->assertSame('EN_VALIDATION', $surplus['statut']);
        $this->assertSame($this->f['demande'], (int) $surplus['id_demande_achat']);
    }

    public function testGarderUnRetourQualiteEstRefuse(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');

        $this->assertSame('GARDER_IMPOSSIBLE', $this->codeErreur(fn () => $this->service->garderSurplus($id, 6)));
        $this->assertSame('PROPOSE', $this->retour($id)['statut']);
    }

    public function testSurplusGardePuisDemandeValidee(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '6', 'SURPLUS');
        $this->service->garderSurplus($id, 6);

        $this->service->surDemandeValidee($this->f['demande']);

        $this->assertCount(1, $this->stock->appels);
        $appel = $this->stock->appels[0];
        $this->assertSame('A_RETOURNER', $appel['source']);
        $this->assertSame('DISPONIBLE', $appel['cible']);
        $this->assertSame('6.000', $appel['quantite']);

        $surplus = $this->db->table('surplus_conserve')->where('id_retour', $id)->get()->getRowArray();
        $this->assertSame('CONFIRME', $surplus['statut']);

        // un second événement ne doit rien déplacer
        $this->service->surDemandeValidee($this->f['demande']);
        $this->assertCount(1, $this->stock->appels);
    }

    public function testDemandeRejeteeRendLeRetourObligatoire(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '6', 'SURPLUS');
        $this->service->garderSurplus($id, 6);
        $this->notif->roles = [];

        $this->service->surDemandeRejetee($this->f['demande']);

        $this->assertSame('ACCEPTE', $this->retour($id)['statut']);
        $surplus = $this->db->table('surplus_conserve')->where('id_retour', $id)->get()->getRowArray();
        $this->assertSame('REJETE', $surplus['statut']);
        $this->assertContains('ACHAT', $this->notif->roles);
        $this->assertContains('MAGASINIER', $this->notif->roles);
        $this->assertCount(0, $this->stock->appels);
    }

    // ----- décisions après délai -----

    public function testDecisionRefuseeSiLeDelaiNEstPasDepasse(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');

        $this->assertSame('RETOUR_PAS_EN_RETARD', $this->codeErreur(
            fn () => $this->service->deciderRetourEnRetard($id, 'RELANCER', null, date('Y-m-d', strtotime('+5 days')), 6)
        ));
    }

    public function testRebutSansCommentaireEstRefuse(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');
        $this->rendreEnRetard($id);

        $this->assertSame('COMMENTAIRE_REQUIS', $this->codeErreur(
            fn () => $this->service->deciderRetourEnRetard($id, 'REBUT', null, null, 6)
        ));
        $this->assertSame('PROPOSE', $this->retour($id)['statut']);
        $this->assertCount(0, $this->stock->appels);
    }

    public function testRebutAvecCommentaire(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');
        $this->rendreEnRetard($id);

        $this->service->deciderRetourEnRetard($id, 'REBUT', 'Accord écrit du fournisseur du 12/12', null, 6);

        $this->assertSame('CLOTURE', $this->retour($id)['statut']);
        $appel = $this->stock->appels[0];
        $this->assertSame('A_RETOURNER', $appel['source']);
        $this->assertNull($appel['cible']);
        $this->assertSame('2.000', $appel['quantite']);
        $this->assertSame('REBUT', $appel['typeDoc']);
    }

    public function testRelancerRemetLesRappelsAZero(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');
        $this->rendreEnRetard($id);
        $this->db->table('bon_retour')->where('id_retour', $id)->update([
            'rappel_envoye' => 1, 'id_escalade_vers' => 1, 'date_escalade' => date('Y-m-d H:i:s'),
        ]);

        $nouvelle = date('Y-m-d', strtotime('+5 days'));
        $this->service->deciderRetourEnRetard($id, 'RELANCER', null, $nouvelle, 6);

        $r = $this->retour($id);
        $this->assertSame($nouvelle, $r['date_limite']);
        $this->assertSame(0, (int) $r['rappel_envoye']);
        $this->assertNull($r['id_escalade_vers']);
        $this->assertNull($r['date_escalade']);
    }

    public function testRelancerExigeUneDateFuture(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');
        $this->rendreEnRetard($id);

        $this->assertSame('DATE_INVALIDE', $this->codeErreur(
            fn () => $this->service->deciderRetourEnRetard($id, 'RELANCER', null, date('Y-m-d'), 6)
        ));
    }

    public function testARetourALeursFraisPlanifieLEnlevement(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');
        $this->rendreEnRetard($id);

        $nouvelle = date('Y-m-d', strtotime('+4 days'));
        $this->service->deciderRetourEnRetard($id, 'A_NOS_FRAIS', null, $nouvelle, 6);

        $r = $this->retour($id);
        $this->assertSame('ACCEPTE', $r['statut']);
        $this->assertSame($nouvelle, $r['date_enlevement_prevue']);
    }

    public function testGarderParDecisionEnRetard(): void
    {
        $id = $this->service->creerRetour($this->f['brLigne'], '6', 'SURPLUS');
        $this->rendreEnRetard($id);

        $this->service->deciderRetourEnRetard($id, 'GARDER', null, null, 6);

        $this->assertSame('REFUSE', $this->retour($id)['statut']);
        $this->assertCount(1, $this->demande->appels);
    }

    // ----- Suivi automatique -----

    public function testSuiviListeLesRetoursActifs(): void
    {
        $id    = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');
        $suivi = new SuiviRetour($this->db);

        $ids = array_column($suivi->elementsASurveiller(), 'id');
        $this->assertContains($id, $ids);

        foreach ($suivi->elementsASurveiller() as $e) {
            if ($e['id'] === $id) {
                $this->assertNotEmpty($e['destinataires_rappel']);
            }
        }
    }

    public function testMarquerRappelEtEscaladeUneSeuleFois(): void
    {
        $id    = $this->service->creerRetour($this->f['brLigne'], '2', 'QUALITE');
        $suivi = new SuiviRetour($this->db);

        $this->assertTrue($suivi->marquerRappel($id));
        $this->assertFalse($suivi->marquerRappel($id));

        $this->assertTrue($suivi->marquerEscalade($id, 1));
        $this->assertFalse($suivi->marquerEscalade($id, 1));
    }
}