<?php

declare(strict_types=1);

namespace App\Domain\Demande;

use App\Domain\Socle\HierarchieService;
use App\Domain\Socle\ParametreService;
use App\Domain\Socle\Surveillable;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Suivi automatique des étapes de validation actives (rappel / escalade).
 *
 * Délai : 24 h (URGENTE) ou 120 h (NORMALE), paramètres DELAI_VALIDATION_*.
 */
class SuiviValidation implements Surveillable
{
    private BaseConnection $db;
    private HierarchieService $hierarchie;
    private ParametreService $parametres;

    public function __construct(
        ?BaseConnection $db = null,
        ?HierarchieService $hierarchie = null,
        ?ParametreService $parametres = null
    ) {
        $this->db         = $db ?? Database::connect();
        $this->hierarchie = $hierarchie ?? new HierarchieService();
        $this->parametres = $parametres ?? new ParametreService();
    }

    public function elementsASurveiller(): array
    {
        $etapes = $this->db->table('etape_validation ev')
            ->select('ev.id_etape, ev.id_demande_achat, ev.ordre, ev.id_validateur_attendu, ev.id_role_attendu, ev.date_reception_etape, da.reference, da.priorite')
            ->join('demande_achat da', 'da.id_demande_achat = ev.id_demande_achat')
            ->join('statut_demande_achat s', 's.id_statut = da.id_statut')
            ->where('ev.decision', 'EN_ATTENTE')
            ->where('ev.date_reception_etape IS NOT NULL', null, false)
            ->where('s.libelle', 'EN_VALIDATION')
            ->orderBy('da.priorite', 'DESC')
            ->orderBy('ev.date_reception_etape', 'ASC')
            ->get()
            ->getResultArray();

        if ($etapes === []) {
            return [];
        }

        $delaiUrgente = $this->parametres->getInt('DELAI_VALIDATION_URGENTE_H');
        $delaiNormale = $this->parametres->getInt('DELAI_VALIDATION_NORMALE_H');

        $elements = [];
        foreach ($etapes as $etape) {
            $priorite = strtoupper((string) ($etape['priorite'] ?? 'NORMALE'));
            $heures   = $priorite === 'URGENTE' ? $delaiUrgente : $delaiNormale;
            $debut    = (string) $etape['date_reception_etape'];
            $limite   = date('Y-m-d H:i:s', strtotime($debut . ' +' . $heures . ' hours'));

            $destinataires = $this->destinataires($etape);
            $cibleEscalade = $this->cibleEscalade($etape);

            $elements[] = [
                'id'                   => (int) $etape['id_etape'],
                'date_debut'           => $debut,
                'date_limite'          => $limite,
                'destinataires_rappel' => $destinataires,
                'cible_escalade'       => $cibleEscalade,
                'libelle'              => 'Demande ' . (string) $etape['reference'] . ' (étape ' . (int) $etape['ordre'] . ') en attente de validation',
            ];
        }

        return $elements;
    }

    public function marquerRappel(int $id): bool
    {
        $this->db->table('etape_validation')
            ->where('id_etape', $id)
            ->where('rappel_envoye', 0)
            ->where('decision', 'EN_ATTENTE')
            ->update(['rappel_envoye' => 1]);

        return $this->db->affectedRows() > 0;
    }

    public function marquerEscalade(int $id, int $idVers): bool
    {
        $this->db->table('etape_validation')
            ->where('id_etape', $id)
            ->where('id_escalade_vers IS NULL', null, false)
            ->where('decision', 'EN_ATTENTE')
            ->update([
                'id_escalade_vers' => $idVers,
                'date_escalade'    => date('Y-m-d H:i:s'),
            ]);

        return $this->db->affectedRows() > 0;
    }

    /**
     * @param array<string, mixed> $etape
     * @return int[]
     */
    private function destinataires(array $etape): array
    {
        if ($etape['id_validateur_attendu'] !== null) {
            return [(int) $etape['id_validateur_attendu']];
        }

        if ($etape['id_role_attendu'] === null) {
            return [];
        }

        $lignes = $this->db->table('utilisateur u')
            ->select('u.id_utilisateur')
            ->where('u.id_role', (int) $etape['id_role_attendu'])
            ->where('u.actif', 1)
            ->orderBy('u.id_utilisateur')
            ->get()
            ->getResultArray();

        return array_map(static fn (array $l): int => (int) $l['id_utilisateur'], $lignes);
    }

    /**
     * @param array<string, mixed> $etape
     */
    private function cibleEscalade(array $etape): ?int
    {
        if ($etape['id_validateur_attendu'] === null) {
            return null;
        }

        $superieur = $this->hierarchie->superieurDe((int) $etape['id_validateur_attendu']);

        return $superieur === null ? null : (int) $superieur['id_utilisateur'];
    }
}
