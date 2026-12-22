<?php

declare(strict_types=1);

namespace Tests\Domain\Demande;

use App\Domain\Demande\DemandeAchatService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Tests du jalon demande/proformas (saisie et complétude des offres).
 *
 * @internal
 */
final class ProformaTest extends TestCase
{
    private BaseConnection $connexion;
    private DemandeAchatService $service;
    private int $idDemande;
    private int $idLigne1;
    private int $idLigne2;
    /** @var list<int> */
    private array $fournisseurs = [];

    protected function setUp(): void
    {
        parent::setUp();

        try {
            $this->connexion = Database::connect();
            $this->connexion->table('proforma')->countAllResults();
            $this->connexion->transBegin();
        } catch (Throwable $e) {
            $this->markTestSkipped('Base MySQL de test indisponible : ' . $e->getMessage());
        }

        $this->service = new DemandeAchatService();

        for ($i = 0; $i < 3; $i++) {
            $this->connexion->table('fournisseur')->insert(['nom' => 'Fournisseur proforma test ' . $i]);
            $this->fournisseurs[] = (int) $this->connexion->insertID();
        }

        $this->connexion->table('demande_achat')->insert([
            'reference'      => 'DA-TEST-' . uniqid(),
            'id_demandeur'   => 4,
            'id_departement' => 3,
            'id_statut'      => $this->idStatut('EN_COMPARAISON'),
        ]);
        $this->idDemande = (int) $this->connexion->insertID();

        $this->connexion->table('demande_achat_ligne')->insert([
            'id_demande_achat'   => $this->idDemande,
            'id_produit'         => 1,
            'quantite_besoin'    => '10.000',
            'quantite_a_acheter' => '10.000',
        ]);
        $this->idLigne1 = (int) $this->connexion->insertID();

        $this->connexion->table('demande_achat_ligne')->insert([
            'id_demande_achat'   => $this->idDemande,
            'id_produit'         => 2,
            'quantite_besoin'    => '5.000',
            'quantite_a_acheter' => '5.000',
        ]);
        $this->idLigne2 = (int) $this->connexion->insertID();
    }

    protected function tearDown(): void
    {
        $this->connexion->transRollback();
        parent::tearDown();
    }

    public function testSaisirProformaEnregistreLesLignesEtLeMontant(): void
    {
        $idProforma = $this->service->saisirProformas(
            $this->idDemande,
            $this->fournisseurs[0],
            3,
            30,
            [$this->idLigne1 => '1000.00', $this->idLigne2 => '2000.00']
        );

        $this->assertGreaterThan(0, $idProforma);

        $proforma = $this->service->obtenirProforma($idProforma);

        $this->assertSame($this->idDemande, $proforma['id_demande_achat']);
        $this->assertSame($this->fournisseurs[0], $proforma['id_fournisseur']);
        $this->assertSame(3, (int) $proforma['delai_livraison_jours']);
        $this->assertSame(30, (int) $proforma['delai_paiement_jours']);
        $this->assertSame('20000', $this->montantNormalise((string) $proforma['montant_total']));
        $this->assertCount(2, $proforma['lignes']);
        $this->assertSame($this->idLigne1, $proforma['lignes'][0]['id_ligne']);
        $this->assertSame('1000.00', $proforma['lignes'][0]['prix_unitaire']);
        $this->assertSame('2000.00', $proforma['lignes'][1]['prix_unitaire']);
    }

    public function testPrixNulEstRefuse(): void
    {
        try {
            $this->service->saisirProformas(
                $this->idDemande,
                $this->fournisseurs[0],
                3,
                30,
                [$this->idLigne1 => '0', $this->idLigne2 => '2000.00']
            );
            $this->fail('Une RegleMetierException était attendue.');
        } catch (RegleMetierException $e) {
            $this->assertSame('PRIX_UNITAIRE_INVALIDE', $e->codeErreur());
        }

        $this->assertSame([], $this->service->listerProformas($this->idDemande));
    }

    public function testLigneSansPrixEstRefuse(): void
    {
        try {
            $this->service->saisirProformas(
                $this->idDemande,
                $this->fournisseurs[0],
                3,
                30,
                [$this->idLigne1 => '1000.00']
            );
            $this->fail('Une RegleMetierException était attendue.');
        } catch (RegleMetierException $e) {
            $this->assertSame('PRIX_LIGNE_MANQUANT', $e->codeErreur());
        }
    }

