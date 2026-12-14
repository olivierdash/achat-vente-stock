<?php

declare(strict_types=1);

namespace App\Domain\Stock;

use App\Domain\Commande\ReceptionService;
use App\Domain\Commande\RetourService;
use App\Domain\Socle\AuditService;
use App\Exceptions\RegleMetierException;
use App\Models\Stock\LotQuarantaineModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

class QuarantaineService
{
    private const DECISIONS = ['REMIS_EN_STOCK', 'RETOURNE', 'REBUT'];

    private BaseConnection $db;
    private LotQuarantaineModel $lots;
    private ?object $stock;
    private ?object $reception;
    private ?object $retour;
    private ?object $audit;

    public function __construct(
        ?object $stock = null,
        ?object $reception = null,
        ?object $retour = null,
        ?object $audit = null,
        ?BaseConnection $db = null,
        ?LotQuarantaineModel $lots = null,
    ) {
        $this->db         = $db ?? \Config\Database::connect();
        $this->lots       = $lots ?? new LotQuarantaineModel();
        $this->stock      = $stock;
        $this->reception  = $reception;
        $this->retour     = $retour;
        $this->audit      = $audit;
    }

    public function creerLot(
        int $idBrLigne,
        int $idProduit,
        string $quantite,
        ?string $datePeremption,
    ): int {
        $quantite = $this->validerQuantite($quantite);
        $datePeremption = $datePeremption === null
            ? null
            : $this->validerDate($datePeremption)->format('Y-m-d');

        if ($idBrLigne < 1 || $idProduit < 1) {
            throw new RegleMetierException('LOT_INVALIDE', 'La ligne de réception ou le produit est invalide.');
        }

        return $this->transaction(function () use ($idBrLigne, $idProduit, $quantite, $datePeremption): int {
            $ligne = $this->db->table('bon_reception_ligne brl')
                ->select('brl.quantite_quarantaine, bcl.id_produit, p.duree_max_quarantaine_jours')
                ->join('bon_commande_ligne bcl', 'bcl.id_bc_ligne = brl.id_bc_ligne')
                ->join('produit p', 'p.id_produit = bcl.id_produit')
                ->where('brl.id_br_ligne', $idBrLigne)
                ->get()
                ->getRowArray();

            if ($ligne === null) {
                throw new RegleMetierException('LIGNE_RECEPTION_INTROUVABLE', 'Ligne de réception introuvable.', 404);
            }

            if ((int) $ligne['id_produit'] !== $idProduit) {
                throw new RegleMetierException('PRODUIT_INVALIDE', 'Le produit ne correspond pas à la ligne de réception.');
            }

            $dejaLotie = $this->db->table('lot_quarantaine')
                ->select('COALESCE(SUM(quantite), 0) AS quantite_lotie', false)
                ->where('id_br_ligne', $idBrLigne)
                ->get()
                ->getRowArray();
            $restant = bcsub((string) $ligne['quantite_quarantaine'], (string) $dejaLotie['quantite_lotie'], 3);

            if (bccomp($quantite, $restant, 3) > 0) {
                throw new RegleMetierException(
                    'QUANTITE_INVALIDE',
                    'La quantité du lot dépasse la quantité déclarée en quarantaine pour cette réception.',
                );
            }

            $dateLimite = (new DateTimeImmutable('today'))
                ->modify('+' . (int) $ligne['duree_max_quarantaine_jours'] . ' days');
            if ($datePeremption !== null) {
                $peremption = new DateTimeImmutable($datePeremption);
                if ($peremption < $dateLimite) {
                    $dateLimite = $peremption;
                }
            }

            $idLot = $this->lots->insert([
                'id_br_ligne' => $idBrLigne,
                'id_produit'  => $idProduit,
                'quantite'    => $quantite,
                'date_limite' => $dateLimite->format('Y-m-d'),
                'statut'      => 'EN_COURS',
            ], true);

            if ($idLot === false) {
                throw new RuntimeException('Impossible de créer le lot de quarantaine.');
            }

            return (int) $idLot;
        });
    }

