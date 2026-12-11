<?php

declare(strict_types=1);

namespace Tests\Domain\Commande;

use App\Domain\Commande\BonCommandeService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\Database\BaseConnection;
use PHPUnit\Framework\TestCase;

final class FauxStockBc
{
    public array $appels = [];

    public function deplacer(int $idProduit, ?string $source, ?string $cible, string $quantite, string $typeDoc, int $idDoc, int $idUtilisateur): void
    {
        $this->appels[] = compact('idProduit', 'source', 'cible', 'quantite', 'typeDoc', 'idDoc', 'idUtilisateur');
    }
}

final class FauxDemandeBc
{
    public array $commandees = [];
    public array $cloturees  = [];

    public function marquerCommandee(int $id): void { $this->commandees[] = $id; }
    public function cloturer(int $id): void { $this->cloturees[] = $id; }
}

final class FauxNumeroBc
{
    private int $n = 0;

    public function suivant(string $type): string
    {
        return $type . '-TEST-' . str_pad((string) ++$this->n, 4, '0', STR_PAD_LEFT);
    }
}

final class FauxAuditBc
{
    public array $logs = [];

    public function log(?int $idUtilisateur, string $action, string $typeCible, int $idCible, array $details = []): void
    {
        $this->logs[] = compact('action', 'typeCible', 'idCible');
    }
}

final class BonCommandeServiceTest extends TestCase
{
    private BaseConnection $db;
    private BonCommandeService $service;
    private FauxStockBc $stock;
    private FauxDemandeBc $demande;

    protected function setUp(): void
    {
        if (! extension_loaded('bcmath')) {
            $this->markTestSkipped("L'extension PHP bcmath est requise.");
        }

        $this->db = \Config\Database::connect();
        $this->db->transBegin(); // tout est annulé dans tearDown

        $this->stock   = new FauxStockBc();
        $this->demande = new FauxDemandeBc();
        $this->service = new BonCommandeService(
            $this->stock,
            $this->demande,
            new FauxNumeroBc(),
            new FauxAuditBc(),
            $this->db
        );
    }

    protected function tearDown(): void
    {
        $this->db->transRollback();
    }

    // ----- Jeu de données : demande du sucre (10 t à 1 005 000 Ar) -----

    private function idStatut(string $libelle): int
    {
        return (int) $this->db->table('statut_demande_achat')->where('libelle', $libelle)->get()->getRow('id_statut');
    }

    /** @return array{demande:int, proforma:int, ligne:int} */
    private function creerDemandeSucre(string $statut = 'VALIDEE'): array
    {
        $this->db->table('fournisseur')->insert(['nom' => 'Fournisseur test BC']);
        $idFournisseur = (int) $this->db->insertID();

        $this->db->table('demande_achat')->insert([
            'reference'      => 'DA-TEST-' . uniqid(),
            'id_demandeur'   => 4,
            'id_departement' => 3,
            'id_statut'      => $this->idStatut($statut),
        ]);
        $idDemande = (int) $this->db->insertID();

        $this->db->table('demande_achat_ligne')->insert([
            'id_demande_achat'   => $idDemande,
            'id_produit'         => 1, // sucre (seed)
            'quantite_besoin'    => '10.000',
            'quantite_a_acheter' => '10.000',
        ]);
        $idLigne = (int) $this->db->insertID();

        $this->db->table('proforma')->insert([
            'id_demande_achat'      => $idDemande,
            'id_fournisseur'        => $idFournisseur,
            'delai_livraison_jours' => 3,
            'delai_paiement_jours'  => 30,
        ]);
        $idProforma = (int) $this->db->insertID();

        $this->db->table('proforma_ligne')->insert([
            'id_proforma'   => $idProforma,
            'id_ligne'      => $idLigne,
            'prix_unitaire' => '1005000.00',
        ]);

        $this->db->table('demande_achat')
            ->where('id_demande_achat', $idDemande)
            ->update(['id_proforma_choisi' => $idProforma]);

        return ['demande' => $idDemande, 'proforma' => $idProforma, 'ligne' => $idLigne];
    }

    // ----- Tests -----

    public function testSucreCreeLeBcEtMetLaQuantiteEnRoute(): void
    {
        $d    = $this->creerDemandeSucre();
        $idBc = $this->service->creerDepuisDemande($d['demande'], 5);

        $this->assertGreaterThan(0, $idBc);
        $this->assertCount(1, $this->stock->appels);

        $appel = $this->stock->appels[0];
        $this->assertSame(1, $appel['idProduit']);
        $this->assertNull($appel['source']);
        $this->assertSame('EN_ROUTE', $appel['cible']);
        $this->assertSame(0, bccomp($appel['quantite'], '10', 3));
        $this->assertSame('BC', $appel['typeDoc']);
        $this->assertSame($idBc, $appel['idDoc']);
        $this->assertSame([$d['demande']], $this->demande->commandees);

        $bc = $this->service->obtenir($idBc);
        $this->assertSame('EMIS', $bc['statut']);
        $this->assertSame(30, (int) $bc['delai_paiement_jours']);
    }

