<?php

namespace Tests\Domain\Socle;

use App\Domain\Socle\HierarchieService;
use App\Models\Socle\DepartementModel;
use App\Models\Socle\UtilisateurModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class HierarchieServiceTest extends CIUnitTestCase
{
    private function departements(array $lignes): DepartementModel
    {
        return new class ($lignes) extends DepartementModel {
            public function __construct(private array $tableauDepartements)
            {
                parent::__construct();
            }

            public function find($id = null)
            {
                return $this->tableauDepartements[$id] ?? null;
            }
        };
    }

    private function utilisateurs(array $lignes): UtilisateurModel
    {
        return new class ($lignes) extends UtilisateurModel {
            public function __construct(private array $tableauUtilisateurs)
            {
                parent::__construct();
            }

            public function trouverParId(int $id): ?array
            {
                return $this->tableauUtilisateurs[$id] ?? null;
            }

            public function premierActifDeRole(string $role, int $sauf = 0): ?array
            {
                foreach ($this->tableauUtilisateurs as $ligne) {
                    if ($ligne['role'] === $role && (int) $ligne['actif'] === 1 && $ligne['id_utilisateur'] !== $sauf) {
                        return $ligne;
                    }
                }

                return null;
            }
        };
    }

    private function dept(int $id, string $titre, ?int $parent, ?int $manager): array
    {
        return ['id_departement' => $id, 'titre' => $titre, 'id_departement_parent' => $parent, 'id_manager' => $manager];
    }

    private function user(int $id, string $nom, string $role, int $dept, int $actif = 1): array
    {
        return [
            'id_utilisateur' => $id, 'nom' => $nom, 'email' => strtolower($nom) . '@x.mg',
            'role' => $role, 'id_departement' => $dept, 'actif' => $actif,
        ];
    }

    /** L'exemple du document : Production (Rasoa) > Atelier (Rakoto), Jean à l'Atelier. */
    private function departementsBase(): array
    {
        return [
            1 => $this->dept(1, 'Production', null, 3),
            2 => $this->dept(2, 'Atelier', 1, 2),
        ];
    }

    private function utilisateursBase(): array
    {
        return [
            1 => $this->user(1, 'Jean', 'EMPLOYE', 2),
            2 => $this->user(2, 'Rakoto', 'EMPLOYE', 2),
            3 => $this->user(3, 'Rasoa', 'DG', 1),
        ];
    }

    private function service(array $departements, array $utilisateurs): HierarchieService
    {
        return new HierarchieService($this->departements($departements), $this->utilisateurs($utilisateurs));
    }

    public function testLeSuperieurDeJeanEstRakoto(): void
    {
        $r = $this->service($this->departementsBase(), $this->utilisateursBase())->superieurDe(1);

        $this->assertSame(2, $r['id_utilisateur']);
        $this->assertSame('Rakoto', $r['nom']);
    }

    public function testLeSuperieurDeRakotoEstRasoa(): void
    {
        $r = $this->service($this->departementsBase(), $this->utilisateursBase())->superieurDe(2);

        $this->assertSame(3, $r['id_utilisateur']);
    }

    public function testUnManagerInactifEstSaute(): void
    {
        $utilisateurs        = $this->utilisateursBase();
        $utilisateurs[2]['actif'] = 0;

        $r = $this->service($this->departementsBase(), $utilisateurs)->superieurDe(1);

        $this->assertSame(3, $r['id_utilisateur']);
    }

    public function testUnDepartementSansManagerMonteDUnNiveau(): void
    {
        $departements                  = $this->departementsBase();
        $departements[2]['id_manager'] = null;

        $r = $this->service($departements, $this->utilisateursBase())->superieurDe(1);

        $this->assertSame(3, $r['id_utilisateur']);
    }

    public function testSansAucunManagerOnPrendUnDg(): void
    {
        $departements                  = $this->departementsBase();
        $departements[1]['id_manager'] = null;
        $departements[2]['id_manager'] = null;

        $r = $this->service($departements, $this->utilisateursBase())->superieurDe(1);

        $this->assertSame('DG', $r['role']);
        $this->assertSame(3, $r['id_utilisateur']);
    }

    public function testUneHierarchieCirculaireSeTermine(): void
    {
        $departements                          = $this->departementsBase();
        $departements[1]['id_departement_parent'] = 2; // Production -> Atelier -> Production...
        $departements[1]['id_manager']         = null;
        $departements[2]['id_manager']         = null;

        $r = $this->service($departements, $this->utilisateursBase())->superieurDe(1);

        $this->assertSame(3, $r['id_utilisateur']);
    }

    public function testLeDgSeulN_aPasDeSuperieur(): void
    {
        $r = $this->service($this->departementsBase(), $this->utilisateursBase())->superieurDe(3);

        $this->assertNull($r);
    }

    public function testUtilisateurInconnu(): void
    {
        $r = $this->service($this->departementsBase(), $this->utilisateursBase())->superieurDe(99);

        $this->assertNull($r);
    }

    public function testManagerDeLAtelier(): void
    {
        $r = $this->service($this->departementsBase(), $this->utilisateursBase())->managerDe(2);

        $this->assertSame('Rakoto', $r['nom']);
    }

    public function testManagerDUnDepartementInconnu(): void
    {
        $r = $this->service($this->departementsBase(), $this->utilisateursBase())->managerDe(99);

        $this->assertNull($r);
    }
}