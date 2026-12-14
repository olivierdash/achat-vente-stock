<?php

namespace App\Models\Facturation;
use CodeIgniter\Model;

class FactureModel extends Model
{
    protected $table            = 'facture';
    protected $primaryKey       = 'id_facture';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false; 

    protected $allowedFields = [
        'reference_fournisseur',
        'id_bc',
        'id_fournisseur',
        'date_facture',
        'date_reception',
        'date_echeance',
        'statut',
        'motif_blocage',
        'id_saisi_par',
    ];

    
    public const SAISIE              = 'SAISIE';
    public const BLOQUEE             = 'BLOQUEE';
    public const VALIDEE             = 'VALIDEE';
    public const PARTIELLEMENT_PAYEE = 'PARTIELLEMENT_PAYEE';
    public const PAYEE               = 'PAYEE';
    public const ANNULEE             = 'ANNULEE';

    public const STATUTS_COMPTES = [
        self::VALIDEE,
        self::PARTIELLEMENT_PAYEE,
        self::PAYEE,
    ];


    /**
     * Le même fournisseur a-t-il déjà enregistré ce numéro de facture ?
     */
    public function existeReference(int $idFournisseur, string $referenceFournisseur): bool
    {
        return $this->where('id_fournisseur', $idFournisseur)
            ->where('reference_fournisseur', $referenceFournisseur)
            ->countAllResults() > 0;
    }

    /**
     * Une facture avec le nom du fournisseur, la référence du BC
     * et ses montants (total, payé, reste à payer).
     */
    public function avecSolde(int $idFacture): ?array
    {
        return $this->selectAvecSolde()
            ->where('facture.id_facture', $idFacture)
            ->first();
    }
    

    /**
     * Liste des factures, de la plus récente à la plus ancienne.
     * Filtres possibles : statut, id_fournisseur, id_bc.
     */
    public function liste(array $filtres = [], int $limite = 20, int $decalage = 0): array
    {
        $this->selectAvecSolde();
        
        foreach (['statut', 'id_fournisseur', 'id_bc'] as $champ) {
            if (isset($filtres[$champ]) && $filtres[$champ] !== '') {
                $this->where('facture.' . $champ, $filtres[$champ]);
            }
        }

        return $this->orderBy('facture.id_facture', 'DESC')
            ->findAll($limite, $decalage);
    }

    public function compter(array $filtres = []): int
    {
        $requete = $this->db->table($this->table);

        foreach (['statut', 'id_fournisseur', 'id_bc'] as $champ) {
            if (isset($filtres[$champ]) && $filtres[$champ] !== '') {
                $requete->where($champ, $filtres[$champ]);
            }
        }

        return $requete->countAllResults();
    }

    
    /**
     * Change le statut. Le motif ne sert que pour BLOQUEE :
     * pour tout autre statut, on le remet à vide.
     */
    public function changerStatut(int $idFacture, string $statut, ?string $motif = null): bool
    {
        return $this->update($idFacture, [
            'statut'        => $statut,
            'motif_blocage' => $statut === self::BLOQUEE ? $motif : null,
        ]);
    }

    /**
     * Total, payé et reste à payer (lus dans la vue v_facture_solde).
     * Les montants sont renvoyés en texte pour ne pas perdre de précision.
     */
    public function solde(int $idFacture): ?array
    {
        return $this->db->table('v_facture_solde')
            ->where('id_facture', $idFacture)
            ->get()
            ->getRowArray();
    }

    private function selectAvecSolde(): static
    {
        return $this->select(
            'facture.*, fo.nom AS fournisseur_nom, bc.reference AS bc_reference, '
            . 's.montant_total, s.montant_paye, s.reste_a_payer'
        )
            ->join('fournisseur fo', 'fo.id_fournisseur = facture.id_fournisseur')
            ->join('bon_commande bc', 'bc.id_bc = facture.id_bc')
            ->join('v_facture_solde s', 's.id_facture = facture.id_facture');
    }
}
