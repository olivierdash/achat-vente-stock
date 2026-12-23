<?php

namespace App\Domain\Demande;

use App\Domain\Socle\AuditService;
use App\Domain\Socle\NotificationService;
use App\Exceptions\NonAutoriseException;
use App\Exceptions\RegleMetierException;
use App\Models\Demande\DemandeAchatModel;
use App\Models\Demande\EtapeValidationModel;
use App\Models\Demande\StatutDemandeAchatModel;
use App\Models\Socle\UtilisateurModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Events\Events;
use Config\Database;
use Throwable;

/**
 * Validation (ou rejet) d'une demande d'achat.
 *
 * Règle principale : le créateur de la demande ne peut jamais la valider.
 * Tant que la chaîne de validation complète n'est pas branchée, une demande
 * soumise (EN_COMPARAISON ou EN_VALIDATION) peut être décidée en une étape.
 * Le service accepte déjà une étape existante (etape_validation) afin de
 * rester compatible avec la chaîne de validation à venir.
 */
class ValidationService
{
    /**
     * Statuts depuis lesquels une décision de validation est acceptée.
     *
     * @var list<string>
     */
    private const STATUTS_EN_ATTENTE = ['EN_COMPARAISON', 'EN_VALIDATION'];

    private DemandeAchatModel $demandes;

    private StatutDemandeAchatModel $statuts;

    private UtilisateurModel $utilisateurs;

    private EtapeValidationModel $etapes;

    private AuditService $audit;

    private NotificationService $notifications;

    private BaseConnection $db;

    public function __construct(
        ?DemandeAchatModel $demandes = null,
        ?StatutDemandeAchatModel $statuts = null,
        ?UtilisateurModel $utilisateurs = null,
        ?EtapeValidationModel $etapes = null,
        ?AuditService $audit = null,
        ?NotificationService $notifications = null,
        ?BaseConnection $db = null
    ) {
        $this->demandes      = $demandes ?? new DemandeAchatModel();
        $this->statuts       = $statuts ?? new StatutDemandeAchatModel();
        $this->utilisateurs  = $utilisateurs ?? new UtilisateurModel();
        $this->etapes        = $etapes ?? new EtapeValidationModel();
        $this->audit         = $audit ?? new AuditService();
        $this->notifications = $notifications ?? new NotificationService();
        $this->db            = $db ?? Database::connect();
    }

    /**
     * Valide une demande d'achat.
     */
    public function valider(int $idDemande, int $idValidateur, ?string $commentaire = null): void
    {
        $this->decider($idDemande, $idValidateur, 'VALIDEE', $commentaire);
    }

    /**
     * Rejette une demande d'achat. Un commentaire est obligatoire.
     */
    public function rejeter(int $idDemande, int $idValidateur, ?string $commentaire = null): void
    {
        $this->decider($idDemande, $idValidateur, 'REFUSEE', $commentaire);
    }

