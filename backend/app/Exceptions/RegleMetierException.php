<?php

namespace App\Exceptions;

use RuntimeException;

class RegleMetierException extends RuntimeException
{
    private string $codeErreur;
    private int $statutHttp;

    public function __construct(string $codeErreur, string $message, int $statutHttp = 422)
    {
        parent::__construct($message);
        $this->codeErreur = $codeErreur;
        $this->statutHttp = $statutHttp;
    }

    public function codeErreur(): string
    {
        return $this->codeErreur;
    }

    public function statutHttp(): int
    {
        return $this->statutHttp;
    }
}
