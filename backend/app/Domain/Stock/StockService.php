<?php

namespace App\Domain\Stock;

use App\Exceptions\RegleMetierException;
use App\Models\Stock\MouvementStockModel;
use App\Models\Stock\StockModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;
use Throwable;

class StockService
{
    private const COMPTEURS = [
        'DISPONIBLE',
        'RESERVE',
        'EN_ROUTE',
        'QUARANTAINE',
        'A_RETOURNER',
    ];

    private StockModel $stock;
    private MouvementStockModel $mouvements;
    private BaseConnection $db;

    public function __construct(
        ?StockModel $stock = null,
        ?MouvementStockModel $mouvements = null,
    ) {
        $this->stock      = $stock ?? new StockModel();
        $this->mouvements = $mouvements ?? new MouvementStockModel();
        $this->db         = Database::connect();
    }

    public function deplacer(
        int $idProduit,
        ?string $source,
        ?string $cible,
        string $quantite,
        string $typeDocument,
        int $idDocument,
        int $idUtilisateur,
    ): void {
        $this->validerMouvement(
            $idProduit,
            $source,
            $cible,
            $quantite,
            $typeDocument,
            $idDocument,
            $idUtilisateur,
        );

        if (! $this->db->transBegin()) {
            throw new RuntimeException('Impossible de démarrer la transaction de stock.');
        }

        try {
            if ($this->stock->find($idProduit) === null) {
                throw new RegleMetierException('PRODUIT_INTROUVABLE', 'Le stock de ce produit est introuvable.', 404);
            }

            if ($source !== null && ! $this->stock->retirer($idProduit, $source, $quantite)) {
                throw new RegleMetierException('STOCK_INSUFFISANT', 'Le stock source ne contient pas la quantité demandée.');
            }

            if ($cible !== null && ! $this->stock->ajouter($idProduit, $cible, $quantite)) {
                if ($cible === 'RESERVE') {
                    throw new RegleMetierException(
                        'RESERVE_SUPERIEUR_DISPONIBLE',
                        'La quantité réservée ne peut pas dépasser le stock disponible.',
                    );
                }

                throw new RegleMetierException('COMPTEUR_STOCK_DEPASSE', 'La quantité dépasse la capacité du compteur.');
            }

            $idMouvement = $this->mouvements->insert([
                'id_produit'      => $idProduit,
                'compteur_source' => $source,
                'compteur_cible'  => $cible,
                'quantite'        => $quantite,
                'type_document'   => $typeDocument,
                'id_document'     => $idDocument,
                'id_utilisateur'  => $idUtilisateur,
            ]);

            if ($idMouvement === false) {
                throw new RuntimeException('Impossible d’enregistrer le mouvement de stock.');
            }

            if (! $this->db->transCommit()) {
                throw new RuntimeException('Impossible de valider la transaction de stock.');
            }
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function lire(int $idProduit): array
    {
        $stock = $this->stock->find($idProduit);

        if ($stock === null) {
            throw new RegleMetierException('PRODUIT_INTROUVABLE', 'Le stock de ce produit est introuvable.', 404);
        }

        $disponible = (string) $stock['disponible'];
        $reserve    = (string) $stock['reserve'];

        if (bccomp($reserve, $disponible, 3) > 0) {
            throw new RegleMetierException(
                'RESERVE_SUPERIEUR_DISPONIBLE',
                'La quantité réservée ne peut pas dépasser le stock disponible.',
            );
        }

        return [
            'disponible'  => $disponible,
            'reserve'     => $reserve,
            'en_route'    => (string) $stock['en_route'],
            'quarantaine' => (string) $stock['quarantaine'],
            'a_retourner' => (string) $stock['a_retourner'],
            'utilisable'  => bcadd(
                bcsub($disponible, $reserve, 3),
                (string) $stock['en_route'],
                3,
            ),
        ];
    }

    private function validerMouvement(
        int $idProduit,
        ?string $source,
        ?string $cible,
        string $quantite,
        string $typeDocument,
        int $idDocument,
        int $idUtilisateur,
    ): void {
        if ($idProduit < 1) {
            throw new RegleMetierException('PRODUIT_INVALIDE', 'Le produit indiqué est invalide.');
        }

        foreach ([$source, $cible] as $compteur) {
            if ($compteur !== null && ! in_array($compteur, self::COMPTEURS, true)) {
                throw new RegleMetierException('COMPTEUR_INVALIDE', 'Le compteur de stock indiqué est invalide.');
            }
        }

        if ($source === null && $cible === null) {
            throw new RegleMetierException('MOUVEMENT_INVALIDE', 'Le mouvement doit avoir une source ou une destination.');
        }

        if ($source !== null && $source === $cible) {
            throw new RegleMetierException('MOUVEMENT_INVALIDE', 'La source et la destination doivent être différentes.');
        }

        if (
            ! preg_match('/^\d{1,9}(?:\.\d{1,3})?$/D', $quantite)
            || bccomp($quantite, '0', 3) <= 0
        ) {
            throw new RegleMetierException('QUANTITE_INVALIDE', 'La quantité doit être positive et comporter au plus trois décimales.');
        }

        if (trim($typeDocument) === '' || mb_strlen($typeDocument) > 30) {
            throw new RegleMetierException('DOCUMENT_INVALIDE', 'Le type de document est invalide.');
        }

        if ($idDocument < 1 || $idUtilisateur < 1) {
            throw new RegleMetierException('MOUVEMENT_INVALIDE', 'Le document ou l’utilisateur indiqué est invalide.');
        }
    }
}
