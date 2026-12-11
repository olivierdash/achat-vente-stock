<?php

declare(strict_types=1);

namespace Tests\Domain\Commande;

use App\Domain\Commande\BonCommandeService;
use App\Domain\Socle\AuditService;
use App\Domain\Socle\NumeroService;
use App\Exceptions\RegleMetierException;
use App\Models\Commande\BonCommandeLigneModel;
use App\Models\Commande\BonCommandeModel;
use CodeIgniter\Test\CIUnitTestCase;

class FauxModele
{
    protected array $lignes;
    protected array $conditions = [];
    protected int $prochainId;

    public function __construct(array $lignes = [], int $prochainId = 1) { $this->lignes = $lignes; $this->prochainId = $prochainId; }
    public function find($id = null) { return $this->lignes[(int) $id] ?? null; }
    public function where($champ, $valeur = null) { $this->conditions[$champ] = $valeur; return $this; }
    public function first() { $lignes = $this->filtrer(); return $lignes === [] ? null : reset($lignes); }
    public function findAll() { return array_values($this->filtrer()); }
    public function insert($ligne) { $id = $this->prochainId++; $ligne[$this->cle()] = $id; $this->lignes[$id] = $ligne; return $id; }
    public function update($id, $ligne) { $this->lignes[(int) $id] = array_merge($this->lignes[(int) $id], $ligne); return true; }
    public function toutes(): array { return $this->lignes; }
    protected function cle(): string { return 'id'; }
    protected function filtrer(): array { $resultat = array_filter($this->lignes, function ($ligne) { foreach ($this->conditions as $champ => $valeur) if (($ligne[$champ] ?? null) !== $valeur) return false; return true; }); $this->conditions = []; return $resultat; }
}

class FauxBonCommandeModel extends BonCommandeModel
{
    private array $lignes = []; private array $conditions = []; private int $prochainId = 1;
    public function __construct() {}
    public function find($id = null) { return $this->lignes[(int) $id] ?? null; }
    public function where($champ, $valeur = null, ?bool $escape = null) { $this->conditions[$champ] = $valeur; return $this; }
    public function first() { $lignes = $this->filtrer(); return $lignes === [] ? null : reset($lignes); }
    public function findAll(?int $limit = null, int $offset = 0) { return array_values($this->filtrer()); }
    public function insert($ligne = null, bool $returnID = true) { $id = $this->prochainId++; $ligne['id_bc'] = $id; $this->lignes[$id] = $ligne; return $id; }
    public function update($id = null, $ligne = null): bool { $this->lignes[(int) $id] = array_merge($this->lignes[(int) $id], (array) $ligne); return true; }
    public function orderBy(string $orderBy, string $direction = '', ?bool $escape = null) { return $this; }
    public function toutes(): array { return $this->lignes; }
    private function filtrer(): array { $r = array_filter($this->lignes, function ($ligne) { foreach ($this->conditions as $c => $v) if (($ligne[$c] ?? null) !== $v) return false; return true; }); $this->conditions = []; return $r; }
}

class FauxBonCommandeLigneModel extends BonCommandeLigneModel
{
    private array $lignes = []; private array $conditions = []; private int $prochainId = 1;
    public function __construct() {}
    public function where($champ, $valeur = null, ?bool $escape = null) { $this->conditions[$champ] = $valeur; return $this; }
    public function first() { $lignes = $this->filtrer(); return $lignes === [] ? null : reset($lignes); }
    public function findAll(?int $limit = null, int $offset = 0) { return array_values($this->filtrer()); }
    public function insert($ligne = null, bool $returnID = true) { $id = $this->prochainId++; $ligne['id_bc_ligne'] = $id; $this->lignes[$id] = $ligne + ['quantite_acceptee_cumulee' => '0.000']; return $id; }
    public function update($id = null, $ligne = null): bool { $this->lignes[(int) $id] = array_merge($this->lignes[(int) $id], (array) $ligne); return true; }
    public function toutes(): array { return $this->lignes; }
    private function filtrer(): array { $r = array_filter($this->lignes, function ($ligne) { foreach ($this->conditions as $c => $v) if (($ligne[$c] ?? null) !== $v) return false; return true; }); $this->conditions = []; return $r; }
}

class FauxNumeroService extends NumeroService { public function __construct() {} public function suivant(string $type): string { return 'BC-2026-0001'; } }
class FauxAuditService extends AuditService { public array $logs = []; public function __construct() {} public function log(?int $idUtilisateur, string $action, string $typeCible, int $idCible, array $details = []): void { $this->logs[] = compact('idUtilisateur', 'action', 'typeCible', 'idCible', 'details'); } }
class FauxStockService { public array $mouvements = []; public function deplacer(int $produit, ?string $source, ?string $cible, string $quantite, string $document, int $idDocument, int $utilisateur): void { $this->mouvements[] = compact('produit', 'source', 'cible', 'quantite', 'document', 'idDocument', 'utilisateur'); } }
class FauxDemandeService { public array $commandees = []; public array $cloturees = []; public function marquerCommandee(int $id): void { $this->commandees[] = $id; } public function cloturer(int $id): void { $this->cloturees[] = $id; } }
class FauxConnexion { public function transStart(): void {} public function transComplete(): void {} public function transRollback(): void {} public function transStatus(): bool { return true; } }

