<?php

namespace Tests\Domain\Socle;

use App\Domain\Socle\CatalogueService;
use App\Exceptions\RegleMetierException;
use App\Models\Socle\CategorieProduitModel;
use App\Models\Socle\CategorieDepartementModel;
use App\Models\Socle\ProduitModel;
use App\Models\Socle\FournisseurModel;
use CodeIgniter\Test\CIUnitTestCase;

class FakeCategorieModel extends CategorieProduitModel
{
    private array $rows = [];
    private int $nextId = 1;
    private array $whereCond = [];

    public function __construct() {}
    public function find($id = null) { return $this->rows[(int) $id] ?? null; }
    public function findAll(?int $limit = null, int $offset = 0) { return array_values($this->rows); }
    public function insert($data = null, bool $returnID = true) { $id = $this->nextId++; $data['id_categorie'] = $id; $this->rows[$id] = $data; return $id; }
    public function update($id = null, $row = null): bool { if (isset($this->rows[(int) $id])) $this->rows[(int) $id] = array_merge($this->rows[(int) $id], (array) $row); return true; }
    public function where($key, $value = null, ?bool $escape = null) { $this->whereCond[$key] = $value; return $this; }
    public function first() { foreach ($this->rows as $r) { $ok = true; foreach ($this->whereCond as $k => $v) { if (($r[$k] ?? null) != $v) { $ok = false; break; } } if ($ok) { $this->whereCond = []; return $r; } } $this->whereCond = []; return null; }
    public function orderBy(string $orderBy, string $direction = '', ?bool $escape = null) { return $this; }
}

class FakeProduitModel extends ProduitModel
{
    private array $rows = [];
    private int $nextId = 1;
    private array $whereCond = [];

    public function __construct() {}
    public function find($id = null) { return $this->rows[(int) $id] ?? null; }
    public function findAll(?int $limit = null, int $offset = 0) { return array_values($this->rows); }
    public function insert($data = null, bool $returnID = true) { $id = $this->nextId++; $data['id_produit'] = $id; $this->rows[$id] = $data; return $id; }
    public function update($id = null, $row = null): bool { if (isset($this->rows[(int) $id])) $this->rows[(int) $id] = array_merge($this->rows[(int) $id], (array) $row); return true; }
    public function where($key, $value = null, ?bool $escape = null) { $this->whereCond[$key] = $value; return $this; }
    public function first() { foreach ($this->rows as $r) { $ok = true; foreach ($this->whereCond as $k => $v) { if (($r[$k] ?? null) != $v) { $ok = false; break; } } if ($ok) { $this->whereCond = []; return $r; } } $this->whereCond = []; return null; }
    public function orderBy(string $orderBy, string $direction = '', ?bool $escape = null) { return $this; }
}

class FakeFournisseurModel extends FournisseurModel
{
    private array $rows = [];
    private int $nextId = 1;
    private array $whereCond = [];

    public function __construct() {}
    public function find($id = null) { return $this->rows[(int) $id] ?? null; }
    public function findAll(?int $limit = null, int $offset = 0) { return array_values($this->rows); }
    public function insert($data = null, bool $returnID = true) { $id = $this->nextId++; $data['id_fournisseur'] = $id; $this->rows[$id] = $data; return $id; }
    public function update($id = null, $row = null): bool { if (isset($this->rows[(int) $id])) $this->rows[(int) $id] = array_merge($this->rows[(int) $id], (array) $row); return true; }
    public function where($key, $value = null, ?bool $escape = null) { $this->whereCond[$key] = $value; return $this; }
    public function first() { foreach ($this->rows as $r) { $ok = true; foreach ($this->whereCond as $k => $v) { if (($r[$k] ?? null) != $v) { $ok = false; break; } } if ($ok) { $this->whereCond = []; return $r; } } $this->whereCond = []; return null; }
    public function orderBy(string $orderBy, string $direction = '', ?bool $escape = null) { return $this; }
}

/**
 * @internal
 */
final class CatalogueServiceTest extends CIUnitTestCase
{
    private CatalogueService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CatalogueService(
            new FakeCategorieModel(),
            new CategorieDepartementModel(), // unused in these tests
            new FakeProduitModel(),
            new FakeFournisseurModel()
        );
    }

    // CATEGORIES
    public function testCreeCategorie(): void
    {
        $id = $this->service->creerCategorie(['nom' => 'Test']);
        $this->assertSame('Test', $this->service->trouverCategorie($id)['nom']);
    }

    public function testRefuseCategorieSansNom(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->service->creerCategorie(['nom' => '']);
    }

    public function testRefuseCategorieDoublon(): void
    {
        $this->service->creerCategorie(['nom' => 'Doublon']);
        $this->expectException(RegleMetierException::class);
        $this->service->creerCategorie(['nom' => 'Doublon']);
    }

    // PRODUITS
    public function testCreeProduit(): void
    {
        $id = $this->service->creerProduit([
            'code' => 'P001', 'nom' => 'Test', 'unite' => 'kg', 'id_categorie' => 1,
            'tolerance_pct' => 5, 'duree_max_quarantaine_jours' => 7,
        ]);
        $this->assertSame('P001', $this->service->trouverProduit($id)['code']);
    }

    public function testRefuseProduitCodeDoublon(): void
    {
        $this->service->creerProduit(['code' => 'P001', 'nom' => 'A', 'unite' => 'kg', 'id_categorie' => 1, 'tolerance_pct' => 0, 'duree_max_quarantaine_jours' => 7]);
        $this->expectException(RegleMetierException::class);
        $this->service->creerProduit(['code' => 'P001', 'nom' => 'B', 'unite' => 'kg', 'id_categorie' => 1, 'tolerance_pct' => 0, 'duree_max_quarantaine_jours' => 7]);
    }

    public function testRefuseToleranceNegative(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->service->creerProduit([
            'code' => 'P002', 'nom' => 'X', 'unite' => 'kg', 'id_categorie' => 1,
            'tolerance_pct' => -5, 'duree_max_quarantaine_jours' => 7,
        ]);
    }

    public function testRefuseQuarantaineZero(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->service->creerProduit([
            'code' => 'P003', 'nom' => 'X', 'unite' => 'kg', 'id_categorie' => 1,
            'tolerance_pct' => 0, 'duree_max_quarantaine_jours' => 0,
        ]);
    }

    // FOURNISSEURS
    public function testRefuseFournisseurSansNom(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->service->creerFournisseur(['nom' => '']);
    }

    public function testRefuseDelaiRetourZero(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->service->creerFournisseur(['nom' => 'Test', 'delai_retour_jours' => 0]);
    }

    public function testCreeFournisseur(): void
    {
        $id = $this->service->creerFournisseur(['nom' => 'F1', 'delai_retour_jours' => 15]);
        $this->assertSame('F1', $this->service->trouverFournisseur($id)['nom']);
    }
}