<?php

namespace App\Models\Facturation;

use CodeIgniter\Model;
use DomainException;

/**
 * Table `facture_ligne` : une ligne de facture, liée à une ligne de bon de réception.
 */
class FactureLigneModel extends Model
{
    protected $table            = 'facture_ligne';
    protected $primaryKey       = 'id_facture_ligne';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'id_facture',
        'id_br_ligne',
        'quantite_facturee',
        'prix_unitaire',
    ];

    /**
     * Enregistre toutes les lignes d'une facture d'un coup.
     * Chaque ligne : id_br_ligne, quantite_facturee, prix_unitaire.
     */
    public function insererLignes(int $idFacture, array $lignes): void
    {
        $lots = [];

        foreach ($lignes as $ligne) {
            if (
                !isset($ligne['id_br_ligne'], $ligne['quantite_facturee'], $ligne['prix_unitaire'])
                || !is_numeric($ligne['id_br_ligne'])
                || (int) $ligne['id_br_ligne'] < 1
                || !is_numeric($ligne['quantite_facturee'])
                || !is_numeric($ligne['prix_unitaire'])
            ) {
                throw new DomainException('Chaque ligne de facture doit avoir une réception, une quantité et un prix valides.');
            }

            $lots[] = [
                'id_facture'        => $idFacture,
                'id_br_ligne'       => (int) $ligne['id_br_ligne'],
                'quantite_facturee' => $ligne['quantite_facturee'],
                'prix_unitaire'     => $ligne['prix_unitaire'],
            ];
        }

        if ($lots !== []) {
            $this->insertBatch($lots);
        }
    }

    public function lignesPourFacture(int $idFacture): array
    {
        return $this->select(
            'facture_ligne.*, brl.id_bc_ligne, p.nom AS produit_nom, p.unite',
        )
            ->join('bon_reception_ligne brl', 'brl.id_br_ligne = facture_ligne.id_br_ligne')
            ->join('bon_commande_ligne bcl', 'bcl.id_bc_ligne = brl.id_bc_ligne')
            ->join('produit p', 'p.id_produit = bcl.id_produit')
            ->where('facture_ligne.id_facture', $idFacture)
            ->orderBy('facture_ligne.id_facture_ligne')
            ->findAll();
    }

    /**
     * Les lignes d'une facture avec tout ce qu'il faut pour le rapprochement :
     *  - prix_bc              : le prix prévu dans le bon de commande
     *  - quantite_facturable  : ce qu'on peut facturer pour cette réception (0 si le BR n'est pas validé)
     *  - hors_commande        : 1 si la réception appartient à un autre BC que celui de la facture
     *  - produit_nom, unite   : pour l'affichage
     */
    public function lignesDetaillees(int $idFacture): array
    {
        return $this->select(
            'facture_ligne.*, '
            . 'bcl.id_bc_ligne, bcl.prix_unitaire AS prix_bc, bcl.quantite_commandee, '
            . 'p.id_produit, p.nom AS produit_nom, p.unite, '
            . 'COALESCE(v.quantite_facturable, 0) AS quantite_facturable, '
            . '(bcl.id_bc <> f.id_bc) AS hors_commande',
            false
        )
            ->join('facture f', 'f.id_facture = facture_ligne.id_facture')
            ->join('bon_reception_ligne brl', 'brl.id_br_ligne = facture_ligne.id_br_ligne')
            ->join('bon_commande_ligne bcl', 'bcl.id_bc_ligne = brl.id_bc_ligne')
            ->join('produit p', 'p.id_produit = bcl.id_produit')
            ->join('v_br_ligne_facturable v', 'v.id_br_ligne = facture_ligne.id_br_ligne', 'left')
            ->where('facture_ligne.id_facture', $idFacture)
            ->orderBy('facture_ligne.id_facture_ligne')
            ->findAll();
    }

    /**
     * Quantité de cette réception déjà facturée dans d'AUTRES factures.
     *
     * Seules comptent les factures VALIDEE, PARTIELLEMENT_PAYEE et PAYEE.
     * Une facture BLOQUEE ou ANNULEE ne compte pas : sinon, après le blocage
     * de la facture de 20 t, la facture corrigée de 12 t serait refusée à tort.
     *
     * $exclureFacture : la facture en cours de rapprochement (pour ne pas la compter elle-même).
     * Renvoie du texte (ex. "12.000") pour garder la précision des décimales.
     */
    public function quantiteDejaFacturee(int $idBrLigne, ?int $exclureFacture = null): string
    {
        $requete = $this->db->table('facture_ligne fl')
            ->select('COALESCE(SUM(fl.quantite_facturee), 0) AS total', false)
            ->join('facture f', 'f.id_facture = fl.id_facture')
            ->where('fl.id_br_ligne', $idBrLigne)
            ->whereIn('f.statut', FactureModel::STATUTS_COMPTES);

        if ($exclureFacture !== null) {
            $requete->where('fl.id_facture !=', $exclureFacture);
        }

        return (string) $requete->get()->getRow()->total;
    }
}