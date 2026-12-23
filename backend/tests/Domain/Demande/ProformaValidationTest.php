<?php

declare(strict_types=1);

namespace Tests\Domain\Demande;

use App\Domain\Demande\BesoinService;
use App\Domain\Demande\ChaineValidationService;
use App\Domain\Demande\DemandeAchatService;
use App\Domain\Socle\AuditService;
use App\Domain\Socle\NotificationService;
use App\Domain\Socle\NumeroService;
use App\Exceptions\RegleMetierException;
use App\Models\Demande\DemandeAchatLigneModel;
use App\Models\Demande\DemandeAchatModel;
use App\Models\Demande\EtapeValidationModel;
use App\Models\Demande\ProformaLigneModel;
use App\Models\Demande\ProformaModel;
use App\Models\Demande\StatutDemandeAchatModel;
use App\Models\Socle\CategorieDepartementModel;
use App\Models\Socle\FournisseurModel;
use App\Models\Socle\ProduitModel;
use App\Models\Socle\UtilisateurModel;
use CodeIgniter\Database\BaseConnection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Règles de saisie des proformas, testées sans base de données.
 *
 * @internal
 */
final class ProformaValidationTest extends TestCase
{
    /** @var DemandeAchatModel&MockObject */
    private DemandeAchatModel $demandes;
    /** @var DemandeAchatLigneModel&MockObject */
    private DemandeAchatLigneModel $lignes;
    /** @var StatutDemandeAchatModel&MockObject */
    private StatutDemandeAchatModel $statuts;
    /** @var FournisseurModel&MockObject */
    private FournisseurModel $fournisseurs;
    /** @var ProformaModel&MockObject */
    private ProformaModel $proformas;
    /** @var ProformaLigneModel&MockObject */
    private ProformaLigneModel $proformaLignes;
    private AuditService $audit;
    private BaseConnection $db;
    private DemandeAchatService $service;
    /** @var array<string, mixed>|null */
    private ?array $proformaExistante = null;

    protected function setUp(): void
    {
        $this->demandes       = $this->modele(DemandeAchatModel::class);
        $this->lignes         = $this->modele(DemandeAchatLigneModel::class);
        $this->statuts        = $this->modele(StatutDemandeAchatModel::class);
        $this->fournisseurs   = $this->modele(FournisseurModel::class);
        $this->proformas      = $this->modele(ProformaModel::class);
        $this->proformaLignes = $this->modele(ProformaLigneModel::class);
        $this->etapes         = $this->modele(EtapeValidationModel::class);
        $this->audit          = $this->createMock(AuditService::class);
        $this->db             = $this->createMock(BaseConnection::class);

        $this->service = new DemandeAchatService(
            $this->demandes,
            $this->lignes,
            $this->statuts,
            $this->createMock(UtilisateurModel::class),
            $this->createMock(ProduitModel::class),
            $this->createMock(CategorieDepartementModel::class),
            $this->fournisseurs,
            $this->proformas,
            $this->proformaLignes,
            $this->etapes,
            $this->createMock(NumeroService::class),
            $this->createMock(BesoinService::class),
            $this->audit,
            $this->db,
            $this->createMock(ChaineValidationService::class),
            $this->createMock(NotificationService::class)
        );

        $this->configurerDemandeEnComparaison();
    }

    public function testSaisieValideNormaliseLesPrixEtEnregistreLesLignes(): void
    {
        $this->proformas->method('insert')->willReturn(42);

        $insertions = [];
        $this->proformaLignes->method('insert')->willReturnCallback(
            static function (array $donnees) use (&$insertions) {
                $insertions[] = $donnees;

                return 1;
            }
        );

        $this->audit->expects($this->once())->method('log');
        $this->db->expects($this->once())->method('transCommit');

        $id = $this->service->saisirProformas(
            7,
            10,
            3,
            30,
            [1 => '1000', 2 => '2000.5']
        );

        $this->assertSame(42, $id);
        $this->assertSame([
            [
                'id_proforma'   => 42,
                'id_ligne'      => 1,
                'prix_unitaire' => '1000.00',
            ],
            [
                'id_proforma'   => 42,
                'id_ligne'      => 2,
                'prix_unitaire' => '2000.50',
            ],
        ], $insertions);
    }

    public function testPrixNulEstRefuse(): void
    {
        $this->proformas->expects($this->never())->method('insert');

        $this->expectCode('PRIX_UNITAIRE_INVALIDE', fn () => $this->service->saisirProformas(
            7,
            10,
            3,
            30,
            [1 => '0', 2 => '2000.00']
        ));
    }

