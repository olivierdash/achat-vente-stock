<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;
use App\Models\Socle\AuditLogModel;

/**
 * Journal d'audit : toute action importante laisse une trace.
 */
class AuditService
{
    private AuditLogModel $audits;

    public function __construct(?AuditLogModel $audits = null)
    {
        $this->audits = $audits ?? new AuditLogModel();
    }

    /**
     * @param array<string, mixed>|null $details
     */
    public function log(
        ?int $idUtilisateur,
        string $action,
        string $typeCible,
        int $idCible,
        ?array $details = null
    ): void {
        $action    = trim($action);
        $typeCible = trim($typeCible);

        if ($action === '') {
            throw new RegleMetierException('ACTION_AUDIT_VIDE', 'L\'action à auditer est obligatoire.');
        }

        if ($typeCible === '') {
            throw new RegleMetierException('CIBLE_AUDIT_VIDE', 'Le type de cible à auditer est obligatoire.');
        }

        if ($idCible <= 0) {
            throw new RegleMetierException('ID_CIBLE_INVALIDE', 'L\'identifiant de la cible à auditer est invalide.');
        }

        $detailsJson = null;

        if ($details !== null && $details !== []) {
            $detailsJson = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($detailsJson === false) {
                throw new RegleMetierException(
                    'DETAILS_AUDIT_INVALIDES',
                    'Les détails de l\'audit ne peuvent pas être encodés en JSON.'
                );
            }
        }

        $insere = $this->audits->insert([
            'id_utilisateur' => $idUtilisateur,
            'action'         => $action,
            'type_cible'     => $typeCible,
            'id_cible'       => $idCible,
            'details'        => $detailsJson,
        ]);

        if ($insere === false) {
            throw new RegleMetierException(
                'AUDIT_ECHOUE',
                'L\'écriture dans le journal d\'audit a échoué.',
                500
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lister(string $typeCible, int $idCible): array
    {
        return $this->audits
            ->where('type_cible', $typeCible)
            ->where('id_cible', $idCible)
            ->orderBy('date_action', 'ASC')
            ->findAll();
    }
}
