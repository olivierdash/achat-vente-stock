<?php

declare(strict_types=1);

namespace Tests\Domain\Demande;

use App\Domain\Demande\ComparaisonService;
use App\Domain\Demande\DemandeAchatService;
use App\Domain\Socle\AuditService;
use App\Domain\Socle\ParametreService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Règles de comparaison des offres (section 5 de
 * docs/Achat_ventes_stock_organise.md), testées sans base de données.
 *
 * @internal
 */
final class ComparaisonServiceTest extends TestCase
{
    private ComparaisonService $service;

    protected function setUp(): void
    {
        $this->service = new ComparaisonService(
            $this->createMock(DemandeAchatService::class),
            $this->createMock(ParametreService::class),
            $this->createMock(AuditService::class),
            $this->createMock(BaseConnection::class),
            static fn (int $idProduit): int => 1
        );
    }

    public function testExempleABCProposeBEtDerogationVraie(): void
    {
        $resultat = $this->service->choisirFournisseur(
            $this->offres([
                ['id' => 1, 'nom' => 'A', 'prix' => '2000000', 'livraison' => 10, 'paiement' => 30],
                ['id' => 2, 'nom' => 'B', 'prix' => '2010000', 'livraison' => 3, 'paiement' => 30],
                ['id' => 3, 'nom' => 'C', 'prix' => '2100000', 'livraison' => 1, 'paiement' => 30],
            ]),
            'NORMALE',
            '1',
            '500000'
        );

        $this->assertSame(2, $resultat['choix']);
        $this->assertTrue($resultat['derogation']);

        [$a, $b, $c] = $resultat['offres'];

        $this->assertSame('0.000', $a['ecart_pct']);
        $this->assertSame('0.00000', $a['ecart_montant']);
        $this->assertTrue($a['candidate']);
        $this->assertFalse($a['retenue']);

        $this->assertSame('0.500', $b['ecart_pct']);
        $this->assertSame('10000.00000', $b['ecart_montant']);
        $this->assertTrue($b['candidate']);
        $this->assertTrue($b['retenue']);

        $this->assertSame('5.000', $c['ecart_pct']);
        $this->assertSame('100000.00000', $c['ecart_montant']);
        $this->assertFalse($c['candidate']);
        $this->assertFalse($c['retenue']);
    }

    public function testPrioriteUrgenteDonneLaPrioriteALaLivraisonPuisAuPrixPuisAuPaiement(): void
    {
        $resultat = $this->service->choisirFournisseur(
            $this->offres([
                ['id' => 1, 'nom' => 'A', 'prix' => '2000000', 'livraison' => 5, 'paiement' => 90],
                ['id' => 2, 'nom' => 'B', 'prix' => '2100000', 'livraison' => 1, 'paiement' => 30],
                ['id' => 3, 'nom' => 'C', 'prix' => '2050000', 'livraison' => 1, 'paiement' => 30],
                ['id' => 4, 'nom' => 'D', 'prix' => '2050000', 'livraison' => 1, 'paiement' => 60],
            ]),
            'URGENTE',
            '1',
            '500000'
        );

        $this->assertSame(4, $resultat['choix']);
        $this->assertTrue($resultat['derogation']);
    }

    public function testEcartDe05PctMais600000ArRendLOffreNonCandidate(): void
    {
        $resultat = $this->service->choisirFournisseur(
            $this->offres([
                ['id' => 1, 'nom' => 'A', 'prix' => '120000000', 'livraison' => 10, 'paiement' => 30],
                ['id' => 2, 'nom' => 'B', 'prix' => '120600000', 'livraison' => 1, 'paiement' => 30],
                ['id' => 3, 'nom' => 'C', 'prix' => '120060000', 'livraison' => 5, 'paiement' => 30],
            ]),
            'NORMALE',
            '1',
            '500000'
        );

        $this->assertSame(3, $resultat['choix']);
        $this->assertTrue($resultat['derogation']);

        [$a, $b, $c] = $resultat['offres'];

        $this->assertTrue($a['candidate']);
        $this->assertSame('0.500', $b['ecart_pct']);
        $this->assertSame('600000.00000', $b['ecart_montant']);
        $this->assertFalse($b['candidate']);
        $this->assertTrue($c['candidate']);
    }

    public function testUneSeuleCandidateGagneMalgreUneLivraisonPlusLente(): void
    {
        $resultat = $this->service->choisirFournisseur(
            $this->offres([
                ['id' => 1, 'nom' => 'A', 'prix' => '2000000', 'livraison' => 10, 'paiement' => 30],
                ['id' => 2, 'nom' => 'B', 'prix' => '2010000', 'livraison' => 1, 'paiement' => 30],
            ]),
            'NORMALE',
            '0',
            '0'
        );

        $this->assertSame(1, $resultat['choix']);
        $this->assertFalse($resultat['derogation']);
        $this->assertFalse($resultat['offres'][1]['candidate']);
    }

