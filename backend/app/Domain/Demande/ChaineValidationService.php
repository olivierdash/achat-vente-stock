<?php

declare(strict_types=1);

namespace App\Domain\Demande;

use App\Domain\Socle\Decimal;
use App\Domain\Socle\HierarchieService;
use App\Domain\Socle\ParametreService;
use App\Exceptions\RegleMetierException;
use App\Models\Socle\DepartementModel;
use App\Models\Socle\RoleModel;
use App\Models\Socle\UtilisateurModel;

/**
 * Construction de la chaîne de validation d'une demande d'achat
 * (section 3.2 de docs/Achat_ventes_stock_organise.md).
 *
 * La chaîne est figée au moment du choix du fournisseur : elle est enregistrée
 * une seule fois, pour garder la preuve de qui devait valider.
 */
class ChaineValidationService
{
    private const NIVEAUX_MAX = 10;

    private ParametreService $parametres;
    private DepartementModel $departements;
    private UtilisateurModel $utilisateurs;
    private HierarchieService $hierarchie;
    private RoleModel $roles;

    public function __construct(
        ?ParametreService $parametres = null,
        ?DepartementModel $departements = null,
        ?UtilisateurModel $utilisateurs = null,
        ?HierarchieService $hierarchie = null,
        ?RoleModel $roles = null
    ) {
        $this->parametres   = $parametres ?? new ParametreService();
        $this->departements = $departements ?? new DepartementModel();
        $this->utilisateurs = $utilisateurs ?? new UtilisateurModel();
        $this->hierarchie   = $hierarchie ?? new HierarchieService($this->departements, $this->utilisateurs);
        $this->roles        = $roles ?? new RoleModel();
    }

    /**
     * Construit les étapes de validation dans l'ordre.
     *
     * Chaque étape contient exactement une cible : `id_validateur_attendu`
     * (manager précis) OU `id_role_attendu` (FINANCE, DG). La clé `role` est
     * un libellé de confort pour la notification, non enregistrée en base.
     *
     * @return list<array{ordre: int, id_validateur_attendu: ?int, id_role_attendu: ?int, role: ?string, cible: string}>
     */
    public function construireChaine(int $idDemandeur, string $montant, bool $derogation): array
    {
        if ($idDemandeur <= 0) {
            throw new RegleMetierException('DEMANDEUR_INVALIDE', 'Le demandeur est invalide.');
        }

        $montant = Decimal::normaliser($montant, 2);

        if (! Decimal::estPositif($montant, 2)) {
            throw new RegleMetierException('MONTANT_INVALIDE', 'Le montant de la demande doit être supérieur à 0.');
        }

        $demandeur = $this->utilisateurs->trouverParId($idDemandeur);

        if ($demandeur === null) {
            throw new RegleMetierException(
                'DEMANDEUR_INTROUVABLE',
                'Le demandeur ' . $idDemandeur . ' n\'existe pas.',
                404
            );
        }

        $seuilDirection = Decimal::normaliser($this->parametres->get('SEUIL_DIRECTION'), 2);
        $seuilDg        = Decimal::normaliser($this->parametres->get('SEUIL_DG'), 2);
        $nbNiveaux      = Decimal::comparer($montant, $seuilDirection, 2) > 0 ? 2 : 1;

        // Remontée des managers, sans le repli « DG » de superieurDe() :
        // la DG n'est ajoutée qu'à la fin, par rôle, selon les règles §3.2.
        $managers = [];
        $dejaVus  = [];
        $idDepartement = (int) ($demandeur['id_departement'] ?? 0);
        $compteur      = 0;

        while ($idDepartement > 0 && count($managers) < $nbNiveaux && $compteur < self::NIVEAUX_MAX) {
            $manager = $this->hierarchie->managerDe($idDepartement);

            // Un manager DG n'est pas ajouté comme étape nominative :
            // la DG est ajoutée en fin de chaîne comme étape « rôle DG » si besoin.
            if ($manager !== null
                && ($manager['actif'] ?? false) === true
                && strtoupper((string) ($manager['role'] ?? '')) !== 'DG'
                && (int) $manager['id_utilisateur'] !== $idDemandeur
                && ! in_array((int) $manager['id_utilisateur'], $dejaVus, true)
            ) {
                $managers[] = $manager;
                $dejaVus[]  = (int) $manager['id_utilisateur'];
            }

            $departement   = $this->departements->find($idDepartement);
            $idDepartement = $departement === null
                ? 0
                : (int) ($departement['id_departement_parent'] ?? 0);
            $compteur++;
        }

        $etapes = [];

        foreach ($managers as $manager) {
            $etapes[] = [
                'ordre'                 => count($etapes) + 1,
                'id_validateur_attendu' => (int) $manager['id_utilisateur'],
                'id_role_attendu'       => null,
                'role'                  => null,
                'cible'                 => (string) $manager['nom'],
            ];
        }

        $idRoleFinance = $this->idRole('FINANCE');
        $etapes[] = [
            'ordre'                 => count($etapes) + 1,
            'id_validateur_attendu' => null,
            'id_role_attendu'       => $idRoleFinance,
            'role'                  => 'FINANCE',
            'cible'                 => 'FINANCE',
        ];

        if (Decimal::comparer($montant, $seuilDg, 2) > 0 || $derogation || $managers === []) {
            $etapes[] = [
                'ordre'                 => count($etapes) + 1,
                'id_validateur_attendu' => null,
                'id_role_attendu'       => $this->idRole('DG'),
                'role'                  => 'DG',
                'cible'                 => 'DG',
            ];
        }

        return $etapes;
    }

    private function idRole(string $libelle): int
    {
        $role = $this->roles->where('libelle', $libelle)->first();

        if ($role === null) {
            throw new RegleMetierException(
                'ROLE_INTROUVABLE',
                'Le rôle ' . $libelle . ' n\'existe pas dans la base.',
                500
            );
        }

        return (int) $role['id_role'];
    }
}