    public function testLePrixDuBcResteCeluiDuProformaMemeSiLeProformaChange(): void
    {
        $d    = $this->creerDemandeSucre();
        $idBc = $this->service->creerDepuisDemande($d['demande'], 5);

        $this->db->table('proforma_ligne')
            ->where('id_proforma', $d['proforma'])
            ->update(['prix_unitaire' => '9999999.00']);

        $bc = $this->service->obtenir($idBc);
        $this->assertSame(0, bccomp((string) $bc['lignes'][0]['prix_unitaire'], '1005000.00', 2));
    }

    public function testDemandeNonValideeEstRefusee(): void
    {
        $d = $this->creerDemandeSucre('EN_VALIDATION');

        try {
            $this->service->creerDepuisDemande($d['demande'], 5);
            $this->fail('Une RegleMetierException était attendue.');
        } catch (RegleMetierException $e) {
            $this->assertSame('DEMANDE_NON_VALIDEE', $e->codeErreur());
        }
        $this->assertCount(0, $this->stock->appels);
    }

    public function testDeuxiemeBcPourLaMemeDemandeEstRefuse(): void
    {
        $d = $this->creerDemandeSucre();
        $this->service->creerDepuisDemande($d['demande'], 5);

        try {
            $this->service->creerDepuisDemande($d['demande'], 5);
            $this->fail('Une RegleMetierException était attendue.');
        } catch (RegleMetierException $e) {
            $this->assertSame('BC_DEJA_CREE', $e->codeErreur());
        }
    }

    public function testDemandeInexistanteEstRefusee(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->service->creerDepuisDemande(99999999, 5);
    }

    public function testALigneOuverte(): void
    {
        $d    = $this->creerDemandeSucre();
        $idBc = $this->service->creerDepuisDemande($d['demande'], 5);

        $this->assertTrue($this->service->aLigneOuverte($idBc));

        $this->db->table('bon_commande_ligne')->where('id_bc', $idBc)->update(['statut_ligne' => 'CLOTUREE']);
        $this->assertFalse($this->service->aLigneOuverte($idBc));
    }

    public function testMajStatutBc(): void
    {
        $d    = $this->creerDemandeSucre();
        $idBc = $this->service->creerDepuisDemande($d['demande'], 5);

        $this->db->table('bon_commande_ligne')->where('id_bc', $idBc)->update(['quantite_acceptee_cumulee' => '4.000']);
        $this->service->majStatutBc($idBc);
        $this->assertSame('PARTIELLEMENT_RECU', $this->service->obtenir($idBc)['statut']);

        $this->db->table('bon_commande_ligne')->where('id_bc', $idBc)->update(['quantite_acceptee_cumulee' => '10.000', 'statut_ligne' => 'CLOTUREE']);
        $this->service->majStatutBc($idBc);
        $this->assertSame('RECU', $this->service->obtenir($idBc)['statut']);
    }

    public function testCloturerSiTermineNeCloturePasSiUneFactureNEstPasPayee(): void
    {
        $d    = $this->creerDemandeSucre();
        $idBc = $this->service->creerDepuisDemande($d['demande'], 5);
        $bc   = $this->service->obtenir($idBc);

        $this->db->table('bon_commande_ligne')->where('id_bc', $idBc)->update(['statut_ligne' => 'CLOTUREE']);
        $this->db->table('facture')->insert([
            'reference_fournisseur' => 'F-TEST-' . uniqid(),
            'id_bc'                 => $idBc,
            'id_fournisseur'        => $bc['id_fournisseur'],
            'date_facture'          => date('Y-m-d'),
            'date_echeance'         => date('Y-m-d'),
            'statut'                => 'VALIDEE',
            'id_saisi_par'          => 5,
        ]);
        $idFacture = (int) $this->db->insertID();

        $this->service->cloturerSiTermine($idBc);
        $this->assertSame('EMIS', $this->service->obtenir($idBc)['statut']);
        $this->assertSame([], $this->demande->cloturees);

        $this->db->table('facture')->where('id_facture', $idFacture)->update(['statut' => 'PAYEE']);
        $this->service->cloturerSiTermine($idBc);
        $this->assertSame('CLOTURE', $this->service->obtenir($idBc)['statut']);
        $this->assertSame([$d['demande']], $this->demande->cloturees);
    }

    public function testCloturerSiTermineNeCloturePasSiUneLigneEstOuverte(): void
    {
        $d    = $this->creerDemandeSucre();
        $idBc = $this->service->creerDepuisDemande($d['demande'], 5);

        $this->service->cloturerSiTermine($idBc);
        $this->assertSame('EMIS', $this->service->obtenir($idBc)['statut']);
    }
}