<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Domain\Facturation\EcheanceService;

class VerifierTaches extends BaseCommand
{
    // Groupe sous lequel apparaîtra la commande dans la liste php spark
    protected $group       = 'Achat';
    protected $name        = 'taches:verifier';
    protected $description = 'Ronde automatique horaire pour analyser les relances, rappels et escalades du projet.';

    /**
     * Point d'entrée de la commande CLI
     */
    public function run(array $params)
    {
        CLI::write('=== DÉMARRAGE DE LA RONDE AUTOMATIQUE DES ÉCHÉANCES ===', 'cyan');
        
        // Instanciation de votre service métier corrigé
        $service = new EcheanceService();
        
        // Lancement de l'analyse globale
        $resultats = $service->verifierTout();

        // Affichage du rapport propre directement dans la console Linux
        CLI::write('------------------------------------------------', 'gray');
        CLI::write("✓ Rappels envoyés   : " . $resultats['nb_rappels'], 'green');
        CLI::write("✓ Escalades faites  : " . $resultats['nb_escalades'], 'yellow');
        
        if ($resultats['nb_erreurs'] > 0) {
            CLI::write("❌ Éléments en erreur: " . $resultats['nb_erreurs'], 'red');
        } else {
            CLI::write("✓ Aucune erreur détectée.", 'green');
        }
        
        CLI::write('=== FIN DU TRAITEMENT COMPTABLE ===', 'cyan');
    }
}
