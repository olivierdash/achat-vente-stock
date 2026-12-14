<?php

declare(strict_types=1);

namespace Tests\Domain\Commande;

use App\Domain\Commande\ReceptionService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\Database\BaseConnection;
use PHPUnit\Framework\TestCase;

final class FauxStockReception
{
    public array $appels = [];

    public function deplacer(int $idProduit, ?string $source, ?string $cible, string $quantite, string $typeDoc, int $idDoc, int $idUtilisateur): void
    {
        $this->appels[] = compact('idProduit', 'source', 'cible', 'quantite', 'typeDoc', 'idDoc', 'idUtilisateur');
    }
}

final class FauxQuarantaineReception
{
    public array $lots = [];

    public function creerLot(int $idBrLigne, int $idProduit, string $quantite, ?string $datePeremption): int
    {
        $this->lots[] = compact('idBrLigne', 'idProduit', 'quantite', 'datePeremption');

        return count($this->lots);
    }
}

final class FauxRetourReception
{
    public array $retours = [];

    public function creerRetour(int $idBrLigne, string $quantite, string $motif): int
    {
        $this->retours[] = compact('idBrLigne', 'quantite', 'motif');

        return count($this->retours);
    }
}

final class FauxNumeroReception
{
    public function suivant(string $type): string
    {
        return $type . '-T-' . uniqid();
    }
}

final class FauxAuditReception
{
    public array $logs = [];

    public function log(?int $idUtilisateur, string $action, string $typeCible, int $idCible, array $details = []): void
    {
        $this->logs[] = $action;
    }
}

final class FauxNotifReception
{
    public function notifierRole(string $role, string $type, string $message, ?string $typeCible = null, ?int $idCible = null, ?int $sauf = null): void
    {
    }
}

/**
 * ToleranceService et BonCommandeService sont les VRAIS (même module).
 * Produits du seed : 1 = sucre (surplus autorisé, 20 %), 3 = ordinateur (surplus non autorisé).
 */
final class ReceptionServiceTest extends TestCase
{
    private BaseConnection $db;
    private ReceptionService $service;
    private FauxStockReception $stock;
    private FauxQuarantaineReception $quarantaine;
    private FauxRetourReception $retour;

    protected function setUp(): void
    {
        if (! extension_loaded('bcmath')) {
            $this->markTestSkipped("L'extension PHP bcmath est requise.");
        }

        $this->db = \Config\Database::connect();
        $this->db->transBegin(); // tout est annulé dans tearDown

        $this->stock       = new FauxStockReception();
        $this->quarantaine = new FauxQuarantaineReception();
        $this->retour      = new FauxRetourReception();

        $this->service = new ReceptionService(
            audit: new FauxAuditReception(),
            notification: new FauxNotifReception(),
            db: $this->db,
            stock: $this->stock,
            quarantaine: $this->quarantaine,
            retour: $this->retour,
            numero: new FauxNumeroReception()
        );
    }

    protected function tearDown(): void
    {
        $this->db->transRollback();
    }

    // ----- Jeu de données -----

