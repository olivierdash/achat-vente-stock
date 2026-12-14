<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Achat extends BaseConfig
{
    /**
     * Classes qui implémentent Surveillable (suivi automatique des délais).
     * Certaines n'existent pas encore : EcheanceService doit ignorer celles qui manquent.
     */
    public const SURVEILLANTS = [
        \App\Domain\Demande\SuiviValidation::class,
        \App\Domain\Commande\SuiviReliquat::class,
        \App\Domain\Commande\SuiviRetour::class,
        \App\Domain\Stock\SuiviQuarantaine::class,
    ];
}