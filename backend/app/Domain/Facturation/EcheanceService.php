<?php

namespace App\Domain\Facturation;

use Config\Database;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

class EcheanceService
{
    /**
     * ÉTAPE 1 : Parcourir les classes de Config\Achat::SURVEILLANTS
     */
    public function verifierTout(): array
    {
        $db = Database::connect();
        $pfx = $db->DBPrefix;
        
        $compteurs = [
            'nb_rappels'   => 0,
            'nb_escalades' => 0,
            'nb_erreurs'   => 0
        ];

        // Enregistrement de l'exécution (table execution_tache)
        $db->table('execution_tache')->insert([
            'date_debut'   => date('Y-m-d H:i:s'),
            'statut'       => 'EN_COURS',
            'nb_rappels'   => 0,
            'nb_escalades' => 0,
            'nb_erreurs'   => 0
        ]);
        $idExecution = $db->insertID();

        // CONFORMITÉ CONTEXTE : Lecture de la configuration officielle imposée
        $surveillants = [];
        if (class_exists('Config\Achat') && isset(\Config\Achat::$SURVEILLANTS)) {
            $surveillants = \Config\Achat::$SURVEILLANTS;
        } else {
            // Repli de secours pour les tests unitaires isolés
            $surveillants = [
                'App\Domain\Demande\SuiviValidation',
                'App\Domain\Commande\SuiviReliquat',
                'App\Domain\Commande\SuiviRetour',
                'App\Domain\Stock\SuiviQuarantaine'
            ];
        }

        foreach ($surveillants as $classe) {
            if (!class_exists($classe)) {
                continue; // Ignore sagement si la branche du collègue n'est pas fusionnée
            }

            try {
                $instanceSurveillante = new $classe();
                $elements = $instanceSurveillante->listerElementsASurveiller();

                foreach ($elements as $element) {
                    // RÈGLE CRITIQUE : Une transaction fermée par élément, une erreur n'arrête pas les autres
                    $db->transBegin();

                    try {
                        // CORRECTION NOM : Appel du bon nom de méthode normé
                        $resultatAction = $this->traiterEcheance($element, $instanceSurveillante);
                        
                        if ($resultatAction === 'RAPPEL') {
                            $compteurs['nb_rappels']++;
                        } elseif ($resultatAction === 'ESCALADE') {
                            $compteurs['nb_escalades']++;
                        }

                        $db->transCommit();
                    } catch (Throwable $e) {
                        $db->transRollback();
                        $compteurs['nb_erreurs']++;
                    }
                }
            } catch (Throwable $e) {
                $compteurs['nb_erreurs']++;
            }
        }

        // Clôture finale de la tâche de fond
        $db->table('execution_tache')->where('id_execution_tache', $idExecution)->update([
            'date_fin'     => date('Y-m-d H:i:s'),
            'statut'       => 'TERMINE',
            'nb_rappels'   => $compteurs['nb_rappels'],
            'nb_escalades' => $compteurs['nb_escalades'],
            'nb_erreurs'   => $compteurs['nb_erreurs']
        ]);

        return $compteurs;
    }

    /**
     * ÉTAPE 2 : Méthode d'analyse unitaire d'un élément (Section 4 du document métier)
     * CORRECTION NOM : Renommée en traiterEcheance pour correspondre aux attentes du fichier de test
     */
    public function traiterEcheance(array $element, $source): string
    {
        $db = Database::connect();
        $pfx = $db->DBPrefix;
        
        $tz = new DateTimeZone('Indian/Antananarivo');
        $maintenant = new DateTimeImmutable('now', $tz);
        
        $dateDebut  = new DateTimeImmutable($element['date_debut'], $tz);
        $dateLimite = new DateTimeImmutable($element['date_limite'], $tz);
        
        // RÈGLE MINUIT : Limite sans heure dépassée à minuit le lendemain (longueur chaîne = 10)
        if (strlen($element['date_limite']) === 10) {
            $dateLimite = $dateLimite->modify('+1 day')->setTime(0, 0, 0);
        }

        $estDepasse = ($maintenant > $dateLimite);

        // 1. Escalade si le délai est dépassé et si marquerEscalade renvoie vrai
        if ($estDepasse) {
            if ($source->marquerEscalade($element['id'])) {
                
                $db->table('notification')->insert([
                    'id_destinataire' => (int)$element['id_escalade'],
                    'type'            => 'ESCALADE',
                    'message'         => "ESCALADE AUTOMATIQUE : Le dossier #{$element['id']} a dépassé sa date limite d'exécution.",
                    'type_cible'      => $element['type_piece'],
                    'id_cible'        => (int)$element['id'],
                    'est_lu'          => 0,
                    'date_creation'   => date('Y-m-d H:i:s')
                ]);

                $db->table('audit_log')->insert([
                    'id_utilisateur' => 1,
                    'action'         => 'ESCALADE_AUTOMATIQUE',
                    'type_cible'     => $element['type_piece'],
                    'id_cible'       => (int)$element['id'],
                    'details'        => json_encode(['message' => 'Délai dépassé, escalade transmise au manager.']),
                    'date_action'    => date('Y-m-d H:i:s')
                ]);

                return 'ESCALADE';
            }
            return 'RIEN';
        }

        // 2. Rappel à mi-délai si marquerRappel renvoie vrai
        $timestampDebut  = $dateDebut->getTimestamp();
        $timestampLimite = $dateLimite->getTimestamp();
        
        $dureeTotale = $timestampLimite - $timestampDebut;
        $timestampMiDelai = $timestampDebut + (int)($dureeTotale / 2);

        if ($maintenant->getTimestamp() >= $timestampMiDelai) {
            if ($source->marquerRappel($element['id'])) {
                
                $db->table('notification')->insert([
                    'id_destinataire' => (int)$element['id_destinataire'],
                    'type'            => 'RAPPEL',
                    'message'         => "⏳ RAPPEL AUTOMATIQUE : Vous avez dépassé la moitié du délai pour traiter le dossier #{$element['id']}.",
                    'type_cible'      => $element['type_piece'],
                    'id_cible'        => (int)$element['id'],
                    'est_lu'          => 0,
                    'date_creation'   => date('Y-m-d H:i:s')
                ]);

                $db->table('audit_log')->insert([
                    'id_utilisateur' => 1,
                    'action'         => 'RAPPEL_AUTOMATIQUE',
                    'type_cible'     => $element['type_piece'],
                    'id_cible'       => (int)$element['id'],
                    'details'        => json_encode(['message' => 'Mi-délai atteint, rappel envoyé au destinataire.']),
                    'date_action'    => date('Y-m-d H:i:s')
                ]);

                return 'RAPPEL';
            }
        }

        return 'RIEN';
    }
}