    /** @return array{bc:int, ligne:int, bl:int} */
    private function preparer(int $idProduit, string $commande, string $annonce, string $cumul = '0.000'): array
    {
        $this->db->table('fournisseur')->insert(['nom' => 'Fournisseur test BR']);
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
            'id_bc' => $idBc, 'id_produit' => $idProduit, 'quantite_commandee' => $commande,
            'prix_unitaire' => '1005000.00', 'quantite_acceptee_cumulee' => $cumul, 'date_promise' => date('Y-m-d'),
        ]);
        $idLigne = (int) $this->db->insertID();

        $this->db->table('bon_livraison')->insert([
            'id_bc' => $idBc, 'reference_fournisseur' => 'BL-T-' . uniqid(),
            'date_livraison' => date('Y-m-d'), 'id_saisi_par' => 5,
        ]);
        $idBl = (int) $this->db->insertID();

        $this->db->table('bon_livraison_ligne')->insert([
            'id_bl' => $idBl, 'id_bc_ligne' => $idLigne, 'quantite_annoncee' => $annonce,
        ]);

        return ['bc' => $idBc, 'ligne' => $idLigne, 'bl' => $idBl];
    }

    /**
     * @param array{bc:int, ligne:int, bl:int} $f
     * @param array<string, string> $rep acc, quar, qual, surp, (recu facultatif)
     */
    private function brouillon(array $f, array $rep): int
    {
        $acc  = $rep['acc'] ?? '0';
        $quar = $rep['quar'] ?? '0';
        $qual = $rep['qual'] ?? '0';
        $surp = $rep['surp'] ?? '0';
        $recu = $rep['recu'] ?? bcadd(bcadd($acc, $quar, 3), bcadd($qual, $surp, 3), 3);

        return $this->service->saisirBrouillon($f['bl'], [[
            'id_bc_ligne'              => $f['ligne'],
            'quantite_recue'           => $recu,
            'quantite_acceptee'        => $acc,
            'quantite_quarantaine'     => $quar,
            'quantite_refusee_qualite' => $qual,
            'quantite_refusee_surplus' => $surp,
        ]], 6);
    }

    private function total(?string $source, ?string $cible): string
    {
        $t = '0.000';
        foreach ($this->stock->appels as $a) {
            if ($a['source'] === $source && $a['cible'] === $cible) {
                $t = bcadd($t, $a['quantite'], 3);
            }
        }

        return $t;
    }

    private function ligneBc(int $id): array
    {
        return $this->db->table('bon_commande_ligne')->where('id_bc_ligne', $id)->get()->getRowArray();
    }

    private function statutBc(int $id): string
    {
        return (string) $this->db->table('bon_commande')->where('id_bc', $id)->get()->getRow('statut');
    }

    private function statutBr(int $id): string
    {
        return (string) $this->db->table('bon_reception')->where('id_br', $id)->get()->getRow('statut');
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

    // ----- Les trois exemples du document métier -----

    public function testExempleDuSucre(): void
    {
        $f    = $this->preparer(1, '10.000', '20.000');
        $idBr = $this->brouillon($f, ['acc' => '12', 'qual' => '2', 'surp' => '6']);

        $this->service->validerReception($idBr, 6);

        $this->assertSame('10.000', $this->total('EN_ROUTE', 'DISPONIBLE'));
        $this->assertSame('2.000', $this->total(null, 'DISPONIBLE'));       // disponible = 10 + 2 = 12
        $this->assertSame('8.000', $this->total(null, 'A_RETOURNER'));      // 2 qualité + 6 surplus
        $this->assertSame('0.000', $this->total(null, 'QUARANTAINE'));

        $this->assertCount(2, $this->retour->retours);
        $this->assertSame(['QUALITE', '2.000'], [$this->retour->retours[0]['motif'], $this->retour->retours[0]['quantite']]);
        $this->assertSame(['SURPLUS', '6.000'], [$this->retour->retours[1]['motif'], $this->retour->retours[1]['quantite']]);

        $ligne = $this->ligneBc($f['ligne']);
        $this->assertSame('12.000', $ligne['quantite_acceptee_cumulee']);
        $this->assertSame('CLOTUREE', $ligne['statut_ligne']);
        $this->assertSame('RECU', $this->statutBc($f['bc']));
        $this->assertSame('VALIDE', $this->statutBr($idBr));
    }

    public function testExempleDesSacs(): void
    {
        // commandé 100, 98 reçus : 95 acceptés, 3 refusés (abîmés), 2 non livrés
        $f    = $this->preparer(3, '100.000', '98.000');
        $idBr = $this->brouillon($f, ['acc' => '95', 'qual' => '3']);

        $this->service->validerReception($idBr, 6);

        $this->assertSame('95.000', $this->total('EN_ROUTE', 'DISPONIBLE'));
        $this->assertSame('0.000', $this->total(null, 'DISPONIBLE'));
        $this->assertSame('3.000', $this->total(null, 'A_RETOURNER'));
        $this->assertCount(1, $this->retour->retours);

        $ligne = $this->ligneBc($f['ligne']);
        $this->assertSame('95.000', $ligne['quantite_acceptee_cumulee']); // reliquat = 5 : "en route" garde 5
        $this->assertSame('OUVERTE', $ligne['statut_ligne']);
        $this->assertSame('PARTIELLEMENT_RECU', $this->statutBc($f['bc']));
    }

    public function testDepassementDeToleranceRefuseLeBr(): void
    {
        // ordinateur : surplus non autorisé, maximum 10
        $f    = $this->preparer(3, '10.000', '12.000');
        $idBr = $this->brouillon($f, ['acc' => '12']);

        $this->assertSame('TOLERANCE_DEPASSEE', $this->codeErreur(fn () => $this->service->validerReception($idBr, 6)));

        $this->assertCount(0, $this->stock->appels);
        $this->assertCount(0, $this->retour->retours);
        $this->assertSame('BROUILLON', $this->statutBr($idBr));
        $this->assertSame('0.000', $this->ligneBc($f['ligne'])['quantite_acceptee_cumulee']);
    }

    // ----- Quarantaine -----

    public function testQuarantainePuisRemiseEnStock(): void
    {
        // 5 commandés : 4 acceptés, 1 en quarantaine
        $f    = $this->preparer(3, '5.000', '5.000');
        $idBr = $this->brouillon($f, ['acc' => '4', 'quar' => '1']);

        $this->service->validerReception($idBr, 6);

        $this->assertSame('4.000', $this->total('EN_ROUTE', 'DISPONIBLE'));
        $this->assertSame('1.000', $this->total(null, 'QUARANTAINE'));
        $this->assertCount(1, $this->quarantaine->lots);
        $this->assertSame(3, $this->quarantaine->lots[0]['idProduit']);
        $this->assertSame('1.000', $this->quarantaine->lots[0]['quantite']);

        $ligne = $this->ligneBc($f['ligne']);
        $this->assertSame('4.000', $ligne['quantite_acceptee_cumulee']);
        $this->assertSame('OUVERTE', $ligne['statut_ligne']);

        // sortie de quarantaine : la tonne comble le reliquat
        $this->assertSame('1.000', $this->service->accepterApresQuarantaine($f['ligne'], '1', 6));

        $ligne = $this->ligneBc($f['ligne']);
        $this->assertSame('5.000', $ligne['quantite_acceptee_cumulee']);
        $this->assertSame('CLOTUREE', $ligne['statut_ligne']);
        $this->assertSame('RECU', $this->statutBc($f['bc']));

        // une remise en stock de trop dépasse la tolérance
        $this->assertSame('TOLERANCE_DEPASSEE', $this->codeErreur(
            fn () => $this->service->accepterApresQuarantaine($f['ligne'], '1', 6)
        ));
    }

    // ----- Réceptions successives (reliquat) -----

    public function testSecondeReceptionComblerLeReliquat(): void
    {
        // 100 commandés, 70 déjà acceptés : on reçoit les 30 restants
        $f    = $this->preparer(3, '100.000', '30.000', '70.000');
        $idBr = $this->brouillon($f, ['acc' => '30']);

        $this->service->validerReception($idBr, 6);

        $this->assertSame('30.000', $this->total('EN_ROUTE', 'DISPONIBLE'));
        $ligne = $this->ligneBc($f['ligne']);
        $this->assertSame('100.000', $ligne['quantite_acceptee_cumulee']);
        $this->assertSame('CLOTUREE', $ligne['statut_ligne']);
    }

    public function testLeCumulEstPrisEnCompteDansLaTolerance(): void
    {
        $f    = $this->preparer(3, '100.000', '40.000', '70.000');
        $idBr = $this->brouillon($f, ['acc' => '40']); // 70 + 40 = 110 > 100

        $this->assertSame('TOLERANCE_DEPASSEE', $this->codeErreur(fn () => $this->service->validerReception($idBr, 6)));
        $this->assertCount(0, $this->stock->appels);
    }

    // ----- Brouillon et validation -----

    public function testSommeIncoherenteEstRefusee(): void
    {
        $f = $this->preparer(1, '10.000', '10.000');

        $this->assertSame('REPARTITION_INCOHERENTE', $this->codeErreur(
            fn () => $this->brouillon($f, ['recu' => '10', 'acc' => '5'])
        ));
    }

    public function testUnSeulBrParBl(): void
    {
        $f = $this->preparer(1, '10.000', '10.000');
        $this->brouillon($f, ['acc' => '10']);

        $this->assertSame('BR_DEJA_SAISI', $this->codeErreur(fn () => $this->brouillon($f, ['acc' => '10'])));
    }

    public function testBrDejaValideNePeutPasEtreRevalide(): void
    {
        $f    = $this->preparer(1, '10.000', '10.000');
        $idBr = $this->brouillon($f, ['acc' => '10']);
        $this->service->validerReception($idBr, 6);
        $nb = count($this->stock->appels);

        $this->assertSame('BR_DEJA_VALIDE', $this->codeErreur(fn () => $this->service->validerReception($idBr, 6)));
        $this->assertCount($nb, $this->stock->appels);
    }

    public function testLigneHorsCommandeEtQuantiteInvalide(): void
    {
        $f = $this->preparer(1, '10.000', '10.000');

        $this->assertSame('LIGNE_HORS_COMMANDE', $this->codeErreur(
            fn () => $this->service->saisirBrouillon($f['bl'], [['id_bc_ligne' => 99999999, 'quantite_recue' => '1', 'quantite_acceptee' => '1']], 6)
        ));
        $this->assertSame('QUANTITE_INVALIDE', $this->codeErreur(
            fn () => $this->service->saisirBrouillon($f['bl'], [['id_bc_ligne' => $f['ligne'], 'quantite_recue' => '-1', 'quantite_acceptee' => '-1']], 6)
        ));
        $this->assertSame('BL_INTROUVABLE', $this->codeErreur(
            fn () => $this->service->saisirBrouillon(99999999, [['id_bc_ligne' => $f['ligne']]], 6)
        ));
        $this->assertSame('BR_INTROUVABLE', $this->codeErreur(fn () => $this->service->validerReception(99999999, 6)));
    }
}