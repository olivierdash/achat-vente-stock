<?php

namespace App\Domain\Socle;

use App\Models\Socle\AuditLogModel;

class AuditService
{
    private AuditLogModel $audits;

    public function __construct(?AuditLogModel $audits = null)
    {
        $this->audits = $audits ?? new AuditLogModel();
    }

    /**
     * Enregistre une action dans le journal.
     */
    public function log(?int $idUtilisateur, string $action, string $typeCible, int $idCible, array $details = []): void
    {
        $this->audits->insert([
            'id_utilisateur' => $idUtilisateur,
            'action'         => $action,
            'type_cible'     => $typeCible,
            'id_cible'       => $idCible,
            'details'        => empty($details) ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * Liste l'historique pour une cible précise.
     */
    public function lister(string $typeCible, int $idCible): array
    {
        return $this->audits->where('type_cible', $typeCible)
            ->where('id_cible', $idCible)
            ->orderBy('date_action', 'DESC')
            ->findAll();
    }
}