<?php

namespace App\Controllers\Api\V1\Facturation;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\AuthService;
use Config\Database;

class AuditController extends BaseApiController
{
    /**
     * GET /api/v1/audit?type_cible=&id_cible=
     */
    public function index()
    {
        $utilisateur = (new AuthService())->utilisateurCourant();
        if ($utilisateur === null || ($utilisateur['role'] ?? null) !== 'DG') {
            return $this->erreur(
                'FORBIDDEN',
                'L’accès aux journaux d’audit est réservé au Directeur Général.',
                403
            );
        }

        $db = Database::connect();
        $typeCible = $this->request->getGet('type_cible');
        $idCible   = $this->request->getGet('id_cible');

        if ($idCible !== null && $idCible !== '' && !ctype_digit((string) $idCible)) {
            return $this->erreur(
                'FILTRE_INVALIDE',
                'L’identifiant de la cible doit être un entier positif.'
            );
        }

        $builder = $db->table('audit_log a')
            ->select('a.id_audit AS id_audit_log, a.*, u.nom AS utilisateur_nom')
            ->join('utilisateur u', 'u.id_utilisateur = a.id_utilisateur', 'left');

        if (!empty($typeCible)) {
            $builder->where('a.type_cible', $typeCible);
        }
        if ($idCible !== null && $idCible !== '') {
            $builder->where('a.id_cible', (int)$idCible);
        }

        $logs = $builder->orderBy('a.id_audit', 'DESC')->get()->getResultArray();

        return $this->ok($logs);
    }
}