/** @internal */
final class BonCommandeServiceTest extends CIUnitTestCase
{
    private FauxBonCommandeModel $bons; private FauxBonCommandeLigneModel $lignes; private FauxStockService $stock; private FauxDemandeService $demandesService; private FauxModele $proformaLignes; private BonCommandeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bons = new FauxBonCommandeModel(); $this->lignes = new FauxBonCommandeLigneModel(); $this->stock = new FauxStockService(); $this->demandesService = new FauxDemandeService();
        $this->proformaLignes = new FauxModele([1 => ['id_proforma_ligne' => 1, 'id_proforma' => 7, 'id_ligne' => 4, 'prix_unitaire' => '1005000.00']]);
        $this->service = new BonCommandeService(
            $this->bons, $this->lignes,
            new FauxModele([9 => ['id_demande_achat' => 9, 'id_statut' => 1, 'id_proforma_choisi' => 7]]),
            new FauxModele([4 => ['id_ligne' => 4, 'id_demande_achat' => 9, 'id_produit' => 1, 'quantite_a_acheter' => '10.000']]),
            new FauxModele([7 => ['id_proforma' => 7, 'id_demande_achat' => 9, 'id_fournisseur' => 2, 'delai_livraison_jours' => 3, 'delai_paiement_jours' => 30]]),
            $this->proformaLignes, new FauxModele([1 => ['id_statut' => 1, 'libelle' => 'VALIDEE']]), new FauxModele(),
            new FauxNumeroService(), $this->stock, $this->demandesService, new FauxAuditService(), new FauxConnexion(), static fn (): string => '2026-01-10'
        );
    }

    public function testCreeLeBonDuSucreEtDeplaceDixEnRoute(): void
    {
        $this->assertSame(1, $this->service->creerDepuisDemande(9, 3));
        $this->assertSame('EN_ROUTE', $this->stock->mouvements[0]['cible']);
        $this->assertSame('10.000', $this->stock->mouvements[0]['quantite']);
        $this->assertSame([9], $this->demandesService->commandees);
    }

    public function testLePrixDuBonEstUneCopieDuProforma(): void
    {
        $this->service->creerDepuisDemande(9, 3);
        $this->proformaLignes->update(1, ['prix_unitaire' => '1.00']);
        $lignes = $this->lignes->toutes();
        $this->assertSame('1005000.00', reset($lignes)['prix_unitaire']);
    }

    public function testRefuseUneDemandeNonValidee(): void
    {
        $service = new BonCommandeService($this->bons, $this->lignes, new FauxModele([9 => ['id_demande_achat' => 9, 'id_statut' => 2, 'id_proforma_choisi' => 7]]), new FauxModele(), new FauxModele(), new FauxModele(), new FauxModele([2 => ['libelle' => 'BROUILLON']]), new FauxModele(), new FauxNumeroService(), $this->stock, $this->demandesService, new FauxAuditService(), new FauxConnexion());
        $this->expectException(RegleMetierException::class); $this->expectExceptionMessage('La demande doit être validée'); $service->creerDepuisDemande(9, 3);
    }

    public function testRefuseUnDeuxiemeBonPourLaMemeDemande(): void
    {
        $this->service->creerDepuisDemande(9, 3);
        $this->expectException(RegleMetierException::class); $this->service->creerDepuisDemande(9, 3);
    }

    public function testALigneOuverteEstVraiPuisFaux(): void
    {
        $id = $this->service->creerDepuisDemande(9, 3);
        $this->assertTrue($this->service->aLigneOuverte($id));
        $this->lignes->update(1, ['statut_ligne' => 'CLOTUREE']);
        $this->assertFalse($this->service->aLigneOuverte($id));
    }

    public function testCloturerSiTermineNeCloturePasAvecUneFactureNonPayee(): void
    {
        $id = $this->service->creerDepuisDemande(9, 3);
        $this->lignes->update(1, ['statut_ligne' => 'CLOTUREE']);
        $factures = new FauxModele([1 => ['id_facture' => 1, 'id_bc' => $id, 'statut' => 'VALIDEE']]);
        $service = new BonCommandeService($this->bons, $this->lignes, new FauxModele(), new FauxModele(), new FauxModele(), new FauxModele(), new FauxModele(), $factures, new FauxNumeroService(), $this->stock, $this->demandesService, new FauxAuditService(), new FauxConnexion());
        $service->cloturerSiTermine($id);
        $this->assertSame('EMIS', $this->bons->find($id)['statut']);
    }
}
