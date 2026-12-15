<?php

declare(strict_types=1);

namespace App\Models\Stock;

use CodeIgniter\Model;

class LotQuarantaineModel extends Model
{
    protected $table            = 'lot_quarantaine';
    protected $primaryKey       = 'id_lot';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_br_ligne',
        'id_produit',
        'quantite',
        'date_limite',
        'rappel_envoye',
        'id_escalade_vers',
        'date_escalade',
        'statut',
        'id_decideur',
        'date_sortie',
        'commentaire',
    ];

    public function listerEnCours(): array
    {
        return $this->builder()
            ->select(
                'lot_quarantaine.*, p.code AS produit_code, p.nom AS produit_nom, p.unite,'
                . ' br.reference AS reference_br, bc.reference AS reference_bc',
            )
            ->join('bon_reception_ligne brl', 'brl.id_br_ligne = lot_quarantaine.id_br_ligne')
            ->join('bon_reception br', 'br.id_br = brl.id_br')
            ->join('bon_commande_ligne bcl', 'bcl.id_bc_ligne = brl.id_bc_ligne')
            ->join('bon_commande bc', 'bc.id_bc = bcl.id_bc')
            ->join('produit p', 'p.id_produit = lot_quarantaine.id_produit')
            ->where('lot_quarantaine.statut', 'EN_COURS')
            ->orderBy('lot_quarantaine.date_limite', 'ASC')
            ->orderBy('lot_quarantaine.id_lot', 'ASC')
            ->get()
            ->getResultArray();
    }
}
