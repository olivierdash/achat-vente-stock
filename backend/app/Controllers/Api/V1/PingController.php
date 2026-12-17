<?php

namespace App\Controllers\Api\V1;

use CodeIgniter\HTTP\ResponseInterface;

class PingController extends BaseApiController
{
    /**
     * GET /api/v1/ping
     */
    public function index(): ResponseInterface
    {
        return $this->ok('pong');
    }
}
