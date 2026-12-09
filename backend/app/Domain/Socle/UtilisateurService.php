<?php

namespace App\Domain\Socle;

use App\Models\Socle\DepartementModel;
use App\Models\Socle\RoleModel;
use App\Models\Socle\UtilisateurModel;

/**
 * Lecture de l'annuaire des utilisateurs.
 *
 * Sert au front tant que l'authentification n'est pas branchée : il permet
 * de choisir le demandeur de démonstration.
 */
class UtilisateurService
{
    private UtilisateurModel $utilisateurs;

    private RoleModel $roles;

    private DepartementModel $departements;

    public function __construct(
        ?UtilisateurModel $utilisateurs = null,
        ?RoleModel $roles = null,
        ?DepartementModel $departements = null
    ) {
        $this->utilisateurs = $utilisateurs ?? new UtilisateurModel();
        $this->roles        = $roles ?? new RoleModel();
        $this->departements = $departements ?? new DepartementModel();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lister(): array
    {
        $roles = [];

        foreach ($this->roles->findAll() as $role) {
            $roles[(int) $role['id_role']] = (string) $role['libelle'];
        }

        $departements = [];

        foreach ($this->departements->findAll() as $departement) {
            $departements[(int) $departement['id_departement']] = (string) $departement['titre'];
        }

        $utilisateurs = $this->utilisateurs->orderBy('nom', 'ASC')->findAll();

        return array_map(
            static function (array $utilisateur) use ($roles, $departements): array {
                $idRole        = (int) $utilisateur['id_role'];
                $idDepartement = (int) $utilisateur['id_departement'];

                return [
                    'id_utilisateur' => (int) $utilisateur['id_utilisateur'],
                    'nom'            => (string) $utilisateur['nom'],
                    'email'          => (string) $utilisateur['email'],
                    'id_role'        => $idRole,
                    'role'           => $roles[$idRole] ?? '',
                    'id_departement' => $idDepartement,
                    'departement'    => $departements[$idDepartement] ?? '',
                ];
            },
            $utilisateurs
        );
    }
}
