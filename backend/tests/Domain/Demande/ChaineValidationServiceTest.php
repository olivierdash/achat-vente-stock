<?php

declare(strict_types=1);

namespace Tests\Domain\Demande;

use App\Domain\Demande\ChaineValidationService;
use App\Domain\Socle\HierarchieService;
use App\Domain\Socle\ParametreService;
use App\Exceptions\RegleMetierException;
use App\Models\Socle\DepartementModel;
use App\Models\Socle\RoleModel;
use App\Models\Socle\UtilisateurModel;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Construction de la chaîne de validation (section 3.2).
 *
 * @internal
 */
final class ChaineValidationServiceTest extends TestCase
{
    public function testJean500000ArUnSeulNiveau(): void
    {
        $service = $this->serviceJean();
        $etapes = $service->construireChaine(3, '500000', false);

        $this->assertSame(['Rakoto', 'FINANCE'], array_column($etapes, 'cible'));
        $this->assertSame([1, 2], array_column($etapes, 'ordre'));
        $this->assertSame(2, $etapes[0]['id_validateur_attendu']);
        $this->assertNull($etapes[0]['id_role_attendu']);
        $this->assertNull($etapes[1]['id_validateur_attendu']);
        $this->assertSame(10, $etapes[1]['id_role_attendu']); // FINANCE
    }

    public function testJean5000000ArDeuxNiveaux(): void
    {
        $service = $this->serviceJean();
        $etapes = $service->construireChaine(3, '5000000', false);

        $this->assertSame(['Rakoto', 'Rasoa', 'FINANCE'], array_column($etapes, 'cible'));
    }

    public function testJean15000000ArAjouteDG(): void
    {
        $service = $this->serviceJean();
        $etapes = $service->construireChaine(3, '15000000', false);

        $this->assertSame(['Rakoto', 'Rasoa', 'FINANCE', 'DG'], array_column($etapes, 'cible'));
    }

    public function testDerogationAjouteDGMemeSiMontantFaible(): void
    {
        $service = $this->serviceJean();
        $etapes = $service->construireChaine(3, '500000', true);

        $this->assertSame(['Rakoto', 'FINANCE', 'DG'], array_column($etapes, 'cible'));
    }

    public function testRakotoLuiMemeSauteSonNiveau(): void
    {
        $service = $this->serviceJean();
        $etapes = $service->construireChaine(2, '5000000', false);

        $this->assertSame(['Rasoa', 'FINANCE'], array_column($etapes, 'cible'));
    }

    public function testManagerInactifEstSaute(): void
    {
        $service = $this->serviceJean(actifRakoto: false);
        $etapes = $service->construireChaine(3, '5000000', false);

        $this->assertSame(['Rasoa', 'FINANCE'], array_column($etapes, 'cible'));
    }

    public function testDepartementSansManagerMonteAuParent(): void
    {
        $service = $this->serviceJean(managerAtelier: null);
        $etapes = $service->construireChaine(3, '5000000', false);

        $this->assertSame(['Rasoa', 'FINANCE'], array_column($etapes, 'cible'));
    }

    public function testDemandeurEnHautDeHierarchieAjouteDG(): void
    {
        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->method('trouverParId')->willReturnMap([
            [1, ['id_utilisateur' => 1, 'nom' => 'DG', 'id_departement' => 1, 'actif' => 1, 'role' => 'DG']],
        ]);

        $departements = $this->createMock(DepartementModel::class);
        $departements->method('find')->willReturnMap([
            [1, ['id_departement' => 1, 'id_manager' => null, 'id_departement_parent' => null]],
        ]);

        $service = $this->serviceAvec($utilisateurs, $departements);
        $etapes = $service->construireChaine(1, '500000', false);

        $this->assertSame(['FINANCE', 'DG'], array_column($etapes, 'cible'));
    }

    public function testMontantInvalideEstRefuse(): void
    {
        $service = $this->serviceJean();
        $this->expectCode('MONTANT_INVALIDE', fn () => $service->construireChaine(3, '0', false));
    }

