<?php

declare(strict_types=1);

namespace App\Domain\Stock;

use App\Domain\Socle\HierarchieService;
use App\Domain\Socle\Surveillable;
use CodeIgniter\Database\BaseConnection;

class SuiviQuarantaine implements Surveillable
{
    private BaseConnection $db;
    private object $hierarchie;

    public function __construct(?BaseConnection $db = null, ?object $hierarchie = null)
    {
        $this->db         = $db ?? \Config\Database::connect();
        $this->hierarchie = $hierarchie ?? new HierarchieService();
    }

    public function elementsASurveiller(): array
    {
        $lots = $this->db->table('lot_quarantaine')
            ->select('id_lot, id_produit, quantite, date_entree, date_limite')
            ->where('statut', 'EN_COURS')
            ->orderBy('date_limite')
            ->get()
            ->getResultArray();

        if ($lots === []) {
            return [];
        }

        $destinataires = $this->idsMagasiniers();
        $cibleEscalade = $destinataires === []
            ? null
            : $this->hierarchie->superieurDe($destinataires[0]);
        $idCible = $cibleEscalade === null ? null : (int) $cibleEscalade['id_utilisateur'];

        return array_map(
            static fn (array $lot): array => [
                'id'                   => (int) $lot['id_lot'],
                'date_debut'           => (string) $lot['date_entree'],
                'date_limite'          => (string) $lot['date_limite'],
                'destinataires_rappel' => $destinataires,
                'cible_escalade'       => $idCible,
                'libelle'              => 'Lot de quarantaine du produit ' . $lot['id_produit']
                    . ' (' . $lot['quantite'] . ') à traiter avant le ' . $lot['date_limite'],
            ],
            $lots,
        );
    }

    public function marquerRappel(int $id): bool
    {
        $this->db->table('lot_quarantaine')
            ->where('id_lot', $id)
            ->where('rappel_envoye', 0)
            ->where('statut', 'EN_COURS')
            ->update(['rappel_envoye' => 1]);

        return $this->db->affectedRows() > 0;
    }

    public function marquerEscalade(int $id, int $idVers): bool
    {
        $this->db->table('lot_quarantaine')
            ->where('id_lot', $id)
            ->where('id_escalade_vers IS NULL', null, false)
            ->where('statut', 'EN_COURS')
            ->update([
                'id_escalade_vers' => $idVers,
                'date_escalade'    => date('Y-m-d H:i:s'),
            ]);

        return $this->db->affectedRows() > 0;
    }

    /** @return int[] */
    private function idsMagasiniers(): array
    {
        $lignes = $this->db->table('utilisateur u')
            ->select('u.id_utilisateur')
            ->join('roles r', 'r.id_role = u.id_role')
            ->where('r.libelle', 'MAGASINIER')
            ->where('u.actif', 1)
            ->orderBy('u.id_utilisateur')
            ->get()
            ->getResultArray();

        return array_map(static fn (array $ligne): int => (int) $ligne['id_utilisateur'], $lignes);
    }
}
