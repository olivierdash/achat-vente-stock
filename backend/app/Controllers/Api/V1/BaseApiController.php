<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Exceptions\NonAutoriseException;
use App\Exceptions\RegleMetierException;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Base commune aux contrôleurs de l'API JSON.
 *
 * Format succès : { "ok": true, "data": ... }
 * Format erreur : { "ok": false, "erreur": { "code": "...", "message": "..." } }
 */
abstract class BaseApiController extends BaseController
{
    protected function ok(mixed $data = null, int $code = 200): ResponseInterface
    {
        return $this->response
            ->setStatusCode($code)
            ->setJSON([
                'ok'   => true,
                'data' => $data,
            ]);
    }

    protected function erreur(string $code, string $message, int $http = 422): ResponseInterface
    {
        return $this->response
            ->setStatusCode($http)
            ->setJSON([
                'ok'     => false,
                'erreur' => [
                    'code'    => $code,
                    'message' => $message,
                ],
            ]);
    }

    /**
     * Exécute une action métier et convertit les exceptions connues en JSON.
     */
    protected function executer(callable $action, int $codeSucces = 200): ResponseInterface
    {
        try {
            return $this->ok($action(), $codeSucces);
        } catch (RegleMetierException $e) {
            return $this->erreur($e->codeErreur(), $e->getMessage(), $e->statutHttp());
        } catch (NonAutoriseException $e) {
            return $this->erreur($e->codeErreur(), $e->getMessage(), 403);
        } catch (Throwable $e) {
            log_message(
                'error',
                'Erreur API dans {file}:{line} : {message}',
                [
                    'file'    => $e->getFile(),
                    'line'    => $e->getLine(),
                    'message' => $e->getMessage(),
                ]
            );

            return $this->erreur(
                'ERREUR_INTERNE',
                'Une erreur interne est survenue. Veuillez réessayer.',
                500
            );
        }
    }

    /**
     * Accepte un corps JSON ou un formulaire classique.
     *
     * @return array<string, mixed>
     */
    protected function donneesRequete(): array
    {
        $json = $this->request->getJSON(true);

        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();

        return is_array($post) ? $post : [];
    }

    /**
     * Vérifie qu'une valeur est un entier strictement positif.
     */
    protected function entier(mixed $valeur, string $champ): int
    {
        if (is_int($valeur)) {
            $entier = $valeur;
        } elseif (is_string($valeur) && preg_match('/^\d+$/', trim($valeur)) === 1) {
            $entier = (int) trim($valeur);
        } else {
            throw new RegleMetierException(
                'CHAMP_INVALIDE',
                'Le champ « ' . $champ . ' » doit être un entier positif.'
            );
        }

        if ($entier <= 0) {
            throw new RegleMetierException(
                'CHAMP_INVALIDE',
                'Le champ « ' . $champ . ' » doit être un entier positif.'
            );
        }

        return $entier;
    }
}
