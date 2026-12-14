<?php

declare(strict_types=1);

namespace App\Models\Stock;

use CodeIgniter\Model;

class ReclamationModel extends Model
{
    protected $table            = 'reclamation';
    protected $primaryKey       = 'id_reclamation';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_bc_ligne',
        'type',
        'commentaire',
        'quantite_concernee',
        'statut',
        'id_auteur',
        'resolution',
        'date_resolution',
    ];

    protected $validationRules = [
        'id_bc_ligne'       => 'required|is_natural_no_zero',
        'type'              => 'required|in_list[DETERIORATION,MAUVAISE_QUALITE,AUTRE]',
        'commentaire'       => 'required',
        'quantite_concernee' => 'permit_empty|decimal|greater_than[0]',
        'statut'            => 'required|in_list[OUVERTE,EN_COURS,RESOLUE,REJETEE]',
        'id_auteur'         => 'required|is_natural_no_zero',
    ];

    public function listerAvecCommande(): array
    {
        return $this->select(
            'reclamation.*, bc.id_bc, bc.reference AS reference_bc,'
            . ' bcl.id_bc_ligne, p.nom AS produit_nom, p.unite, u.nom AS auteur_nom',
        )
            ->join('bon_commande_ligne bcl', 'bcl.id_bc_ligne = reclamation.id_bc_ligne')
            ->join('bon_commande bc', 'bc.id_bc = bcl.id_bc')
            ->join('produit p', 'p.id_produit = bcl.id_produit')
            ->join('utilisateur u', 'u.id_utilisateur = reclamation.id_auteur')
            ->orderBy('reclamation.date_creation', 'DESC')
            ->orderBy('reclamation.id_reclamation', 'DESC')
            ->findAll();
    }
}
