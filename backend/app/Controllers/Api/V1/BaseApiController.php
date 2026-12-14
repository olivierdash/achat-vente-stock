<?php

namespace App\Controllers\Api\V1;

use App\Exceptions\NonAutoriseException;
use App\Exceptions\RegleMetierException;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class BaseApiController extends BaseController
{
    protected function ok($data = null, int $code = 200): ResponseInterface
    {
        return $this->response
            ->setStatusCode($code)
            ->setJSON(['ok' => true, 'data' => $data]);
    }

    protected function erreur(string $code, string $message, int $http = 422): ResponseInterface
    {
        return $this->response
            ->setStatusCode($http)
            ->setJSON([
                'ok'     => false,
                'erreur' => ['code' => $code, 'message' => $message],
            ]);
    }
    protected function executer(callable $action, int $codeSucces = 200): ResponseInterface
    {
        try {
            return $this->ok($action(), $codeSucces);
        } catch (RegleMetierException $e) {
            return $this->erreur($e->codeErreur(), $e->getMessage(), $e->statutHttp());
        } catch (NonAutoriseException $e) {
            return $this->erreur('NON_AUTORISE', $e->getMessage() ?: 'Accès refusé.', 403);
        }
    }
}
