<?php

namespace App\Controllers\Api\V1\Socle;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\AuthService;
use App\Exceptions\RegleMetierException;

class AuthController extends BaseApiController
{
    public function connexion()
    {
        return $this->executer(function () {
            $corps = $this->request->getJSON(true) ?? [];
            $email = trim((string) ($corps['email'] ?? ''));
            $mdp   = (string) ($corps['mot_de_passe'] ?? '');

            if ($email === '' || $mdp === '') {
                throw new RegleMetierException('CHAMP_REQUIS', "L'email et le mot de passe sont obligatoires.");
            }

            return (new AuthService())->connecter($email, $mdp);
        });
    }

    public function moi()
    {
        return $this->executer(fn () => (new AuthService())->utilisateurCourant());
    }
}