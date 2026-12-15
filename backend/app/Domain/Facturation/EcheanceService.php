<?php

namespace App\Domain\Facturation;

use App\Domain\Socle\AuditService;
use App\Domain\Socle\NotificationService;
use App\Domain\Socle\Surveillable;
use App\Models\Facturation\ExecutionTacheModel;
use Config\Achat;
use Config\Database;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

class EcheanceService
{
    /**
     * @return array{nb_rappels:int, nb_escalades:int, nb_erreurs:int}
     */
    public function verifierTout(): array
    {
        $db = Database::connect();
        $executionModel = new ExecutionTacheModel();
        $idExecution = $executionModel->demarrer();
        $compteurs = ['nb_rappels' => 0, 'nb_escalades' => 0, 'nb_erreurs' => 0];

        foreach (Achat::SURVEILLANTS as $classe) {
            if (!class_exists($classe) || !is_subclass_of($classe, Surveillable::class)) {
                continue;
            }

            try {
                $source = new $classe();
                foreach ($source->elementsASurveiller() as $element) {
                    $db->transBegin();

                    try {
                        $actions = $this->traiterEcheance($element, $source);
                        if (!$db->transStatus()) {
                            throw new RuntimeException('Le traitement de l’échéance a échoué.');
                        }
                        $db->transCommit();

                        $compteurs['nb_rappels'] += (int) $actions['rappel'];
                        $compteurs['nb_escalades'] += (int) $actions['escalade'];
                    } catch (Throwable $exception) {
                        $db->transRollback();
                        $compteurs['nb_erreurs']++;
                        error_log('Échéance: ' . $exception->getMessage());
                    }
                }
            } catch (Throwable $exception) {
                $compteurs['nb_erreurs']++;
                error_log('Surveillant ' . $classe . ': ' . $exception->getMessage());
            }
        }

        if (!$executionModel->terminer(
            $idExecution,
            $compteurs['nb_rappels'],
            $compteurs['nb_escalades'],
            $compteurs['nb_erreurs']
        )) {
            throw new RuntimeException('Le résultat de la tâche d’échéance n’a pas pu être enregistré.');
        }

        return $compteurs;
    }

    /**
     * @param array<string, mixed> $element
     * @return array{rappel:bool, escalade:bool}
     */
    public function traiterEcheance(array $element, Surveillable $source): array
    {
        foreach (['id', 'date_debut', 'date_limite', 'destinataires_rappel', 'cible_escalade', 'libelle'] as $champ) {
            if (!array_key_exists($champ, $element)) {
                throw new RuntimeException("Élément surveillé incomplet : champ {$champ} absent.");
            }
        }
        if (!is_array($element['destinataires_rappel'])) {
            throw new RuntimeException('La liste des destinataires du rappel est invalide.');
        }

        $fuseau = new DateTimeZone('Indian/Antananarivo');
        $maintenant = new DateTimeImmutable('now', $fuseau);
        $dateDebut = new DateTimeImmutable((string) $element['date_debut'], $fuseau);
        $dateLimiteBrute = (string) $element['date_limite'];
        $dateLimite = new DateTimeImmutable($dateLimiteBrute, $fuseau);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $dateLimiteBrute) === 1) {
            $dateLimite = $dateLimite->modify('+1 day')->setTime(0, 0, 0);
        }

        $id = (int) $element['id'];
        $libelle = trim((string) $element['libelle']);

        if ($maintenant >= $dateLimite) {
            $cibleEscalade = $element['cible_escalade'];
            if ($cibleEscalade === null || (int) $cibleEscalade < 1) {
                throw new RuntimeException("Aucune cible d’escalade n’est définie pour l’élément {$id}.");
            }

            if (!$source->marquerEscalade($id, (int) $cibleEscalade)) {
                return ['rappel' => false, 'escalade' => false];
            }

            (new NotificationService())->notifier(
                (int) $cibleEscalade,
                'ESCALADE',
                "Délai dépassé : {$libelle}",
                (string) ($element['type_piece'] ?? 'ECHEANCE'),
                $id
            );
            (new AuditService())->log(null, 'ESCALADE_AUTOMATIQUE', (string) ($element['type_piece'] ?? 'ECHEANCE'), $id, [
                'message' => $libelle,
                'id_destinataire' => (int) $cibleEscalade,
            ]);

            return ['rappel' => false, 'escalade' => true];
        }

        $timestampMiDelai = $dateDebut->getTimestamp()
            + (int) (($dateLimite->getTimestamp() - $dateDebut->getTimestamp()) / 2);
        if ($maintenant->getTimestamp() < $timestampMiDelai) {
            return ['rappel' => false, 'escalade' => false];
        }

        $destinataires = array_values(array_unique(array_filter(
            array_map('intval', $element['destinataires_rappel']),
            static fn (int $idDestinataire): bool => $idDestinataire > 0
        )));
        if ($destinataires === []) {
            throw new RuntimeException("Aucun destinataire de rappel n’est défini pour l’élément {$id}.");
        }

        if (!$source->marquerRappel($id)) {
            return ['rappel' => false, 'escalade' => false];
        }

        $notifications = new NotificationService();
        foreach ($destinataires as $idDestinataire) {
            $notifications->notifier(
                $idDestinataire,
                'RAPPEL',
                "Rappel à mi-délai : {$libelle}",
                (string) ($element['type_piece'] ?? 'ECHEANCE'),
                $id
            );
        }
        (new AuditService())->log(null, 'RAPPEL_AUTOMATIQUE', (string) ($element['type_piece'] ?? 'ECHEANCE'), $id, [
            'message' => $libelle,
            'destinataires' => $destinataires,
        ]);

        return ['rappel' => true, 'escalade' => false];
    }
}