    public function testEgalitesSontDeterministesEtPaiementLePlusTardifDepartage(): void
    {
        $resultat = $this->service->choisirFournisseur(
            $this->offres([
                ['id' => 1, 'nom' => 'A', 'prix' => '2000000', 'livraison' => 3, 'paiement' => 30],
                ['id' => 2, 'nom' => 'B', 'prix' => '2000000', 'livraison' => 3, 'paiement' => 60],
                ['id' => 3, 'nom' => 'C', 'prix' => '2000000', 'livraison' => 3, 'paiement' => 60],
            ]),
            'NORMALE',
            '1',
            '500000'
        );

        $this->assertSame(2, $resultat['choix']);
        $this->assertFalse($resultat['derogation']);
    }

    public function testEgaliteCompleteConserveLaPremiereOffre(): void
    {
        $resultat = $this->service->choisirFournisseur(
            $this->offres([
                ['id' => 10, 'nom' => 'A', 'prix' => '2000000', 'livraison' => 3, 'paiement' => 30],
                ['id' => 11, 'nom' => 'B', 'prix' => '2000000', 'livraison' => 3, 'paiement' => 30],
            ]),
            'NORMALE',
            '1',
            '500000'
        );

        $this->assertSame(10, $resultat['choix']);
        $this->assertFalse($resultat['derogation']);
    }

    public function testPrioriteInvalideEstRefusee(): void
    {
        $this->expectCode('PRIORITE_INVALIDE', fn () => $this->service->choisirFournisseur(
            $this->offres([['id' => 1, 'nom' => 'A', 'prix' => '1000', 'livraison' => 1, 'paiement' => 30]]),
            'INCONNUE',
            '1',
            '500000'
        ));
    }

    public function testSeuilNegatifEstRefuse(): void
    {
        $this->expectCode('SEUIL_INVALIDE', fn () => $this->service->choisirFournisseur(
            $this->offres([['id' => 1, 'nom' => 'A', 'prix' => '1000', 'livraison' => 1, 'paiement' => 30]]),
            'NORMALE',
            '-1',
            '500000'
        ));
    }

    public function testMontantNulEstRefuse(): void
    {
        $this->expectCode('MONTANT_OFFRE_INVALIDE', fn () => $this->service->choisirFournisseur(
            $this->offres([['id' => 1, 'nom' => 'A', 'prix' => '0', 'livraison' => 1, 'paiement' => 30]]),
            'NORMALE',
            '1',
            '500000'
        ));
    }

    public function testComparerUtiliseLesSeuilsDeLaCategorieEtExigeTroisProformas(): void
    {
        /** @var DemandeAchatService&MockObject $demandes */
        $demandes = $this->getMockBuilder(DemandeAchatService::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['detail', 'pretePourChoix', 'listerProformas'])
            ->getMock();

        /** @var ParametreService&MockObject $parametres */
        $parametres = $this->getMockBuilder(ParametreService::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['seuilEcart'])
            ->getMock();

        $offres = $this->offres([
            ['id' => 1, 'nom' => 'A', 'prix' => '2000000', 'livraison' => 10, 'paiement' => 30],
            ['id' => 2, 'nom' => 'B', 'prix' => '2010000', 'livraison' => 3, 'paiement' => 30],
            ['id' => 3, 'nom' => 'C', 'prix' => '2100000', 'livraison' => 1, 'paiement' => 30],
        ]);

        $demandes->method('detail')->willReturn([
            'id_demande_achat'   => 7,
            'reference'          => 'DA-2026-0001',
            'priorite'           => 'NORMALE',
            'statut'             => 'EN_COMPARAISON',
            'id_proforma_choisi' => null,
            'derogation'         => false,
            'commentaire_choix'  => null,
            'lignes'             => [['id_ligne' => 1, 'id_produit' => 5]],
        ]);
        foreach ($offres as &$offre) {
            $offre['lignes'] = [['id_ligne' => 1]];
        }
        unset($offre);

        $demandes->method('listerProformas')->willReturn($offres);
        $parametres->expects($this->once())->method('seuilEcart')->with(1)
            ->willReturn(['pct' => '1.00', 'montant' => '500000.00']);

        $service = new ComparaisonService(
            $demandes,
            $parametres,
            $this->createMock(AuditService::class),
            $this->createMock(BaseConnection::class),
            static fn (int $idProduit): int => 1
        );

        $pret = false;
        $demandes->method('pretePourChoix')->willReturnCallback(
            static function () use (&$pret): bool {
                return $pret;
            }
        );

        $this->expectCode('PROFORMAS_INSUFFISANTES', fn () => $service->comparer(7));

        $pret = true;
        $comparaison = $service->comparer(7);

        $this->assertSame('1.00', $comparaison['seuils']['pct']);
        $this->assertSame('500000.00', $comparaison['seuils']['montant']);
        $this->assertSame(2, $comparaison['choix']);
        $this->assertTrue($comparaison['derogation_proposee']);
    }

