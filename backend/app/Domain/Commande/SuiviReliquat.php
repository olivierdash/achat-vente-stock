<?php

declare(strict_types=1);

namespace App\Domain\Commande;

use App\Domain\Socle\HierarchieService;
use App\Domain\Socle\Surveillable;
use CodeIgniter\Database\BaseConnection;

/**
 * Suivi automatique des reliquats : rappel à mi-délai au rôle ACHAT,
 * escalade vers le supérieur de l'émetteur du BC si la date promise est dépassée.
 * Début = date du dernier BR de la ligne (sinon émission du BC) ; limite = date_promise.
 */
class SuiviReliquat implements Surveillable
{
    private BaseConnection $db;
    private HierarchieService $hierarchie;

    public function __construct(?BaseConnection $db = null, ?HierarchieService $hierarchie = null)
    {
        $this->db         = $db ?? \Config\Database::connect();
        $this->hierarchie = $hierarchie ?? new HierarchieService();
    }

    public function elementsASurveiller(): array
    {
        $lignes = $this->db->table('bon_commande_ligne l')
            ->select('l.id_bc_ligne, l.date_promise, bc.reference, bc.id_emetteur, bc.date_emission, p.nom AS produit_nom')
            ->select('(SELECT MAX(br.date_reception) FROM bon_reception_ligne brl'
                . ' JOIN bon_reception br ON br.id_br = brl.id_br'
                . ' WHERE brl.id_bc_ligne = l.id_bc_ligne AND br.statut = \'VALIDE\') AS dernier_br', false)
            ->select('GREATEST(l.quantite_commandee - l.quantite_acceptee_cumulee, 0) AS reliquat', false)
            ->join('bon_commande bc', 'bc.id_bc = l.id_bc')
            ->join('produit p', 'p.id_produit = l.id_produit')
            ->where('l.statut_ligne', 'OUVERTE')
            ->whereNotIn('bc.statut', ['CLOTURE', 'ANNULE'])
            ->where('l.quantite_commandee > l.quantite_acceptee_cumulee', null, false)
            ->orderBy('l.date_promise')
            ->get()->getResultArray();

        if ($lignes === []) {
            return [];
        }

        $destinataires = $this->idsDuRole('ACHAT');
        $cibles        = [];
        $elements      = [];

        foreach ($lignes as $l) {
            $emetteur = (int) $l['id_emetteur'];
            if (! array_key_exists($emetteur, $cibles)) {
                $superieur         = $this->hierarchie->superieurDe($emetteur);
                $cibles[$emetteur] = $superieur === null ? null : (int) $superieur['id_utilisateur'];
            }

            $elements[] = [
                'id'                   => (int) $l['id_bc_ligne'],
                'date_debut'           => (string) ($l['dernier_br'] ?: $l['date_emission']),
                'date_limite'          => (string) $l['date_promise'],
                'destinataires_rappel' => $destinataires,
                'cible_escalade'       => $cibles[$emetteur],
                'libelle'              => 'Reliquat de ' . $l['reliquat'] . ' (' . $l['produit_nom'] . ') sur la commande '
                    . $l['reference'] . ' : livraison promise le ' . $l['date_promise'],
            ];
        }

        return $elements;
    }

    public function marquerRappel(int $id): bool
    {
        $this->db->table('bon_commande_ligne')
            ->where('id_bc_ligne', $id)
            ->where('rappel_reliquat_envoye', 0)
            ->where('statut_ligne', 'OUVERTE')
            ->update(['rappel_reliquat_envoye' => 1]);

        return $this->db->affectedRows() > 0;
    }

    public function marquerEscalade(int $id, int $idVers): bool
    {
        $this->db->table('bon_commande_ligne')
            ->where('id_bc_ligne', $id)
            ->where('id_escalade_vers IS NULL', null, false)
            ->where('statut_ligne', 'OUVERTE')
            ->update([
                'id_escalade_vers' => $idVers,
                'date_escalade'    => date('Y-m-d H:i:s'),
            ]);

        return $this->db->affectedRows() > 0;
    }

    /** @return int[] */
    private function idsDuRole(string $role): array
    {
        $lignes = $this->db->table('utilisateur u')
            ->select('u.id_utilisateur')
            ->join('roles r', 'r.id_role = u.id_role')
            ->where('r.libelle', $role)
            ->where('u.actif', 1)
            ->orderBy('u.id_utilisateur')
            ->get()->getResultArray();

        return array_map(static fn (array $l): int => (int) $l['id_utilisateur'], $lignes);
    }
}