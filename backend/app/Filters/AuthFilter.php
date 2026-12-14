<?php

namespace App\Filters;

use App\Domain\Socle\AuthService;
use App\Exceptions\RegleMetierException;
use App\Models\Socle\UtilisateurModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $entete = $request->getHeaderLine('Authorization');

        if (! str_starts_with($entete, 'Bearer ')) {
            return $this->refus('JETON_ABSENT', 'Connexion requise.');
        }

        $auth = new AuthService();

        try {
            $contenu = $auth->verifierJeton(substr($entete, 7));
        } catch (RegleMetierException $e) {
            return $this->refus($e->codeErreur(), $e->getMessage(), $e->statutHttp());
        }

        $ligne = (new UtilisateurModel())->trouverParId((int) $contenu['sub']);

        if ($ligne === null || ! (int) $ligne['actif']) {
            return $this->refus('COMPTE_INACTIF', 'Ce compte est désactivé.');
        }

        $auth->definirUtilisateurCourant($auth->profil($ligne));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function refus(string $code, string $message, int $http = 401): ResponseInterface
    {
        return service('response')
            ->setStatusCode($http)
            ->setJSON(['ok' => false, 'erreur' => ['code' => $code, 'message' => $message]]);
    }
}