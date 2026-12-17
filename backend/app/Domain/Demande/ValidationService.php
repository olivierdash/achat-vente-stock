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
     */
    public function decider(int $idDemande, int $idValidateur, string $decision, mixed $commentaire = null): void
    {
        if ($idDemande <= 0) {
            throw new RegleMetierException('DEMANDE_INVALIDE', 'La demande d\'achat est invalide.');
        }

        $decision    = ReglesValidation::normaliserDecision($decision);
        $commentaire = ReglesValidation::normaliserCommentaire($decision, $commentaire);

        $demande = $this->demandes->find($idDemande);

        if ($demande === null) {
            throw new RegleMetierException(
                'DEMANDE_INTROUVABLE',
                'La demande d\'achat ' . $idDemande . ' n\'existe pas.',
                404
            );
        }

        $validateur = $this->utilisateurs->find($idValidateur);

        if ($validateur === null) {
            throw new RegleMetierException(
                'VALIDATEUR_INTROUVABLE',
                'Le validateur ' . $idValidateur . ' n\'existe pas.',
                404
            );
        }

        ReglesValidation::verifierValidateur($demande, $validateur);

        $statutActuel = $this->statuts->find((int) $demande['id_statut']);

        if ($statutActuel === null) {
            throw new RegleMetierException(
                'STATUT_INTROUVABLE',
                'Le statut de la demande n\'existe pas dans la base.',
                500
            );
        }

        $libelleActuel = strtoupper((string) $statutActuel['libelle']);

        if (! in_array($libelleActuel, self::STATUTS_EN_ATTENTE, true)) {
            if (in_array($libelleActuel, ['VALIDEE', 'REJETEE'], true)) {
                throw new RegleMetierException(
                    'DEMANDE_DEJA_TRAITEE',
                    'Cette demande a déjà été traitée.',
                    409
                );
            }

            throw new RegleMetierException(
                'DEMANDE_NON_SOUMISE',
                'Cette demande n\'est pas encore soumise à validation.'
            );
        }

        $etapeActive = $this->etapeActive($idDemande);

        if ($etapeActive !== null) {
            $this->verifierEtape($etapeActive, $validateur);
        }

        $statutCible = $this->statut($decision === 'VALIDEE' ? 'VALIDEE' : 'REJETEE');
        $maintenant  = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            // Mise à jour conditionnelle : le premier qui décide l'emporte.
            $this->demandes
                ->where('id_demande_achat', $idDemande)
                ->where('id_statut', (int) $demande['id_statut'])
                ->set(['id_statut' => (int) $statutCible['id_statut']])
                ->update();

            if ($this->db->affectedRows() !== 1) {
                throw new RegleMetierException(
                    'DEMANDE_DEJA_TRAITEE',
                    'Cette demande a déjà été traitée par un autre validateur.',
                    409
                );
            }

            if ($etapeActive !== null) {
                $this->etapes
                    ->where('id_etape', (int) $etapeActive['id_etape'])
                    ->where('decision', 'EN_ATTENTE')
                    ->set([
                        'id_validateur_reel' => $idValidateur,
                        'decision'           => $decision,
                        'date_decision'      => $maintenant,
                        'commentaire'        => $commentaire,
                    ])
                    ->update();

                if ($this->db->affectedRows() !== 1) {
                    throw new RegleMetierException(
                        'ETAPE_DEJA_TRAITEE',
                        'Cette étape de validation a déjà été traitée.',
                        409
                    );
                }

                $idEtape = (int) $etapeActive['id_etape'];
            } else {
                // Aucune chaîne enregistrée : on trace l'étape réellement décidée.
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
                    throw new RegleMetierException(
                        'CREATION_ETAPE_ECHOUEE',
                        'L\'étape de validation n\'a pas pu être enregistrée.',
                        500
                    );
                }

                $idEtape = (int) $idEtape;
            }

            $this->audit->log(
                $idValidateur,
                $decision === 'VALIDEE' ? 'VALIDATION_DEMANDE' : 'REJET_DEMANDE',
                'DEMANDE_ACHAT',
                $idDemande,
                [
                    'reference'   => (string) $demande['reference'],
                    'decision'    => $decision,
                    'commentaire' => $commentaire,
                    'id_etape'    => $idEtape,
                ]
            );

            $this->notifierDemandeur($demande, $decision);

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        // Les autres modules (retours de commande) écoutent ces événements.
        Events::trigger($decision === 'VALIDEE' ? 'demande.validee' : 'demande.rejetee', $idDemande);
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
        $escalade = $etape['id_escalade_vers'] === null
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
