<?php

declare(strict_types=1);

namespace App\Models\Commande;

use CodeIgniter\Model;

class BonCommandeModel extends Model
{
    protected $table            = 'bon_commande';
    protected $primaryKey       = 'id_bc';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'reference',
        'id_demande_achat',
        'id_fournisseur',
        'id_emetteur',
        'date_emission',
        'delai_paiement_jours',
        'statut',
    ];
}