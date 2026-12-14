<?php

namespace App\Controllers\Api\V1\Facturation;

use App\Controllers\Api\V1\BaseApiController;
use Config\Database;
use DomainException;

class AuditController extends BaseApiController
{
    /**
     * GET /api/v1/audit?type_cible=&id_cible=
     */
    public function index()
    {
        $idUtilisateur = $this->request->getStage('user_id') ?? 1;
        
        // Sécurité : Vérification stricte du rôle DG imposé par l'architecture
        $db = Database::connect();
        $utilisateur = $db->table('utilisateur u')
            ->select('r.libelle')
            ->join('roles r', 'r.id_role = u.id_role')
            ->where('u.id_utilisateur', $idUtilisateur)
            ->get()
            ->getRowArray();

        if (!$utilisateur || $utilisateur['libelle'] !== 'DG') {
            return $this->respond(['ok' => false, 'erreur' => ['code' => 'FORBIDDEN', 'message' => 'L\'accès aux journaux d\'audit est strictement réservé au Directeur Général (DG).']], 403);
        }

        // Lecture des filtres
        $typeCible = $this->request->getGet('type_cible');
        $idCible   = $this->request->getGet('id_cible');

        $builder = $db->table('audit_log a')
            ->select('a.*, u.nom as utilisateur_nom')
            ->join('utilisateur u', 'u.id_utilisateur = a.id_utilisateur');

        if (!empty($typeCible)) {
            $builder->where('a.type_cible', $typeCible);
        }
        if (!empty($idCible)) {
            $builder->where('a.id_cible', (int)$idCible);
        }

        $logs = $builder->orderBy('a.id_audit_log', 'DESC')->get()->getResultArray();

        return $this->respond(['ok' => true, 'data' => $logs]);
    }
}
