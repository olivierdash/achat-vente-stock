<?php

namespace App\Filters;

use App\Domain\Socle\AuthService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $utilisateur = (new AuthService())->utilisateurCourant();

        if ($utilisateur === null) {
            return $this->refus('JETON_ABSENT', 'Connexion requise.', 401);
        }

        if (! in_array($utilisateur['role'], $arguments ?? [], true)) {
            return $this->refus('NON_AUTORISE', "Votre rôle n'a pas accès à cette action.", 403);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function refus(string $code, string $message, int $http): ResponseInterface
    {
        return service('response')
            ->setStatusCode($http)
            ->setJSON(['ok' => false, 'erreur' => ['code' => $code, 'message' => $message]]);
    }
}