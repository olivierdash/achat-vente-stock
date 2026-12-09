<?php

namespace App\Domain\Stock;

use App\Domain\Socle\Decimal;
use App\Exceptions\RegleMetierException;
use App\Models\Stock\MouvementStockModel;
use App\Models\Stock\StockModel;
use CodeIgniter\Database\BaseConnection;
use Config\Achat;
use Config\Database;
use Throwable;

/**
 * Mouvements atomiques des compteurs de stock.
 */
class StockService
{
    private StockModel $stock;

    private MouvementStockModel $mouvements;

    private BaseConnection $db;

    public function __construct(
        ?StockModel $stock = null,
        ?MouvementStockModel $mouvements = null,
        ?BaseConnection $db = null
    ) {
        $this->stock      = $stock ?? new StockModel();
        $this->mouvements = $mouvements ?? new MouvementStockModel();
        $this->db         = $db ?? Database::connect();
    }

    /**
     * Déplace une quantité d'un compteur vers un autre.
     *
     * source = null signifie « vient de l'extérieur ».
     * cible  = null signifie « sort du système ».
     */
    public function deplacer(
        int $idProduit,
        ?string $source,
        ?string $cible,
        string $quantite,
        string $typeDocument,
        int $idDocument,
        int $idUtilisateur
    ): void {
        $source = $this->normaliserCompteur($source);
        $cible  = $this->normaliserCompteur($cible);

        if ($source === null && $cible === null) {
            throw new RegleMetierException(
                'MOUVEMENT_SANS_COMPTEUR',
                'Un mouvement de stock doit avoir au moins un compteur source ou cible.'
            );
        }

        $quantite = Decimal::normaliser($quantite);

        if (! Decimal::estPositif($quantite)) {
            throw new RegleMetierException('QUANTITE_INVALIDE', 'La quantité du mouvement doit être supérieure à 0.');
        }

        if ($idProduit <= 0) {
            throw new RegleMetierException('PRODUIT_INVALIDE', 'Le produit du mouvement est invalide.');
        }

        if ($idDocument <= 0) {
            throw new RegleMetierException('DOCUMENT_INVALIDE', 'Le document à l\'origine du mouvement est invalide.');
        }

        if ($idUtilisateur <= 0) {
            throw new RegleMetierException('UTILISATEUR_INVALIDE', 'L\'utilisateur du mouvement est invalide.');
        }

        $typeDocument = strtoupper(trim($typeDocument));

        if ($typeDocument === '' || strlen($typeDocument) > 30) {
            throw new RegleMetierException(
                'TYPE_DOCUMENT_INVALIDE',
                'Le type de document doit contenir entre 1 et 30 caractères.'
            );
        }

        $this->db->transBegin();

        try {
            if ($source !== null) {
                $this->retirer($idProduit, $source, $quantite);
            }

            if ($cible !== null) {
                $this->assurerLigneStock($idProduit);
                $this->ajouter($idProduit, $cible, $quantite);
            }

            $insere = $this->mouvements->insert([
                'id_produit'      => $idProduit,
                'compteur_source' => $source,
                'compteur_cible'  => $cible,
                'quantite'        => $quantite,
                'type_document'   => $typeDocument,
                'id_document'     => $idDocument,
                'id_utilisateur'  => $idUtilisateur,
            ]);

            if ($insere === false) {
                throw new RegleMetierException(
                    'MOUVEMENT_NON_ENREGISTRE',
                    'Le journal des mouvements de stock n\'a pas pu être écrit.',
                    500
                );
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Lit les cinq compteurs d'un produit et calcule le stock utilisable.
     *
     * @return array<string, string>
     */
    public function lire(int $idProduit): array
    {
        $ligne = $this->stock->find($idProduit);

        $compteurs = [
            'disponible'  => Decimal::normaliser($ligne['disponible'] ?? '0'),
            'reserve'     => Decimal::normaliser($ligne['reserve'] ?? '0'),
            'en_route'    => Decimal::normaliser($ligne['en_route'] ?? '0'),
            'quarantaine' => Decimal::normaliser($ligne['quarantaine'] ?? '0'),
            'a_retourner' => Decimal::normaliser($ligne['a_retourner'] ?? '0'),
        ];

        $sansEnRoute = Decimal::maxZero(Decimal::soustraire($compteurs['disponible'], $compteurs['reserve']));
        $utilisable  = Decimal::maxZero(Decimal::ajouter($sansEnRoute, $compteurs['en_route']));

        return [
            'id_produit'  => $idProduit,
            ...$compteurs,
            'utilisable'  => $utilisable,
        ];
    }

    private function normaliserCompteur(?string $compteur): ?string
    {
        if ($compteur === null || trim($compteur) === '') {
            return null;
        }

        $compteur = strtoupper(trim($compteur));

        if (! array_key_exists($compteur, Achat::COMPTEURS_STOCK)) {
            throw new RegleMetierException(
                'COMPTEUR_INVALIDE',
                'Le compteur "' . $compteur . '" est invalide.'
            );
        }

        return $compteur;
    }

    private function retirer(int $idProduit, string $compteur, string $quantite): void
    {
        $colonne = Achat::COMPTEURS_STOCK[$compteur];

        $this->db->query(
            'UPDATE `stock` SET `' . $colonne . '` = `' . $colonne . '` - ? '
            . 'WHERE `id_produit` = ? AND `' . $colonne . '` >= ?',
            [$quantite, $idProduit, $quantite]
        );

        if ($this->db->affectedRows() !== 1) {
            throw new RegleMetierException(
                'STOCK_INSUFFISANT',
                'Le stock du compteur ' . $compteur . ' est insuffisant pour cette opération.'
            );
        }
    }

    private function ajouter(int $idProduit, string $compteur, string $quantite): void
    {
        $colonne = Achat::COMPTEURS_STOCK[$compteur];

        $this->db->query(
            'UPDATE `stock` SET `' . $colonne . '` = `' . $colonne . '` + ? WHERE `id_produit` = ?',
            [$quantite, $idProduit]
        );
    }

    private function assurerLigneStock(int $idProduit): void
    {
        if ($this->stock->where('id_produit', $idProduit)->countAllResults() > 0) {
            return;
        }

        try {
            $this->stock->insert([
                'id_produit'  => $idProduit,
                'disponible'  => '0.000',
                'reserve'     => '0.000',
                'en_route'    => '0.000',
                'quarantaine' => '0.000',
                'a_retourner' => '0.000',
            ]);
        } catch (Throwable) {
            // Une autre transaction a pu créer la ligne entre-temps.
        }

        if ($this->stock->where('id_produit', $idProduit)->countAllResults() === 0) {
            throw new RegleMetierException(
                'STOCK_INTROUVABLE',
                'Aucune ligne de stock n\'existe pour le produit ' . $idProduit . '.',
                404
            );
        }
    }
}