    /**
     * Applique une décision VALIDEE ou REFUSEE à une demande en attente.
     * Compatibilité : résout l'étape active de la demande puis délègue à deciderEtape().
     */
    public function decider(int $idDemande, int $idValidateur, string $decision, mixed $commentaire = null): void
    {
        if ($idDemande <= 0) {
            throw new RegleMetierException('DEMANDE_INVALIDE', 'La demande d\'achat est invalide.');
        }

        $demande = $this->demandes->find($idDemande);
        if ($demande === null) {
            throw new RegleMetierException(
                'DEMANDE_INTROUVABLE',
                'La demande d\'achat ' . $idDemande . ' n\'existe pas.',
                404
            );
        }

        $etapeActive = $this->etapeActive($idDemande);
        if ($etapeActive !== null) {
            $this->deciderEtape((int) $etapeActive['id_etape'], $idValidateur, $decision, $commentaire);
            return;
        }

        // Fallback legacy (pas de chaîne enregistrée) : décision directe sur la demande.
        $decision    = ReglesValidation::normaliserDecision($decision);
        $commentaire = ReglesValidation::normaliserCommentaire($decision, $commentaire);
        $validateur  = $this->utilisateurs->find($idValidateur);
        if ($validateur === null) {
            throw new RegleMetierException('VALIDATEUR_INTROUVABLE', 'Le validateur ' . $idValidateur . ' n\'existe pas.', 404);
        }
        ReglesValidation::verifierValidateur($demande, $validateur);
        $statutActuel = $this->statuts->find((int) $demande['id_statut']);
        if ($statutActuel === null) {
            throw new RegleMetierException('STATUT_INTROUVABLE', 'Le statut de la demande n\'existe pas dans la base.', 500);
        }
        $libelleActuel = strtoupper((string) $statutActuel['libelle']);
        if (! in_array($libelleActuel, self::STATUTS_EN_ATTENTE, true)) {
            if (in_array($libelleActuel, ['VALIDEE', 'REJETEE'], true)) {
                throw new RegleMetierException('DEMANDE_DEJA_TRAITEE', 'Cette demande a déjà été traitée.', 409);
            }
            throw new RegleMetierException('DEMANDE_NON_SOUMISE', 'Cette demande n\'est pas encore soumise à validation.');
        }

        $statutCible = $this->statut($decision === 'VALIDEE' ? 'VALIDEE' : 'REJETEE');
        $maintenant  = date('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $this->demandes
                ->where('id_demande_achat', $idDemande)
                ->where('id_statut', (int) $demande['id_statut'])
                ->set(['id_statut' => (int) $statutCible['id_statut']])
                ->update();
            if ($this->db->affectedRows() !== 1) {
                throw new RegleMetierException('DEMANDE_DEJA_TRAITEE', 'Cette demande a déjà été traitée par un autre validateur.', 409);
            }

            $idEtape = $this->etapes->insert([
                'id_demande_achat'      => $idDemande,
                'ordre'                 => 1,
                'id_validateur_attendu' => $idValidateur,
                'id_role_attendu'       => null,
                'id_validateur_reel'    => $idValidateur,
                'decision'              => $decision,
                'date_reception_etape'  => $maintenant,
                'rappel_envoye'         => false,
                'date_decision'         => $maintenant,
                'commentaire'           => $commentaire,
            ]);
            if ($idEtape === false) {
                throw new RegleMetierException('CREATION_ETAPE_ECHOUEE', 'L\'étape de validation n\'a pas pu être enregistrée.', 500);
            }

            $this->audit->log(
                $idValidateur,
                $decision === 'VALIDEE' ? 'VALIDATION_DEMANDE' : 'REJET_DEMANDE',
                'DEMANDE_ACHAT',
                $idDemande,
                ['reference' => (string) $demande['reference'], 'decision' => $decision, 'commentaire' => $commentaire, 'id_etape' => (int) $idEtape]
            );
            $this->notifierDemandeur($demande, $decision);
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
        Events::trigger($decision === 'VALIDEE' ? 'demande.validee' : 'demande.rejetee', $idDemande);
    }

    /**
     * Décide une étape de validation (jalon demande/decision-etape).
     *
     * Règles : demande EN_VALIDATION ; étape EN_ATTENTE (sinon 409) ; étapes
     * précédentes validées ; utilisateur != demandeur ; utilisateur autorisé
     * (validateur attendu, rôle attendu ou cible d'escalade) ; refus => commentaire
     * obligatoire ; mise à jour conditionnelle (le premier qui décide l'emporte).
     */
    public function deciderEtape(int $idEtape, int $idUtilisateur, string $decision, mixed $commentaire = null): void
    {
        if ($idEtape <= 0) {
            throw new RegleMetierException('ETAPE_INVALIDE', 'L\'étape de validation est invalide.');
        }

        $decision    = ReglesValidation::normaliserDecision($decision);
        $commentaire = ReglesValidation::normaliserCommentaire($decision, $commentaire);

        $etape = $this->etapes->find($idEtape);
        if ($etape === null) {
            throw new RegleMetierException('ETAPE_INTROUVABLE', 'L\'étape de validation ' . $idEtape . ' n\'existe pas.', 404);
        }

        $demande = $this->demandes->find((int) $etape['id_demande_achat']);
        if ($demande === null) {
            throw new RegleMetierException('DEMANDE_INTROUVABLE', 'La demande d\'achat liée à cette étape n\'existe pas.', 404);
        }

        $validateur = $this->utilisateurs->find($idUtilisateur);
        if ($validateur === null) {
            throw new RegleMetierException('VALIDATEUR_INTROUVABLE', 'Le validateur ' . $idUtilisateur . ' n\'existe pas.', 404);
        }

        ReglesValidation::verifierValidateur($demande, $validateur);

        $statutActuel = $this->statuts->find((int) $demande['id_statut']);
        if ($statutActuel === null) {
            throw new RegleMetierException('STATUT_INTROUVABLE', 'Le statut de la demande n\'existe pas dans la base.', 500);
        }
        $libelleActuel = strtoupper((string) $statutActuel['libelle']);
        if ($libelleActuel !== 'EN_VALIDATION') {
            if (in_array($libelleActuel, ['VALIDEE', 'REJETEE'], true)) {
                throw new RegleMetierException('DEMANDE_DEJA_TRAITEE', 'Cette demande a déjà été traitée.', 409);
            }
            throw new RegleMetierException('DEMANDE_NON_SOUMISE', 'Cette demande n\'est pas en cours de validation.');
        }

        if (strtoupper((string) $etape['decision']) !== 'EN_ATTENTE') {
            throw new RegleMetierException('ETAPE_DEJA_TRAITEE', 'Cette étape de validation a déjà été traitée.', 409);
        }

        // Étapes précédentes validées ?
        $precedenteNonValidee = $this->etapes
            ->where('id_demande_achat', (int) $etape['id_demande_achat'])
            ->where('ordre <', (int) $etape['ordre'])
            ->where('decision !=', 'VALIDEE')
            ->first();
        if ($precedenteNonValidee !== null) {
            throw new RegleMetierException('ETAPE_NON_ACTIVE', 'Une étape précédente n\'a pas encore été validée.', 409);
        }

        $this->verifierEtape($etape, $validateur);

        $maintenant = date('Y-m-d H:i:s');
        $this->db->transBegin();
        $evenement = null;
        $idDemande = (int) $demande['id_demande_achat'];

        try {
            // Mise à jour conditionnelle de l'étape (le premier qui décide l'emporte).
            $this->etapes
                ->where('id_etape', $idEtape)
                ->where('decision', 'EN_ATTENTE')
                ->set([
                    'id_validateur_reel' => $idUtilisateur,
                    'decision'           => $decision,
                    'date_decision'      => $maintenant,
                    'commentaire'        => $commentaire,
                ])
                ->update();

            if ($this->db->affectedRows() !== 1) {
                throw new RegleMetierException('ETAPE_DEJA_TRAITEE', 'Cette étape de validation a déjà été traitée.', 409);
            }

            if ($decision === 'REFUSEE') {
                $statutCible = $this->statut('REJETEE');
                $this->demandes
                    ->where('id_demande_achat', $idDemande)
                    ->where('id_statut', (int) $demande['id_statut'])
                    ->set(['id_statut' => (int) $statutCible['id_statut']])
                    ->update();
                if ($this->db->affectedRows() !== 1) {
                    throw new RegleMetierException('DEMANDE_DEJA_TRAITEE', 'Cette demande a déjà été traitée par un autre validateur.', 409);
                }
                $this->notifierDemandeur($demande, 'REFUSEE');
                $evenement = 'demande.rejetee';
            } else {
                // Validation : activer la prochaine étape ou clôturer.
                $prochaine = $this->etapes
                    ->where('id_demande_achat', $idDemande)
                    ->where('decision', 'EN_ATTENTE')
                    ->orderBy('ordre', 'ASC')
                    ->first();

                if ($prochaine === null) {
                    $statutCible = $this->statut('VALIDEE');
                    $this->demandes
                        ->where('id_demande_achat', $idDemande)
                        ->where('id_statut', (int) $demande['id_statut'])
                        ->set(['id_statut' => (int) $statutCible['id_statut']])
                        ->update();
                    if ($this->db->affectedRows() !== 1) {
                        throw new RegleMetierException('DEMANDE_DEJA_TRAITEE', 'Cette demande a déjà été traitée par un autre validateur.', 409);
                    }
                    $this->notifierDemandeur($demande, 'VALIDEE');
                    $evenement = 'demande.validee';
                } else {
                    $this->etapes
                        ->where('id_etape', (int) $prochaine['id_etape'])
                        ->where('decision', 'EN_ATTENTE')
                        ->set(['date_reception_etape' => $maintenant])
                        ->update();
                    $this->notifierEtape($prochaine, $demande);
                }
            }

            $this->audit->log(
                $idUtilisateur,
                $decision === 'VALIDEE' ? 'VALIDATION_DEMANDE' : 'REJET_DEMANDE',
                'DEMANDE_ACHAT',
                $idDemande,
                [
                    'reference'   => (string) $demande['reference'],
                    'decision'    => $decision,
                    'commentaire' => $commentaire,
                    'id_etape'    => $idEtape,
                    'ordre'       => (int) $etape['ordre'],
                ]
            );

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($evenement !== null) {
            Events::trigger($evenement, $idDemande);
        }
    }

    /**
     * Demandes en attente que ce validateur peut traiter (hors ses propres demandes).
     *
     * @return list<array<string, mixed>>
     */
    public function listerAValider(int $idValidateur): array
    {
        $validateur = $this->utilisateurs->find($idValidateur);

        if ($validateur === null) {
            throw new RegleMetierException(
                'VALIDATEUR_INTROUVABLE',
                'Le validateur ' . $idValidateur . ' n\'existe pas.',
                404
            );
        }

        $statutsEnAttente = $this->statutsEnAttente();

        if ($statutsEnAttente === []) {
            return [];
        }

        $demandes = $this->demandes
            ->whereIn('id_statut', array_column($statutsEnAttente, 'id_statut'))
            ->where('id_demandeur !=', $idValidateur)
            ->orderBy("FIELD(priorite, 'URGENTE', 'NORMALE')", '', false)
            ->orderBy('date_creation', 'ASC')
            ->orderBy('id_demande_achat', 'ASC')
            ->findAll();

        $libelles = [];
        foreach ($statutsEnAttente as $statut) {
            $libelles[(int) $statut['id_statut']] = (string) $statut['libelle'];
        }

        $resultat = [];

        foreach ($demandes as $demande) {
            $etapeActive = $this->etapeActive((int) $demande['id_demande_achat']);

            // Sans chaîne enregistrée, toute personne autre que le créateur
            // peut décider. Avec une chaîne, seule la cible de l'étape active
            // (ou son escalade) voit la demande dans sa file.
            if ($etapeActive !== null && ! $this->estEligible($etapeActive, $validateur)) {
                continue;
            }

            $demande['id_demande_achat'] = (int) $demande['id_demande_achat'];
            $demande['id_demandeur']     = (int) $demande['id_demandeur'];
            $demande['id_departement']   = (int) $demande['id_departement'];
            $demande['id_statut']        = (int) $demande['id_statut'];
            $demande['derogation']       = (bool) (int) $demande['derogation'];
            $demande['statut']           = $libelles[$demande['id_statut']] ?? null;
            $demande['id_etape']         = $etapeActive === null ? null : (int) $etapeActive['id_etape'];
            $demande['ordre_etape']      = $etapeActive === null ? null : (int) $etapeActive['ordre'];

            $demandeur = $this->utilisateurs->find($demande['id_demandeur']);
            $demande['demandeur'] = $demandeur === null ? null : (string) $demandeur['nom'];

            $resultat[] = $demande;
        }

        return $resultat;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function statutsEnAttente(): array
    {
        return $this->statuts
            ->whereIn('libelle', self::STATUTS_EN_ATTENTE)
            ->findAll();
    }

    /**
     * @return array<string, mixed>
     */
    private function statut(string $libelle): array
    {
        $statut = $this->statuts->where('libelle', $libelle)->first();

        if ($statut === null) {
            throw new RegleMetierException(
                'STATUT_INTROUVABLE',
                'Le statut ' . $libelle . ' n\'existe pas dans la base.',
                500
            );
        }

        return $statut;
    }

    /**
     * Première étape encore EN_ATTENTE, s'il en existe une.
     *
     * @return array<string, mixed>|null
     */
    private function etapeActive(int $idDemande): ?array
    {
        return $this->etapes
            ->where('id_demande_achat', $idDemande)
            ->where('decision', 'EN_ATTENTE')
            ->orderBy('ordre', 'ASC')
            ->first();
    }

    /**
     * Vérifie que l'utilisateur peut décider l'étape active.
     *
     * @param array<string, mixed> $etape
     * @param array<string, mixed> $validateur
     */
    private function verifierEtape(array $etape, array $validateur): void
    {
        if ($this->estEligible($etape, $validateur)) {
            return;
        }

        if ($etape['id_validateur_attendu'] !== null) {
            throw new NonAutoriseException(
                'Vous n\'êtes pas le validateur attendu pour cette étape.',
                'VALIDATEUR_NON_AUTORISE'
            );
        }

        if ($etape['id_role_attendu'] !== null) {
            throw new NonAutoriseException(
                'Votre rôle ne permet pas de valider cette étape.',
                'ROLE_VALIDATION_NON_AUTORISE'
            );
        }

        throw new RegleMetierException(
            'ETAPE_VALIDATION_INVALIDE',
            'L\'étape de validation ne désigne aucun validateur.',
            500
        );
    }

    /**
     * @param array<string, mixed> $etape
     * @param array<string, mixed> $validateur
     */
    private function estEligible(array $etape, array $validateur): bool
    {
        $idValidateur = (int) $validateur['id_utilisateur'];
        $attendu      = $etape['id_validateur_attendu'] === null
            ? null
            : (int) $etape['id_validateur_attendu'];
        $roleAttendu = $etape['id_role_attendu'] === null
            ? null
            : (int) $etape['id_role_attendu'];
        $escalade = ($etape['id_escalade_vers'] ?? null) === null
            ? null
            : (int) $etape['id_escalade_vers'];

        if ($attendu !== null) {
            return $idValidateur === $attendu || $idValidateur === $escalade;
        }

        if ($roleAttendu !== null) {
            return (int) $validateur['id_role'] === $roleAttendu;
        }

        return false;
    }

    /**
     * Notifie le validateur (personne ou rôle) d'une étape activée.
     *
     * @param array<string, mixed> $etape
     * @param array<string, mixed> $demande
     */
    private function notifierEtape(array $etape, array $demande): void
    {
        $message = 'Demande ' . (string) $demande['reference'] . ' à valider (étape ' . (int) $etape['ordre'] . ').';

        if ($etape['id_validateur_attendu'] !== null) {
            $this->notifications->notifier(
                (int) $etape['id_validateur_attendu'],
                'A_VALIDER',
                mb_substr($message, 0, 255),
                'ETAPE_VALIDATION',
                (int) $etape['id_etape']
            );
            return;
        }

        if ($etape['id_role_attendu'] !== null) {
            $role = $this->db->table('roles')->where('id_role', (int) $etape['id_role_attendu'])->get()->getRowArray();
            $libelle = $role['libelle'] ?? null;
            if (is_string($libelle) && $libelle !== '') {
                $this->notifications->notifierRole(
                    $libelle,
                    'A_VALIDER',
                    mb_substr($message, 0, 255),
                    'ETAPE_VALIDATION',
                    (int) $etape['id_etape']
                );
            }
        }
    }

    /**
     * @param array<string, mixed> $demande
     */
    private function notifierDemandeur(array $demande, string $decision): void
    {
        $idDemandeur = (int) $demande['id_demandeur'];
        $reference   = (string) $demande['reference'];

        $message = $decision === 'VALIDEE'
            ? 'Votre demande ' . $reference . ' a été validée.'
            : 'Votre demande ' . $reference . ' a été rejetée.';

        $this->notifications->notifier(
            $idDemandeur,
            'INFO',
            mb_substr($message, 0, 255),
            'DEMANDE_ACHAT',
            (int) $demande['id_demande_achat']
        );
    }
}
