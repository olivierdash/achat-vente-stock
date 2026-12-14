<?php

namespace Tests\Domain\Socle;

use App\Domain\Socle\DepartementService;
use App\Exceptions\RegleMetierException;
use App\Models\Socle\DepartementModel;
use App\Models\Socle\UtilisateurModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Stub de DepartementModel : pas de base, uniquement des tableaux en mémoire.
 *
 * Pourquoi : les tests PHPUnit tournent sur SQLite (phpunit.dist.xml) qui n'a
 * pas le schéma MySQL → "no such table: db_departement". Le constructeur du
 * vrai DepartementModel ouvre une connexion DB, donc on ne l'appelle pas.
 *
 * Les signatures des overrides doivent matcher EXACTEMENT le parent
 * (CodeIgniter\Model), sinon PHP 8.3 lève une fatal.
 */
class FakeDepartementModel extends DepartementModel
{
    private array $rows = [];
    private int $nextId = 1;
    private ?int $lastInsertId = null;

    public function __construct()
    {
        // Pas de parent::__construct() → pas de connexion DB.
    }

    public function find($id = null)
    {
        return $this->rows[(int) $id] ?? null;
    }

    public function findAll(?int $limit = null, int $offset = 0)
    {
        $rows = array_values($this->rows);
        if ($limit !== null) {
            $rows = array_slice($rows, $offset, $limit);
        }
        return $rows;
    }

    public function insert($data = null, bool $returnID = true)
    {
        $id = $this->nextId++;
        $data['id_departement'] = $id;
        $this->rows[$id] = $data;
        $this->lastInsertId = $id;
        return $returnID ? $id : true;
    }

    public function update($id = null, $row = null): bool
    {
        if (isset($this->rows[(int) $id])) {
            $this->rows[(int) $id] = array_merge($this->rows[(int) $id], (array) $row);
        }
        return true;
    }

    public function orderBy(string $orderBy, string $direction = '', ?bool $escape = null)
    {
        return $this;
    }

    public function getInsertID()
    {
        return $this->lastInsertId;
    }
}

/**
 * Stub de UtilisateurModel : seul find() est utilisé par DepartementService::definirManager().
 */
class FakeUtilisateurModel extends UtilisateurModel
{
    private array $rows = [];

    public function __construct()
    {
        // Pas de parent::__construct() → pas de connexion DB.
    }

    // Le service appelle trouverParId() : on l'override, point.
    public function trouverParId(int $id): ?array
    {
        return $this->rows[$id] ?? null;
    }

    public function seed(array $row): void
    {
        $this->rows[(int) $row['id_utilisateur']] = $row;
    }
}
/**
 * @internal
 */
final class DepartementServiceTest extends CIUnitTestCase
{
    private FakeDepartementModel $depModel;
    private FakeUtilisateurModel $userModel;
    private DepartementService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->depModel  = new FakeDepartementModel();
        $this->userModel = new FakeUtilisateurModel();
        $this->service   = new DepartementService($this->depModel, $this->userModel);
    }

    public function testCreeEtRetrouveUnDepartementRacine(): void
    {
        $id = $this->service->creer('Production');
        $d  = $this->service->trouver($id);

        $this->assertSame('Production', $d['titre']);
        $this->assertNull($d['id_departement_parent']);
    }

    public function testCreeUnDepartementEnfant(): void
    {
        $prod    = $this->service->creer('Prod');
        $atelier = $this->service->creer('Atelier', $prod);

        $this->assertSame($prod, (int) $this->service->trouver($atelier)['id_departement_parent']);
    }

    public function testCreePlusieursNiveaux(): void
    {
        $p  = $this->service->creer('P');
        $n1 = $this->service->creer('N1', $p);
        $n2 = $this->service->creer('N2', $n1);

        $this->assertSame($n1, (int) $this->service->trouver($n2)['id_departement_parent']);
    }

    public function testListerRetourneLesDepartementsCrees(): void
    {
        $id1 = $this->service->creer('A');
        $id2 = $this->service->creer('B');

        $ids = array_column($this->service->lister(), 'id_departement');
        $this->assertContains($id1, $ids);
        $this->assertContains($id2, $ids);
    }

    public function testTrouverRefuseUnIdInconnu(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->service->trouver(999_999);
    }

    public function testModifierMetAJourLeTitre(): void
    {
        $id = $this->service->creer('Ancien');
        $this->service->modifier($id, 'Nouveau');

        $this->assertSame('Nouveau', $this->service->trouver($id)['titre']);
    }

    public function testDefinirManager(): void
    {
        $this->userModel->seed(['id_utilisateur' => 42, 'actif' => true]);
        $depId = $this->service->creer('D');

        $this->service->definirManager($depId, 42);

        $this->assertSame(42, (int) $this->service->trouver($depId)['id_manager']);
    }

    public function testCreerRefuseUnTitreVide(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->service->creer('');
    }

    public function testCreerRefuseUnParentInexistant(): void
    {
        $this->expectException(RegleMetierException::class);
        $this->service->creer('Orphelin', 999_999);
    }

    public function testModifierRefuseUnTitreVide(): void
    {
        $id = $this->service->creer('D');
        $this->expectException(RegleMetierException::class);
        $this->service->modifier($id, '');
    }
}