<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception levée quand un utilisateur n'a pas le droit d'effectuer une action.
 *
 * Elle est transformée en réponse HTTP 403 par BaseApiController::executer().
 */
class NonAutoriseException extends RuntimeException
{
    private string $codeErreur;

    public function __construct(string $message = 'Action non autorisée.', string $codeErreur = 'NON_AUTORISE')
    {
        parent::__construct($message);

        $this->codeErreur = $codeErreur;
    }

    public function codeErreur(): string
    {
        return $this->codeErreur;
    }
}