    public function testEnregistrerChoixRetientLaPropositionEtTraceLaDerogation(): void
    {
        $miseAJour = null;
        $service = $this->serviceAvecBase($miseAJour);

        $resultat = $service->enregistrerChoix(7, null, 'Livraison critique');

        $this->assertSame(2, $resultat['id_proforma_choisi']);
        $this->assertTrue($resultat['derogation']);
        $this->assertSame('Livraison critique', $resultat['commentaire_choix']);
        $this->assertSame(2, $miseAJour['id_proforma_choisi']);
        $this->assertTrue($miseAJour['derogation']);
        $this->assertSame('Livraison critique', $miseAJour['commentaire_choix']);
    }

    public function testEnregistrerChoixPermetDeRetenirLeMoinsCherSansDerogation(): void
    {
        $miseAJour = null;
        $service = $this->serviceAvecBase($miseAJour);

        $resultat = $service->enregistrerChoix(7, 1, null);

        $this->assertSame(1, $resultat['id_proforma_choisi']);
        $this->assertFalse($resultat['derogation']);
        $this->assertNull($resultat['commentaire_choix']);
        $this->assertFalse($miseAJour['derogation']);
    }

    public function testEnregistrerChoixRefuseUnProformaEtrangerALaDemande(): void
    {
        $miseAJour = null;
        $service = $this->serviceAvecBase($miseAJour, false);

        $this->expectCode('PROFORMA_INCONNUE', fn () => $service->enregistrerChoix(7, 999));
    }

    /**
     * @param array<string, mixed>|null $miseAJour capture de la mise à jour SQL
     */
    private function serviceAvecBase(?array &$miseAJour, bool $attendAudit = true): ComparaisonService
    {
        /** @var DemandeAchatService&MockObject $demandes */
        $demandes = $this->getMockBuilder(DemandeAchatService::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['detail', 'pretePourChoix', 'listerProformas'])
            ->getMock();

        /** @var ParametreService&MockObject $parametres */
        $parametres = $this->getMockBuilder(ParametreService::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['seuilEcart'])
            ->getMock();

        /** @var AuditService&MockObject $audit */
        $audit = $this->createMock(AuditService::class);

        /** @var BaseBuilder&MockObject $builder */
        $builder = $this->getMockBuilder(BaseBuilder::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['where', 'update'])
            ->getMock();
        $builder->method('where')->willReturnSelf();
        $builder->method('update')->willReturnCallback(
            static function (array $donnees) use (&$miseAJour): bool {
                $miseAJour = $donnees;

                return true;
            }
        );

        /** @var BaseConnection&MockObject $db */
        $db = $this->getMockBuilder(\CodeIgniter\Database\MySQLi\Connection::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['table', 'affectedRows', 'transBegin', 'transCommit', 'transRollback'])
            ->getMock();
        $db->method('table')->with('demande_achat')->willReturn($builder);
        $db->method('affectedRows')->willReturn(1);

        $offres = $this->offres([
            ['id' => 1, 'nom' => 'A', 'prix' => '2000000', 'livraison' => 10, 'paiement' => 30],
            ['id' => 2, 'nom' => 'B', 'prix' => '2010000', 'livraison' => 3, 'paiement' => 30],
            ['id' => 3, 'nom' => 'C', 'prix' => '2100000', 'livraison' => 1, 'paiement' => 30],
        ]);
        foreach ($offres as &$offre) {
            $offre['lignes'] = [['id_ligne' => 1]];
        }
        unset($offre);

        $demandes->method('detail')->willReturnCallback(
            static fn (): array => [
                'id_demande_achat'   => 7,
                'id_demandeur'       => 4,
                'reference'          => 'DA-2026-0001',
                'priorite'           => 'NORMALE',
                'statut'             => 'EN_COMPARAISON',
                'id_proforma_choisi' => null,
                'derogation'         => false,
                'commentaire_choix'  => null,
                'lignes'             => [['id_ligne' => 1, 'id_produit' => 5]],
            ]
        );
        $demandes->method('pretePourChoix')->willReturn(true);
        $demandes->method('listerProformas')->willReturn($offres);
        $parametres->method('seuilEcart')->willReturn(['pct' => '1', 'montant' => '500000']);

        $audit->expects($attendAudit ? $this->once() : $this->never())->method('log');
        $db->expects($attendAudit ? $this->once() : $this->never())->method('transCommit');

        return new ComparaisonService(
            $demandes,
            $parametres,
            $audit,
            $db,
            static fn (int $idProduit): int => 1
        );
    }

    /**
     * @param list<array{id: int, nom: string, prix: string, livraison: int, paiement: int}> $specs
     *
     * @return list<array<string, mixed>>
     */
    private function offres(array $specs): array
    {
        return array_map(
            static fn (array $s): array => [
                'id_proforma'           => $s['id'],
                'id_fournisseur'        => $s['id'],
                'fournisseur_nom'       => $s['nom'],
                'montant_total'         => $s['prix'],
                'delai_livraison_jours' => $s['livraison'],
                'delai_paiement_jours'  => $s['paiement'],
                'lignes'                => [],
            ],
            $specs
        );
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
