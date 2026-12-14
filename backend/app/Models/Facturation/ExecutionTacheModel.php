<?php

namespace App\Models\Facturation;

use CodeIgniter\Model;

/**
 * Table `execution_tache` : le journal de chaque passage de la commande
 * `php spark taches:verifier` (début, fin, rappels, escalades, erreurs).
 */
class ExecutionTacheModel extends Model
{
    protected $table            = 'execution_tache';
    protected $primaryKey       = 'id_execution';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'date_debut',
        'date_fin',
        'nb_rappels',
        'nb_escalades',
        'nb_erreurs',
    ];

    /**
     * Note le début d'un passage. Renvoie l'identifiant à garder
     * pour appeler terminer() à la fin.
     */
    public function demarrer(): int
    {
        $this->insert(['date_debut' => date('Y-m-d H:i:s')]);

        return (int) $this->getInsertID();
    }

    /**
     * Note la fin d'un passage avec ses compteurs.
     */
    public function terminer(int $idExecution, int $nbRappels, int $nbEscalades, int $nbErreurs): bool
    {
        return $this->update($idExecution, [
            'date_fin'     => date('Y-m-d H:i:s'),
            'nb_rappels'   => $nbRappels,
            'nb_escalades' => $nbEscalades,
            'nb_erreurs'   => $nbErreurs,
        ]);
    }

    /**
     * Les derniers passages, du plus récent au plus ancien.
     */
    public function dernieres(int $limite = 10): array
    {
        return $this->orderBy('id_execution', 'DESC')->findAll($limite);
    }
}