<?php

namespace App\Domain\Demande;

use App\Exceptions\NonAutoriseException;
use App\Exceptions\RegleMetierException;

/**
 * Règles pures de la décision d'une étape de validation.
 *
 * Elles sont isolées du service pour pouvoir être testées sans base de données.
 */
final class ReglesValidation
{
    /**
     * Décisions acceptées par la table etape_validation.
     *
     * @var list<string>
     */
    public const DECISIONS = ['VALIDEE', 'REFUSEE'];

    /**
     * Vérifie que le validateur existe et n'est pas le créateur de la demande.
     *
     * @param array<string, mixed> $demande
     * @param array<string, mixed> $validateur
     */
    public static function verifierValidateur(array $demande, array $validateur): void
    {
        $idValidateur = (int) ($validateur['id_utilisateur'] ?? 0);

        if ($idValidateur <= 0) {
            throw new RegleMetierException(
                'VALIDATEUR_INVALIDE',
                'Le validateur est invalide.',
                404
            );
        }

        $idDemandeur = (int) ($demande['id_demandeur'] ?? 0);

        if ($idValidateur === $idDemandeur) {
            throw new NonAutoriseException(
                'Le demandeur ne peut pas valider sa propre demande.',
                'AUTO_VALIDATION_INTERDITE'
            );
        }
    }

    public static function normaliserDecision(mixed $decision): string
    {
        if (! is_string($decision)) {
            throw new RegleMetierException(
                'DECISION_INVALIDE',
                'La décision doit être VALIDEE ou REFUSEE.'
            );
        }

        $decision = strtoupper(trim($decision));

        if (! in_array($decision, self::DECISIONS, true)) {
            throw new RegleMetierException(
                'DECISION_INVALIDE',
                'La décision doit être VALIDEE ou REFUSEE.'
            );
        }

        return $decision;
    }

    /**
     * Un refus exige un commentaire ; une validation peut en contenir un.
     */
    public static function normaliserCommentaire(string $decision, mixed $commentaire): ?string
    {
        if ($commentaire !== null && ! is_string($commentaire)) {
            throw new RegleMetierException(
                'COMMENTAIRE_INVALIDE',
                'Le commentaire de la décision est invalide.'
            );
        }

        $commentaire = $commentaire === null ? '' : trim($commentaire);

        if ($decision === 'REFUSEE' && $commentaire === '') {
            throw new RegleMetierException(
                'COMMENTAIRE_REFUS_OBLIGATOIRE',
                'Un commentaire est obligatoire pour refuser une demande.'
            );
        }

        return $commentaire === '' ? null : $commentaire;
    }
}
