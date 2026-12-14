<?php

declare(strict_types=1);

namespace App\Domain\Commande;

use App\Domain\Socle\HierarchieService;
use App\Domain\Socle\Surveillable;
use CodeIgniter\Database\BaseConnection;

/**
 * Suivi automatique des bons de retour (rappel à mi-délai, escalade si dépassé).
 * Rappel : rôles ACHAT et MAGASINIER. Escalade : supérieur du magasinier.
 */
class SuiviRetour implements Surveillable
{
    private const ACTIFS = ['PROPOSE', 'ACCEPTE'];

    private BaseConnection $db;
    private HierarchieService $hierarchie;

    public function __construct(?BaseConnection $db = null, ?HierarchieService $hierarchie = null)
    {
        $this->db         = $db ?? \Config\Database::connect();
        $this->hierarchie = $hierarchie ?? new HierarchieService();
    }

    public function elementsASurveiller(): array
    {
        $retours = $this->db->table('bon_retour')
            ->select('id_retour, reference, quantite, date_creation, date_limite')
            ->whereIn('statut', self::ACTIFS)
            ->orderBy('date_limite')
            ->get()->getResultArray();

        if ($retours === []) {
            return [];
        }

        $destinataires = array_values(array_unique(array_merge(
            $this->idsDuRole('ACHAT'),
            $this->idsDuRole('MAGASINIER')
        )));
        $cible = $this->cibleEscalade();

        $elements = [];
        foreach ($retours as $r) {
            $elements[] = [
                'id'                   => (int) $r['id_retour'],
                'date_debut'           => (string) $r['date_creation'],
                'date_limite'          => (string) $r['date_limite'],
                'destinataires_rappel' => $destinataires,
                'cible_escalade'       => $cible,
                'libelle'              => 'Bon de retour ' . $r['reference'] . ' (' . $r['quantite'] . ') à enlever avant le ' . $r['date_limite'],
            ];
        }

        return $elements;
    }

    public function marquerRappel(int $id): bool
    {
        $this->db->table('bon_retour')
            ->where('id_retour', $id)
            ->where('rappel_envoye', 0)
            ->whereIn('statut', self::ACTIFS)
            ->update(['rappel_envoye' => 1]);

        return $this->db->affectedRows() > 0;
    }

    public function marquerEscalade(int $id, int $idVers): bool
    {
        $this->db->table('bon_retour')
            ->where('id_retour', $id)
            ->where('id_escalade_vers IS NULL', null, false)
            ->whereIn('statut', self::ACTIFS)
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

    private function cibleEscalade(): ?int
    {
        $magasiniers = $this->idsDuRole('MAGASINIER');
        if ($magasiniers === []) {
            return null;
        }

        $superieur = $this->hierarchie->superieurDe($magasiniers[0]);

        return $superieur === null ? null : (int) $superieur['id_utilisateur'];
    }
}