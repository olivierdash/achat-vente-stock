<?php

namespace App\Models\Facturation;

use CodeIgniter\Model;

/**
 * Table `paiement` : un paiement fait sur une facture.
 * Le reste à payer se lit dans FactureModel::solde() (vue v_facture_solde).
 */
class PaiementModel extends Model
{
    protected $table            = 'paiement';
    protected $primaryKey       = 'id_paiement';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;

    // date_paiement est absente : la base met la date du jour toute seule
    protected $allowedFields = [
        'id_facture',
        'montant',
        'mode',
        'reference',
        'id_payeur',
    ];

    public const MODES = ['VIREMENT', 'CHEQUE', 'ESPECES', 'MOBILE_MONEY'];

    protected $validationRules = [
        'id_facture' => 'required|is_natural_no_zero',
        'montant'    => 'required|numeric|greater_than[0]',
        'mode'       => 'required|in_list[VIREMENT,CHEQUE,ESPECES,MOBILE_MONEY]',
        'reference'  => 'permit_empty|max_length[50]',
        'id_payeur'  => 'required|is_natural_no_zero',
    ];

    /**
     * Tous les paiements d'une facture, du plus ancien au plus récent,
     * avec le nom de la personne qui a payé. 
     */
    public function deLaFacture(int $idFacture): array
    {
        return $this->select('paiement.*, u.nom AS payeur_nom')
            ->join('utilisateur u', 'u.id_utilisateur = paiement.id_payeur')
            ->where('paiement.id_facture', $idFacture)
            ->orderBy('paiement.date_paiement', 'ASC')
            ->orderBy('paiement.id_paiement', 'ASC')
            ->findAll();
    }
}