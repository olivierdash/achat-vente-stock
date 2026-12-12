<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class ReservationModel extends Model
{
    protected $table            = 'reservation';
    protected $primaryKey       = 'id_reservation';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_produit',
        'quantite',
        'id_demandeur',
        'id_departement',
        'motif',
        'statut',
        'date_sortie',
    ];

    public function lister(): array
    {
        return $this->select(
            'reservation.*, produit.code AS code_produit, produit.nom AS nom_produit, '
            . 'produit.unite, utilisateur.nom AS nom_demandeur, departement.titre AS nom_departement',
        )
            ->join('produit', 'produit.id_produit = reservation.id_produit')
            ->join('utilisateur', 'utilisateur.id_utilisateur = reservation.id_demandeur')
            ->join('departement', 'departement.id_departement = reservation.id_departement')
            ->orderBy('reservation.date_creation', 'DESC')
            ->orderBy('reservation.id_reservation', 'DESC')
            ->findAll();
    }

    public function cloturerActive(int $idReservation, string $statut): bool
    {
        $resultat = $this->builder()
            ->where('id_reservation', $idReservation)
            ->where('statut', 'ACTIVE')
            ->update([
                'statut'      => $statut,
                'date_sortie' => date('Y-m-d H:i:s'),
            ]);

        return $resultat !== false && $this->db->affectedRows() === 1;
    }
}
