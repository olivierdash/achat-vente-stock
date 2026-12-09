<?php

namespace App\Domain\Socle;

use App\Models\Socle\DepartementModel;
use App\Models\Socle\UtilisateurModel;

class HierarchieService
{
    private const NIVEAUX_MAX = 10;

    private DepartementModel $departements;
    private UtilisateurModel $utilisateurs;

    public function __construct(?DepartementModel $departements = null, ?UtilisateurModel $utilisateurs = null)
    {
        $this->departements = $departements ?? new DepartementModel();
        $this->utilisateurs = $utilisateurs ?? new UtilisateurModel();
    }

    public function superieurDe(int $idUtilisateur): ?array
    {
        $utilisateur = $this->utilisateurs->trouverParId($idUtilisateur);
        if ($utilisateur === null) {
            return null;
        }

        $idDepartement = (int) $utilisateur['id_departement'];
        $niveau        = 0;

        while ($idDepartement > 0 && $niveau < self::NIVEAUX_MAX) {
            $departement = $this->departements->find($idDepartement);
            if ($departement === null) {
                break;
            }

            $idManager = (int) ($departement['id_manager'] ?? 0);
            if ($idManager > 0 && $idManager !== $idUtilisateur) {
                $manager = $this->utilisateurs->trouverParId($idManager);
                if ($manager !== null && (int) $manager['actif'] === 1) {
                    return $this->profil($manager);
                }
            }

            $idDepartement = (int) ($departement['id_departement_parent'] ?? 0);
            $niveau++;
        }

        $dg = $this->utilisateurs->premierActifDeRole('DG', $idUtilisateur);

        return $dg === null ? null : $this->profil($dg);
    }

    public function managerDe(int $idDepartement): ?array
    {
        $departement = $this->departements->find($idDepartement);
        $idManager   = (int) ($departement['id_manager'] ?? 0);

        if ($idManager === 0) {
            return null;
        }

        $manager = $this->utilisateurs->trouverParId($idManager);

        return $manager === null ? null : $this->profil($manager);
    }

    private function profil(array $ligne): array
    {
        return [
            'id_utilisateur' => (int) $ligne['id_utilisateur'],
            'nom'            => $ligne['nom'],
            'email'          => $ligne['email'],
            'role'           => $ligne['role'],
            'id_departement' => (int) $ligne['id_departement'],
            'actif'          => (int) $ligne['actif'] === 1,
        ];
    }
}