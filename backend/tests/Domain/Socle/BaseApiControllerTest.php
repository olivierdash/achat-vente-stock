<?php

namespace Tests\Domain\Socle;

use App\Controllers\Api\V1\BaseApiController;
use App\Exceptions\NonAutoriseException;
use App\Exceptions\RegleMetierException;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Contrôleur minimal : executer() est protected, on l'appelle par cette porte.
 */
class ControleurDeTestApi extends BaseApiController
{
    public function lancer(callable $action, int $codeSucces = 200)
    {
        return $this->executer($action, $codeSucces);
    }
}

/**
 * @internal
 */
final class BaseApiControllerTest extends CIUnitTestCase
{
    private function controleur(): ControleurDeTestApi
    {
        $controleur = new ControleurDeTestApi();
        $controleur->initController(service('request'), service('response'), service('logger'));
        return $controleur;
    }

    public function testRegleMetierDonne422(): void
    {
        $reponse = $this->controleur()->lancer(static function () {
            throw new RegleMetierException('STOCK_INSUFFISANT', 'Stock insuffisant');
        });
        $corps = json_decode($reponse->getBody(), true);

        $this->assertSame(422, $reponse->getStatusCode());
        $this->assertFalse($corps['ok']);
        $this->assertSame('STOCK_INSUFFISANT', $corps['erreur']['code']);
        $this->assertSame('Stock insuffisant', $corps['erreur']['message']);
    }

    public function testRegleMetierAvecStatutPersonnalise(): void
    {
        $reponse = $this->controleur()->lancer(static function () {
            throw new RegleMetierException('DEJA_TRAITE', 'Déjà traité', 409);
        });

        $this->assertSame(409, $reponse->getStatusCode());
    }

    public function testNonAutoriseDonne403(): void
    {
        $reponse = $this->controleur()->lancer(static function () {
            throw new NonAutoriseException('Accès refusé.');
        });
        $corps = json_decode($reponse->getBody(), true);

        $this->assertSame(403, $reponse->getStatusCode());
        $this->assertSame('NON_AUTORISE', $corps['erreur']['code']);
    }

    public function testSuccesDonne200(): void
    {
        $reponse = $this->controleur()->lancer(static fn() => 'pong');
        $corps   = json_decode($reponse->getBody(), true);

        $this->assertSame(200, $reponse->getStatusCode());
        $this->assertTrue($corps['ok']);
        $this->assertSame('pong', $corps['data']);
    }
}