    public function testDemandeurInexistantEstRefuse(): void
    {
        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->method('trouverParId')->willReturn(null);
        $departements = $this->createMock(DepartementModel::class);

        $service = $this->serviceAvec($utilisateurs, $departements);
        $this->expectCode('DEMANDEUR_INTROUVABLE', fn () => $service->construireChaine(999, '1000000', false));
    }

    private function serviceJean(bool $actifRakoto = true, ?int $managerAtelier = 2): ChaineValidationService
    {
        /** @var UtilisateurModel&MockObject $utilisateurs */
        $utilisateurs = $this->createMock(UtilisateurModel::class);
        $utilisateurs->method('trouverParId')->willReturnCallback(
            static function (int $id) use ($actifRakoto): ?array {
                $map = [
                    1 => ['id_utilisateur' => 1, 'nom' => 'DG1', 'email' => 'dg@test.com', 'id_departement' => 1, 'actif' => 1, 'role' => 'DG'],
                    2 => ['id_utilisateur' => 2, 'nom' => 'Rakoto', 'email' => 'rakoto@test.com', 'id_departement' => 3, 'actif' => $actifRakoto ? 1 : 0, 'role' => 'EMPLOYE'],
                    3 => ['id_utilisateur' => 3, 'nom' => 'Jean', 'email' => 'jean@test.com', 'id_departement' => 3, 'actif' => 1, 'role' => 'EMPLOYE'],
                    4 => ['id_utilisateur' => 4, 'nom' => 'Rasoa', 'email' => 'rasoa@test.com', 'id_departement' => 2, 'actif' => 1, 'role' => 'EMPLOYE'],
                    5 => ['id_utilisateur' => 5, 'nom' => 'Finance1', 'email' => 'finance@test.com', 'id_departement' => 7, 'actif' => 1, 'role' => 'FINANCE'],
                ];

                return $map[$id] ?? null;
            }
        );

        /** @var DepartementModel&MockObject $departements */
        $departements = $this->createMock(DepartementModel::class);
        $departements->method('find')->willReturnCallback(
            static function (int $id) use ($managerAtelier): ?array {
                $map = [
                    1 => ['id_departement' => 1, 'titre' => 'DG', 'id_manager' => 1, 'id_departement_parent' => null],
                    2 => ['id_departement' => 2, 'titre' => 'Production', 'id_manager' => 4, 'id_departement_parent' => 1],
                    3 => ['id_departement' => 3, 'titre' => 'Atelier', 'id_manager' => $managerAtelier, 'id_departement_parent' => 2],
                    7 => ['id_departement' => 7, 'titre' => 'Finance', 'id_manager' => null, 'id_departement_parent' => 1],
                ];

                return $map[$id] ?? null;
            }
        );

        return $this->serviceAvec($utilisateurs, $departements);
    }

    private function serviceAvec($utilisateurs, $departements): ChaineValidationService
    {
        /** @var ParametreService&MockObject $parametres */
        $parametres = $this->getMockBuilder(ParametreService::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $parametres->method('get')->willReturnCallback(static function (string $cle): string {
            return match ($cle) {
                'SEUIL_DIRECTION' => '1000000',
                'SEUIL_DG' => '10000000',
                default => '0',
            };
        });

        // Stub RoleModel: where() is magic in CI Model, so use a simple subclass.
        $roles = new class extends RoleModel {
            public string $dernier = '';
            public function where($field = null, $value = null): static { $this->dernier = (string) $value; return $this; }
            public function first(): ?array {
                return match ($this->dernier) {
                    'FINANCE' => ['id_role' => 10, 'libelle' => 'FINANCE'],
                    'DG' => ['id_role' => 20, 'libelle' => 'DG'],
                    default => null,
                };
            }
        };

        $hierarchie = new HierarchieService($departements, $utilisateurs);

        return new ChaineValidationService($parametres, $departements, $utilisateurs, $hierarchie, $roles);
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
