<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class MouvementStockModel extends Model
{
    protected $table            = 'mouvement_stock';
    protected $primaryKey       = 'id_mouvement';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_produit',
        'compteur_source',
        'compteur_cible',
        'quantite',
        'type_document',
        'id_document',
        'id_utilisateur',
    ];

    protected $validationRules = [
        'id_produit'       => 'required|is_natural_no_zero',
        'compteur_source'  => 'permit_empty|in_list[DISPONIBLE,RESERVE,EN_ROUTE,QUARANTAINE,A_RETOURNER]',
        'compteur_cible'   => 'permit_empty|in_list[DISPONIBLE,RESERVE,EN_ROUTE,QUARANTAINE,A_RETOURNER]',
        'quantite'         => 'required|decimal|greater_than[0]',
        'type_document'    => 'required|max_length[30]',
        'id_document'      => 'required|is_natural_no_zero',
        'id_utilisateur'   => 'required|is_natural_no_zero',
    ];

    public function lister(
        ?int $idProduit = null,
        ?string $dateDebut = null,
        ?string $dateFin = null,
    ): array {
        $requete = $this->builder();

        if ($idProduit !== null) {
            $requete->where('id_produit', $idProduit);
        }

        if ($dateDebut !== null) {
            $requete->where('date_mouvement >=', $dateDebut . ' 00:00:00');
        }

        if ($dateFin !== null) {
            $requete->where('date_mouvement <=', $dateFin . ' 23:59:59');
        }

        return $requete
            ->orderBy('date_mouvement', 'DESC')
            ->orderBy('id_mouvement', 'DESC')
            ->get()
            ->getResultArray();
    }
}
