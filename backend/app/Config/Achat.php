<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Constantes communes au module Achat.
 *
 * Les valeurs des ENUM sont recopiées ici pour éviter de les retaper
 * dans les services, comme prévu par docs/ARCHITECTURE.md.
 */
class Achat extends BaseConfig
{
    /**
     * Types de notification autorisés par la table notification.
     *
     * @var list<string>
     */
    public const TYPES_NOTIFICATION = ['RAPPEL', 'ESCALADE', 'A_VALIDER', 'INFO'];

    /**
     * Compteurs de la table stock et noms de colonnes associés.
     *
     * @var array<string, string>
     */
    public const COMPTEURS_STOCK = [
        'DISPONIBLE'   => 'disponible',
        'RESERVE'      => 'reserve',
        'EN_ROUTE'     => 'en_route',
        'QUARANTAINE'  => 'quarantaine',
        'A_RETOURNER'  => 'a_retourner',
    ];

    /**
     * Types de demande acceptés par demande_achat.
     *
     * @var list<string>
     */
    public const PRIORITES = ['NORMALE', 'URGENTE'];
}