    public function testLigneInconnueEstRefuse(): void
    {
        try {
            $this->service->saisirProformas(
                $this->idDemande,
                $this->fournisseurs[0],
                3,
                30,
                [
                    $this->idLigne1 => '1000.00',
                    $this->idLigne2 => '2000.00',
                    999999          => '500.00',
                ]
            );
            $this->fail('Une RegleMetierException était attendue.');
        } catch (RegleMetierException $e) {
            $this->assertSame('LIGNE_INCONNUE', $e->codeErreur());
        }
    }

    public function testFournisseurEnDoubleEstRefuse(): void
    {
        $prix = [$this->idLigne1 => '1000.00', $this->idLigne2 => '2000.00'];

        $this->service->saisirProformas($this->idDemande, $this->fournisseurs[0], 3, 30, $prix);

        try {
            $this->service->saisirProformas($this->idDemande, $this->fournisseurs[0], 5, 15, $prix);
            $this->fail('Une RegleMetierException était attendue.');
        } catch (RegleMetierException $e) {
            $this->assertSame('FOURNISSEUR_EN_DOUBLE', $e->codeErreur());
        }

        $this->assertCount(1, $this->service->listerProformas($this->idDemande));
    }

    public function testDelaiNegatifEstRefuse(): void
    {
        try {
            $this->service->saisirProformas(
                $this->idDemande,
                $this->fournisseurs[0],
                -1,
                30,
                [$this->idLigne1 => '1000.00', $this->idLigne2 => '2000.00']
            );
            $this->fail('Une RegleMetierException était attendue.');
        } catch (RegleMetierException $e) {
            $this->assertSame('DELAI_INVALIDE', $e->codeErreur());
        }
    }

    public function testDemandeNonSoumiseEstRefusee(): void
    {
        $this->connexion->table('demande_achat')
            ->where('id_demande_achat', $this->idDemande)
            ->update(['id_statut' => $this->idStatut('BROUILLON')]);

        try {
            $this->service->saisirProformas(
                $this->idDemande,
                $this->fournisseurs[0],
                3,
                30,
                [$this->idLigne1 => '1000.00', $this->idLigne2 => '2000.00']
            );
            $this->fail('Une RegleMetierException était attendue.');
        } catch (RegleMetierException $e) {
            $this->assertSame('DEMANDE_NON_COMPARAISON', $e->codeErreur());
        }
    }

    public function testPretePourChoixExigeTroisProformasComplets(): void
    {
        $prix = [$this->idLigne1 => '1000.00', $this->idLigne2 => '2000.00'];

        $this->assertFalse($this->service->pretePourChoix($this->idDemande));

        $this->service->saisirProformas($this->idDemande, $this->fournisseurs[0], 10, 30, $prix);
        $this->assertFalse($this->service->pretePourChoix($this->idDemande));

        $this->service->saisirProformas($this->idDemande, $this->fournisseurs[1], 3, 30, $prix);
        $this->assertFalse($this->service->pretePourChoix($this->idDemande));

        $this->service->saisirProformas($this->idDemande, $this->fournisseurs[2], 1, 15, $prix);
        $this->assertTrue($this->service->pretePourChoix($this->idDemande));
        $this->assertCount(3, $this->service->listerProformas($this->idDemande));
    }

    public function testUnProformaIncompletNeComptePas(): void
    {
        $prix = [$this->idLigne1 => '1000.00', $this->idLigne2 => '2000.00'];

        $this->service->saisirProformas($this->idDemande, $this->fournisseurs[0], 10, 30, $prix);
        $this->service->saisirProformas($this->idDemande, $this->fournisseurs[1], 3, 30, $prix);

        $this->connexion->table('proforma')->insert([
            'id_demande_achat'      => $this->idDemande,
            'id_fournisseur'        => $this->fournisseurs[2],
            'delai_livraison_jours' => 1,
            'delai_paiement_jours'  => 15,
        ]);
        $idProformaIncomplet = (int) $this->connexion->insertID();

        $this->connexion->table('proforma_ligne')->insert([
            'id_proforma'   => $idProformaIncomplet,
            'id_ligne'      => $this->idLigne1,
            'prix_unitaire' => '1500.00',
        ]);

        $this->assertFalse($this->service->pretePourChoix($this->idDemande));
    }

    private function idStatut(string $libelle): int
    {
        return (int) $this->connexion->table('statut_demande_achat')
            ->where('libelle', $libelle)
            ->get()
            ->getRow('id_statut');
    }

    private function montantNormalise(string $montant): string
    {
        return rtrim(rtrim($montant, '0'), '.');
    }
}
