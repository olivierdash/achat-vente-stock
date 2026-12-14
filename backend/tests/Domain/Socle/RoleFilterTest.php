<?php

namespace Tests\Domain\Socle;

use App\Domain\Socle\AuthService;
use App\Filters\RoleFilter;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class RoleFilterTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        (new AuthService())->definirUtilisateurCourant(null);
        parent::tearDown();
    }

    private function connecterEn(string $role): void
    {
        (new AuthService())->definirUtilisateurCourant([
            'id_utilisateur' => 5,
            'nom'            => 'Jean',
            'email'          => 'jean@x.mg',
            'role'           => $role,
            'id_departement' => 2,
        ]);
    }

    public function testRoleInterditDonne403(): void
    {
        $this->connecterEn('EMPLOYE');

        $reponse = (new RoleFilter())->before(service('request'), ['FINANCE', 'DG']);
        $corps   = json_decode($reponse->getBody(), true);

        $this->assertSame(403, $reponse->getStatusCode());
        $this->assertFalse($corps['ok']);
        $this->assertSame('NON_AUTORISE', $corps['erreur']['code']);
    }

    public function testRoleAutoriseLaisseDePasser(): void
    {
        $this->connecterEn('FINANCE');

        $this->assertNull((new RoleFilter())->before(service('request'), ['FINANCE', 'DG']));
    }

    public function testSansUtilisateurDonne401(): void
    {
        $reponse = (new RoleFilter())->before(service('request'), ['FINANCE', 'DG']);
        $corps   = json_decode($reponse->getBody(), true);

        $this->assertSame(401, $reponse->getStatusCode());
        $this->assertSame('JETON_ABSENT', $corps['erreur']['code']);
    }
}