    public function testPrixNegatifEstRefuse(): void
    {
        $this->expectCode('PRIX_UNITAIRE_INVALIDE', fn () => $this->service->saisirProformas(
            7,
            10,
            3,
            30,
            [1 => '-5.00', 2 => '2000.00']
        ));
    }

    public function testLigneSansPrixEstRefusee(): void
    {
        $this->expectCode('PRIX_LIGNE_MANQUANT', fn () => $this->service->saisirProformas(
            7,
            10,
            3,
            30,
            [1 => '1000.00']
        ));
    }

    public function testLigneInconnueEstRefusee(): void
    {
        $this->expectCode('LIGNE_INCONNUE', fn () => $this->service->saisirProformas(
            7,
            10,
            3,
            30,
            [1 => '1000.00', 2 => '2000.00', 99 => '500.00']
        ));
    }

    public function testFournisseurEnDoubleEstRefuse(): void
    {
        $this->proformaExistante = ['id_proforma' => 11];
        $this->proformas->expects($this->never())->method('insert');

        $this->expectCode('FOURNISSEUR_EN_DOUBLE', fn () => $this->service->saisirProformas(
            7,
            10,
            3,
            30,
            [1 => '1000.00', 2 => '2000.00']
        ));
    }

    public function testDelaiNegatifEstRefuse(): void
    {
        $this->expectCode('DELAI_INVALIDE', fn () => $this->service->saisirProformas(
            7,
            10,
            -1,
            30,
            [1 => '1000.00', 2 => '2000.00']
        ));
    }

    public function testPretePourChoixExigeTroisProformasComplets(): void
    {
        $this->lignes->method('countAllResults')->willReturn(2);
        $this->proformas->method('findAll')->willReturn([
            ['id_proforma' => 101],
            ['id_proforma' => 102],
            ['id_proforma' => 103],
        ]);

        $compteurs       = [101 => 2, 102 => 2, 103 => 2];
        $proformaCourant = 0;

        $this->proformaLignes->method('where')->willReturnCallback(
            function (string $champ, int $valeur) use (&$proformaCourant) {
                $this->assertSame('id_proforma', $champ);
                $proformaCourant = $valeur;

                return $this->proformaLignes;
            }
        );
        $this->proformaLignes->method('countAllResults')->willReturnCallback(
            static function () use (&$compteurs, &$proformaCourant): int {
                return $compteurs[$proformaCourant] ?? 0;
            }
        );

        $this->assertTrue($this->service->pretePourChoix(7));

        $compteurs[103] = 1;
        $this->assertFalse($this->service->pretePourChoix(7));
    }

    /**
     * Les méthodes where()/orderBy() des modèles passent par __call() :
     * on les ajoute explicitement au double pour pouvoir les configurer.
     *
     * @template T of \CodeIgniter\Model
     *
     * @param class-string<T> $classe
     *
     * @return T&MockObject
     */
    private function modele(string $classe): MockObject
    {
        return $this->getMockBuilder($classe)
            ->disableOriginalConstructor()
            ->addMethods(['where', 'orderBy'])
            ->onlyMethods(['find', 'first', 'findAll', 'countAllResults', 'insert'])
            ->getMock();
    }

    private function configurerDemandeEnComparaison(): void
    {
        $this->demandes->method('find')->with(7)->willReturn([
            'id_demande_achat'   => 7,
            'reference'          => 'DA-2026-0001',
            'id_demandeur'       => 4,
            'id_statut'          => 2,
            'id_proforma_choisi' => null,
        ]);
        $this->statuts->method('find')->with(2)->willReturn([
            'id_statut' => 2,
            'libelle'   => 'EN_COMPARAISON',
        ]);
        $this->fournisseurs->method('find')->with(10)->willReturn([
            'id_fournisseur' => 10,
            'actif'          => 1,
        ]);
        $this->lignes->method('where')->willReturnSelf();
        $this->lignes->method('orderBy')->willReturnSelf();
        $this->lignes->method('findAll')->willReturn([
            ['id_ligne' => 1],
            ['id_ligne' => 2],
        ]);
        $this->proformas->method('where')->willReturnSelf();
        $this->proformas->method('first')->willReturnCallback(fn () => $this->proformaExistante);
    }

    private function expectCode(string $code, callable $action): void
    {
        try {
            $action();
            $this->fail('Une RegleMetierException était attendue.');
        } catch (RegleMetierException $e) {
            $this->assertSame($code, $e->codeErreur());
        }
    }
}