    public function sortir(int $idLot, int $idUtilisateur, string $decision, ?string $commentaire): void
    {
        if ($idLot < 1 || $idUtilisateur < 1) {
            throw new RegleMetierException('LOT_INVALIDE', 'Le lot ou l’utilisateur indiqué est invalide.');
        }

        if (! in_array($decision, self::DECISIONS, true)) {
            throw new RegleMetierException('DECISION_INVALIDE', 'La décision doit être REMIS_EN_STOCK, RETOURNE ou REBUT.');
        }

        $commentaire = $commentaire === null ? null : trim($commentaire);
        if ($commentaire === '') {
            $commentaire = null;
        }

        if ($decision === 'REBUT' && $commentaire === null) {
            throw new RegleMetierException('COMMENTAIRE_REQUIS', 'Un commentaire est obligatoire pour mettre le lot au rebut.');
        }

        $this->transaction(function () use ($idLot, $idUtilisateur, $decision, $commentaire): void {
            $lot = $this->db->table('lot_quarantaine lq')
                ->select('lq.*, brl.id_bc_ligne, bcl.prix_unitaire')
                ->join('bon_reception_ligne brl', 'brl.id_br_ligne = lq.id_br_ligne')
                ->join('bon_commande_ligne bcl', 'bcl.id_bc_ligne = brl.id_bc_ligne')
                ->where('lq.id_lot', $idLot)
                ->get()
                ->getRowArray();

            if ($lot === null) {
                throw new RegleMetierException('LOT_INTROUVABLE', 'Lot de quarantaine introuvable.', 404);
            }

            $this->verifierAutorisation($idUtilisateur, $lot);

            if ($lot['statut'] !== 'EN_COURS') {
                throw new RegleMetierException('LOT_DEJA_TRAITE', 'Ce lot de quarantaine a déjà été traité.', 409);
            }

            $resultat = $this->db->table('lot_quarantaine')
                ->where('id_lot', $idLot)
                ->where('statut', 'EN_COURS')
                ->update([
                    'statut'      => $decision,
                    'id_decideur' => $idUtilisateur,
                    'date_sortie' => date('Y-m-d H:i:s'),
                    'commentaire' => $commentaire,
                ]);

            if ($resultat === false) {
                throw new RuntimeException('Impossible de mettre à jour le lot de quarantaine.');
            }
            if ($this->db->affectedRows() !== 1) {
                throw new RegleMetierException('LOT_DEJA_TRAITE', 'Ce lot de quarantaine a déjà été traité.', 409);
            }

            $idProduit  = (int) $lot['id_produit'];
            $idBrLigne  = (int) $lot['id_br_ligne'];
            $quantite   = bcadd((string) $lot['quantite'], '0', 3);
            $typeDoc    = 'QUARANTAINE';

            if ($decision === 'REMIS_EN_STOCK') {
                $partEnRoute = $this->reception()->accepterApresQuarantaine(
                    (int) $lot['id_bc_ligne'],
                    $quantite,
                    $idUtilisateur,
                );

                $this->stock()->deplacer(
                    $idProduit,
                    'QUARANTAINE',
                    'DISPONIBLE',
                    $quantite,
                    $typeDoc,
                    $idLot,
                    $idUtilisateur,
                );

                if (bccomp($partEnRoute, '0', 3) > 0) {
                    // La marchandise est déjà comptée dans le lot; on solde seulement le reliquat « en route ».
                    $this->stock()->deplacer(
                        $idProduit,
                        'EN_ROUTE',
                        null,
                        $partEnRoute,
                        $typeDoc,
                        $idLot,
                        $idUtilisateur,
                    );
                }

                return;
            }

            if ($decision === 'RETOURNE') {
                $this->stock()->deplacer(
                    $idProduit,
                    'QUARANTAINE',
                    'A_RETOURNER',
                    $quantite,
                    $typeDoc,
                    $idLot,
                    $idUtilisateur,
                );
                $this->retour()->creerRetour($idBrLigne, $quantite, 'QUALITE');

                return;
            }

            $this->stock()->deplacer(
                $idProduit,
                'QUARANTAINE',
                null,
                $quantite,
                'REBUT',
                $idLot,
                $idUtilisateur,
            );
            $perte = bcmul($quantite, (string) $lot['prix_unitaire'], 2);
            $this->audit()->log($idUtilisateur, 'QUARANTAINE_REBUT', 'LOT_QUARANTAINE', $idLot, [
                'quantite'      => $quantite,
                'prix_unitaire' => (string) $lot['prix_unitaire'],
                'perte'         => $perte,
                'commentaire'   => $commentaire,
            ]);
        });
    }

    public function lister(): array
    {
        return $this->lots->listerEnCours();
    }

    private function verifierAutorisation(int $idUtilisateur, array $lot): void
    {
        $utilisateur = $this->db->table('utilisateur u')
            ->select('r.libelle AS role')
            ->join('roles r', 'r.id_role = u.id_role')
            ->where('u.id_utilisateur', $idUtilisateur)
            ->where('u.actif', 1)
            ->get()
            ->getRowArray();

        if (
            $utilisateur === null
            || ($utilisateur['role'] !== 'MAGASINIER'
                && (int) ($lot['id_escalade_vers'] ?? 0) !== $idUtilisateur)
        ) {
            throw new RegleMetierException('NON_AUTORISE', 'Seul un magasinier ou la personne désignée par l’escalade peut traiter ce lot.', 403);
        }
    }

    private function validerQuantite(string $quantite): string
    {
        if (
            ! preg_match('/^\d{1,9}(?:\.\d{1,3})?$/D', $quantite)
            || bccomp($quantite, '0', 3) <= 0
        ) {
            throw new RegleMetierException('QUANTITE_INVALIDE', 'La quantité du lot doit être positive avec au plus trois décimales.');
        }

        return bcadd($quantite, '0', 3);
    }

    private function validerDate(string $date): DateTimeImmutable
    {
        $dateValidee = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($dateValidee === false || $dateValidee->format('Y-m-d') !== $date) {
            throw new RegleMetierException('DATE_INVALIDE', 'La date de péremption doit être au format AAAA-MM-JJ.');
        }

        return $dateValidee;
    }

    private function transaction(callable $action): mixed
    {
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Impossible de démarrer la transaction de quarantaine.');
        }

        try {
            $resultat = $action();
            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Une opération de la transaction de quarantaine a échoué.');
            }
            if (! $this->db->transCommit()) {
                throw new RuntimeException('Impossible de valider la transaction de quarantaine.');
            }

            return $resultat;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function stock(): object
    {
        return $this->stock ??= new StockService();
    }

    private function reception(): object
    {
        return $this->reception ??= new ReceptionService();
    }

    private function retour(): object
    {
        return $this->retour ??= new RetourService();
    }

    private function audit(): object
    {
        return $this->audit ??= new AuditService();
    }
}
