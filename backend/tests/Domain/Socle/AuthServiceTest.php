<?php

namespace Tests\Domain\Socle;

use App\Domain\Socle\AuthService;
use App\Exceptions\RegleMetierException;
use App\Models\Socle\UtilisateurModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AuthServiceTest extends CIUnitTestCase
{
    private const CLE = 'cle-de-test-assez-longue-pour-hs256-0123456789';

    /** Faux modèle : renvoie toujours la ligne donnée, sans toucher à la base. */
    private function modeleAvec(?array $ligne): UtilisateurModel
    {
        return new class ($ligne) extends UtilisateurModel {
            public function __construct(private ?array $ligneFixe)
            {
                parent::__construct();
            }

            public function trouverParEmail(string $email): ?array
            {
                return $this->ligneFixe;
            }
        };
    }

    private function jean(int $actif = 1): array
    {
        return [
            'id_utilisateur' => 5,
            'nom'            => 'Jean',
            'email'          => 'jean@x.mg',
            'mot_de_passe'   => password_hash('secret123', PASSWORD_DEFAULT),
            'role'           => 'EMPLOYE',
            'id_departement' => 2,
            'actif'          => $actif,
        ];
    }

    private function service(?array $ligne, string $cle = self::CLE): AuthService
    {
        return new AuthService($this->modeleAvec($ligne), $cle);
    }

    private function attraper(callable $action): RegleMetierException
    {
        try {
            $action();
        } catch (RegleMetierException $e) {
            return $e;
        }
        $this->fail('Une RegleMetierException était attendue.');
    }

    public function testMauvaisMotDePasse(): void
    {
        $e = $this->attraper(fn () => $this->service($this->jean())->connecter('jean@x.mg', 'mauvais'));

        $this->assertSame('IDENTIFIANTS_INVALIDES', $e->codeErreur());
        $this->assertSame(401, $e->statutHttp());
    }

    public function testEmailInconnu(): void
    {
        $e = $this->attraper(fn () => $this->service(null)->connecter('inconnu@x.mg', 'secret123'));

        $this->assertSame('IDENTIFIANTS_INVALIDES', $e->codeErreur());
        $this->assertSame(401, $e->statutHttp());
    }

    public function testCompteInactif(): void
    {
        $e = $this->attraper(fn () => $this->service($this->jean(0))->connecter('jean@x.mg', 'secret123'));

        $this->assertSame('COMPTE_INACTIF', $e->codeErreur());
        $this->assertSame(401, $e->statutHttp());
    }

    public function testConnexionReussie(): void
    {
        $resultat = $this->service($this->jean())->connecter('jean@x.mg', 'secret123');

        $this->assertNotEmpty($resultat['jeton']);
        $this->assertSame(5, $resultat['utilisateur']['id_utilisateur']);
        $this->assertSame('EMPLOYE', $resultat['utilisateur']['role']);
        $this->assertArrayNotHasKey('mot_de_passe', $resultat['utilisateur']);
    }

    public function testJetonExpire(): void
    {
        $service = $this->service($this->jean());
        $jeton   = $service->genererJeton(['id_utilisateur' => 5], -10);

        $e = $this->attraper(fn () => $service->verifierJeton($jeton));

        $this->assertSame('JETON_EXPIRE', $e->codeErreur());
        $this->assertSame(401, $e->statutHttp());
    }

    public function testJetonFalsifie(): void
    {
        $jetonEtranger = $this->service($this->jean(), 'une-autre-cle-secrete-0123456789-abcdefghij')
            ->genererJeton(['id_utilisateur' => 5]);

        $e = $this->attraper(fn () => $this->service($this->jean())->verifierJeton($jetonEtranger));

        $this->assertSame('JETON_INVALIDE', $e->codeErreur());
        $this->assertSame(401, $e->statutHttp());
    }

    public function testJetonIllisible(): void
    {
        $e = $this->attraper(fn () => $this->service($this->jean())->verifierJeton('abc'));

        $this->assertSame('JETON_INVALIDE', $e->codeErreur());
    }

    public function testJetonValide(): void
    {
        $service = $this->service($this->jean());
        $jeton   = $service->genererJeton(['id_utilisateur' => 5]);

        $this->assertSame(5, $service->verifierJeton($jeton)['sub']);
    }
}