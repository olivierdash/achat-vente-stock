<?php

declare(strict_types=1);

namespace App\Domain\Commande;

use App\Exceptions\RegleMetierException;
use App\Models\Commande\BonLivraisonLigneModel;
use App\Models\Commande\BonLivraisonModel;
use App\Models\Commande\BonReceptionLigneModel;
use App\Models\Commande\BonReceptionModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

/**
 * Réception.
 *  - BL : ce que le fournisseur ANNONCE (saisirLivraison).
 *  - BR : ce que NOUS avons compté, accepté, mis en quarantaine ou refusé
 *         (saisirBrouillon, validerReception, accepterApresQuarantaine).
 *
 * Dépendances d'autres modules (injectables pour les tests) :
 *  - StockService::deplacer(...)                    [Mino]
 *  - QuarantaineService::creerLot(...)              [Mino]
 *  - RetourService::creerRetour(...)                [Aristide]
 *  - ToleranceService::maxAccepte(...)              [Aristide] : UNE seule règle de tolérance
 *  - BonCommandeService::majStatutBc(...)           [Aristide]
 *  - NumeroService, AuditService, NotificationService [Olivier]
 */
class ReceptionService
{
    private BaseConnection $db;
    private BonLivraisonModel $blModel;
    private BonLivraisonLigneModel $blLigneModel;
    private BonReceptionModel $brModel;
    private BonReceptionLigneModel $brLigneModel;

    private ?object $audit;
    private ?object $notification;
    private ?object $stock;
    private ?object $quarantaine;
    private ?object $retour;
    private ?object $numero;
    private ?object $tolerance;
    private ?object $bonCommande;

    public function __construct(
        ?object $audit = null,
        ?object $notification = null,
        ?BaseConnection $db = null,
        ?BonLivraisonModel $blModel = null,
        ?BonLivraisonLigneModel $blLigneModel = null,
        ?object $stock = null,
        ?object $quarantaine = null,
        ?object $retour = null,
        ?object $numero = null,
        ?object $tolerance = null,
        ?object $bonCommande = null,
        ?BonReceptionModel $brModel = null,
        ?BonReceptionLigneModel $brLigneModel = null
    ) {
        $this->audit         = $audit;
        $this->notification  = $notification;
        $this->db            = $db ?? \Config\Database::connect();
        $this->blModel       = $blModel ?? new BonLivraisonModel();
        $this->blLigneModel  = $blLigneModel ?? new BonLivraisonLigneModel();
        $this->stock         = $stock;
        $this->quarantaine   = $quarantaine;
        $this->retour        = $retour;
        $this->numero        = $numero;
        $this->tolerance     = $tolerance;
        $this->bonCommande   = $bonCommande;
        $this->brModel       = $brModel ?? new BonReceptionModel();
        $this->brLigneModel  = $brLigneModel ?? new BonReceptionLigneModel();
    }

    // ==================================================================
    // BL : bon de livraison (parole du fournisseur)
    // ==================================================================

    /**
     * @param array<int, array{id_bc_ligne:int|string, quantite_annoncee:string|int|float}> $lignes
     */
    public function saisirLivraison(
        int $idBc,
        string $refFournisseur,
        string $dateLivraison,
        array $lignes,
        int $idUtilisateur
    ): int {
        $refFournisseur = trim($refFournisseur);
        if ($refFournisseur === '' || mb_strlen($refFournisseur) > 50) {
            throw new RegleMetierException('REFERENCE_BL_INVALIDE', 'La référence du bon de livraison est obligatoire (50 caractères maximum).');
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $dateLivraison);
        if ($date === false || $date->format('Y-m-d') !== $dateLivraison) {
            throw new RegleMetierException('DATE_INVALIDE', 'La date de livraison doit être au format AAAA-MM-JJ.');
        }

        if ($lignes === []) {
            throw new RegleMetierException('LIGNES_REQUISES', 'Le bon de livraison doit contenir au moins une ligne.');
        }

        return $this->transaction(function () use ($idBc, $refFournisseur, $dateLivraison, $lignes, $idUtilisateur): int {
            $bc = $this->db->table('bon_commande')->where('id_bc', $idBc)->get()->getRowArray();
            if ($bc === null) {
                throw new RegleMetierException('BC_INTROUVABLE', 'Bon de commande introuvable.', 404);
            }
            if (in_array($bc['statut'], ['CLOTURE', 'ANNULE'], true)) {
                throw new RegleMetierException('BC_NON_RECEPTIONNABLE', 'Ce bon de commande est clôturé ou annulé.');
            }

            $doublon = $this->blModel
                ->where('id_bc', $idBc)
                ->where('reference_fournisseur', $refFournisseur)
                ->first();
            if ($doublon !== null) {
                throw new RegleMetierException('BL_DEJA_SAISI', 'Ce bon de livraison a déjà été saisi pour cette commande.');
            }

            $vues     = [];
            $normales = [];

            foreach ($lignes as $l) {
                $idLigne  = (int) ($l['id_bc_ligne'] ?? 0);
                $quantite = (string) ($l['quantite_annoncee'] ?? '');

                if (! preg_match('/^\d+(\.\d{1,3})?$/', $quantite)) {
                    throw new RegleMetierException('QUANTITE_INVALIDE', 'La quantité annoncée doit être un nombre positif ou nul (3 décimales maximum).');
                }
                if (in_array($idLigne, $vues, true)) {
                    throw new RegleMetierException('LIGNE_EN_DOUBLE', 'Une ligne de commande apparaît deux fois dans le bon de livraison.');
                }

                $ligneBc = $this->db->table('bon_commande_ligne')
                    ->where('id_bc_ligne', $idLigne)
                    ->where('id_bc', $idBc)
                    ->get()->getRowArray();
                if ($ligneBc === null) {
                    throw new RegleMetierException('LIGNE_HORS_COMMANDE', 'Une ligne du bon de livraison n\'appartient pas à cette commande.');
                }
                if ($ligneBc['statut_ligne'] !== 'OUVERTE') {
                    throw new RegleMetierException('LIGNE_NON_OUVERTE', 'Une ligne de la commande est déjà clôturée ou annulée.');
                }

                $vues[]     = $idLigne;
                $normales[] = ['id_bc_ligne' => $idLigne, 'quantite_annoncee' => bcadd($quantite, '0', 3)];
            }

            $idBl = (int) $this->blModel->insert([
                'id_bc'                 => $idBc,
                'reference_fournisseur' => $refFournisseur,
                'date_livraison'        => $dateLivraison,
                'id_saisi_par'          => $idUtilisateur,
            ], true);

            foreach ($normales as $n) {
                $this->blLigneModel->insert([
                    'id_bl'             => $idBl,
                    'id_bc_ligne'       => $n['id_bc_ligne'],
                    'quantite_annoncee' => $n['quantite_annoncee'],
                ]);
            }

            $this->audit()->log($idUtilisateur, 'BL_SAISI', 'BON_LIVRAISON', $idBl, [
                'id_bc'                 => $idBc,
                'reference_fournisseur' => $refFournisseur,
                'nb_lignes'             => count($normales),
            ]);

            $this->notification()->notifierRole(
                'MAGASINIER',
                'INFO',
                'Livraison annoncée (BL ' . $refFournisseur . ') pour la commande ' . $bc['reference'] . '.',
                'BON_LIVRAISON',
                $idBl,
                $idUtilisateur
            );

            return $idBl;
        });
    }

    /** @return array<int, array<string, mixed>> */
    public function listerLivraisons(?int $idBc = null): array
    {
        $b = $this->db->table('bon_livraison bl')
            ->select('bl.*, bc.reference AS reference_bc, f.nom AS fournisseur_nom')
            ->select('(SELECT br.id_br FROM bon_reception br WHERE br.id_bl = bl.id_bl) AS id_br', false)
            ->join('bon_commande bc', 'bc.id_bc = bl.id_bc')
            ->join('fournisseur f', 'f.id_fournisseur = bc.id_fournisseur')
            ->orderBy('bl.id_bl', 'DESC');

        if ($idBc !== null && $idBc > 0) {
            $b->where('bl.id_bc', $idBc);
        }

        return $b->get()->getResultArray();
    }

    /** @return array<string, mixed> */
    public function obtenirLivraison(int $idBl): array
    {
        $bl = $this->db->table('bon_livraison bl')
            ->select('bl.*, bc.reference AS reference_bc')
            ->join('bon_commande bc', 'bc.id_bc = bl.id_bc')
            ->where('bl.id_bl', $idBl)
            ->get()->getRowArray();

        if ($bl === null) {
            throw new RegleMetierException('BL_INTROUVABLE', 'Bon de livraison introuvable.', 404);
        }

        $bl['lignes'] = $this->db->table('bon_livraison_ligne x')
            ->select('x.*, p.nom AS produit_nom, p.unite')
            ->join('bon_commande_ligne l', 'l.id_bc_ligne = x.id_bc_ligne')
            ->join('produit p', 'p.id_produit = l.id_produit')
            ->where('x.id_bl', $idBl)
            ->get()->getResultArray();

        return $bl;
    }

    // ==================================================================
    // BR : bon de réception (notre constat)
    // ==================================================================

    /**
     * Enregistre un BR en brouillon : un BR par BL. Chaque ligne répartit la
     * quantité reçue en acceptée, quarantaine, refusée qualité, refusée surplus.
     * La somme doit être égale à la quantité reçue.
     *
     * @param array<int, array<string, mixed>> $lignes
     */
    public function saisirBrouillon(int $idBl, array $lignes, int $idMagasinier): int
    {
        if ($lignes === []) {
            throw new RegleMetierException('LIGNES_REQUISES', 'Le bon de réception doit contenir au moins une ligne.');
        }

        return $this->transaction(function () use ($idBl, $lignes, $idMagasinier): int {
            $bl = $this->db->table('bon_livraison')->where('id_bl', $idBl)->get()->getRowArray();
            if ($bl === null) {
                throw new RegleMetierException('BL_INTROUVABLE', 'Bon de livraison introuvable.', 404);
            }

            $bc = $this->db->table('bon_commande')->where('id_bc', (int) $bl['id_bc'])->get()->getRowArray();
            if ($bc === null || in_array($bc['statut'], ['CLOTURE', 'ANNULE'], true)) {
                throw new RegleMetierException('BC_NON_RECEPTIONNABLE', 'Ce bon de commande est clôturé ou annulé.');
            }

            if ($this->brModel->where('id_bl', $idBl)->first() !== null) {
                throw new RegleMetierException('BR_DEJA_SAISI', 'Un bon de réception existe déjà pour ce bon de livraison.');
            }

            $vues      = [];
            $normalees = [];

            foreach ($lignes as $l) {
                $idLigne = (int) ($l['id_bc_ligne'] ?? 0);
                if (in_array($idLigne, $vues, true)) {
                    throw new RegleMetierException('LIGNE_EN_DOUBLE', 'Une ligne de commande apparaît deux fois dans le bon de réception.');
                }

                $ligneBc = $this->db->table('bon_commande_ligne')
                    ->where('id_bc_ligne', $idLigne)
                    ->where('id_bc', (int) $bl['id_bc'])
                    ->get()->getRowArray();
                if ($ligneBc === null) {
                    throw new RegleMetierException('LIGNE_HORS_COMMANDE', 'Une ligne du bon de réception n\'appartient pas à la commande du bon de livraison.');
                }
                if ($ligneBc['statut_ligne'] !== 'OUVERTE') {
                    throw new RegleMetierException('LIGNE_NON_OUVERTE', 'Une ligne de la commande est déjà clôturée ou annulée.');
                }

                $recue      = $this->quantite($l['quantite_recue'] ?? '0');
                $acceptee   = $this->quantite($l['quantite_acceptee'] ?? '0');
                $quarantaine = $this->quantite($l['quantite_quarantaine'] ?? '0');
                $qualite    = $this->quantite($l['quantite_refusee_qualite'] ?? '0');
                $surplus    = $this->quantite($l['quantite_refusee_surplus'] ?? '0');

                $somme = bcadd(bcadd($acceptee, $quarantaine, 3), bcadd($qualite, $surplus, 3), 3);
                if (bccomp($somme, $recue, 3) !== 0) {
                    throw new RegleMetierException(
                        'REPARTITION_INCOHERENTE',
                        'La somme (acceptée + quarantaine + refusée qualité + refusée surplus = ' . $somme
                        . ') doit être égale à la quantité reçue (' . $recue . ').'
                    );
                }

                $peremption = $l['date_peremption'] ?? null;
                if ($peremption === '' || $peremption === null) {
                    $peremption = null;
                } else {
                    $d = DateTimeImmutable::createFromFormat('Y-m-d', (string) $peremption);
                    if ($d === false || $d->format('Y-m-d') !== $peremption) {
                        throw new RegleMetierException('DATE_INVALIDE', 'La date de péremption doit être au format AAAA-MM-JJ.');
                    }
                }

                $commentaire = isset($l['commentaire']) && trim((string) $l['commentaire']) !== ''
                    ? trim((string) $l['commentaire'])
                    : null;

                $vues[]      = $idLigne;
                $normalees[] = [
                    'id_bc_ligne'              => $idLigne,
                    'quantite_recue'           => $recue,
                    'quantite_acceptee'        => $acceptee,
                    'quantite_quarantaine'     => $quarantaine,
                    'quantite_refusee_qualite' => $qualite,
                    'quantite_refusee_surplus' => $surplus,
                    'date_peremption'          => $peremption,
                    'commentaire'              => $commentaire,
                ];
            }

            $reference = (string) $this->numero()->suivant('BR');

            $idBr = (int) $this->brModel->insert([
                'reference'     => $reference,
                'id_bl'         => $idBl,
                'id_magasinier' => $idMagasinier,
                'statut'        => 'BROUILLON',
            ], true);

            foreach ($normalees as $n) {
                $this->brLigneModel->insert(['id_br' => $idBr] + $n);
            }

            $this->audit()->log($idMagasinier, 'BR_BROUILLON', 'BON_RECEPTION', $idBr, [
                'reference' => $reference,
                'id_bl'     => $idBl,
                'nb_lignes' => count($normalees),
            ]);

            return $idBr;
        });
    }

    /**
     * Valide le BR (section 7.5 du document métier), dans UNE SEULE transaction :
     * contrôle de tolérance, mouvements de stock, quarantaine, bons de retour,
     * clôture des lignes sans reliquat, statut du BC.
     */
        public function validerReception(int $idBr, int $idUtilisateur): void
    {
        $this->transaction(function () use ($idBr, $idUtilisateur): void {
            $br = $this->db->table('bon_reception br')
                ->select('br.*, bl.id_bc, bc.reference AS reference_bc')
                ->join('bon_livraison bl', 'bl.id_bl = br.id_bl')
                ->join('bon_commande bc', 'bc.id_bc = bl.id_bc')
                ->where('br.id_br', $idBr)
                ->get()->getRowArray();

            if ($br === null) {
                throw new RegleMetierException('BR_INTROUVABLE', 'Bon de réception introuvable.', 404);
            }
            if ($br['statut'] !== 'BROUILLON') {
                throw new RegleMetierException('BR_DEJA_VALIDE', 'Ce bon de réception est déjà validé.', 409);
            }

            $lignes = $this->db->query(
                'SELECT brl.id_br_ligne, brl.id_bc_ligne, brl.quantite_recue, brl.quantite_acceptee,
                        brl.quantite_quarantaine, brl.quantite_refusee_qualite, brl.quantite_refusee_surplus,
                        brl.date_peremption,
                        l.id_produit, l.quantite_commandee, l.quantite_acceptee_cumulee
                   FROM bon_reception_ligne brl
                   JOIN bon_commande_ligne l ON l.id_bc_ligne = brl.id_bc_ligne
                  WHERE brl.id_br = ?
                  ORDER BY brl.id_br_ligne
                    FOR UPDATE',
                [$idBr]
            )->getResultArray();

            if ($lignes === []) {
                throw new RegleMetierException('LIGNES_REQUISES', 'Le bon de réception ne contient aucune ligne.');
            }

            // ----- 1re passe : TOUS les contrôles, sans aucune écriture -----
            $plans = [];
            foreach ($lignes as $l) {
                $commande = (string) $l['quantite_commandee'];
                $cumul    = (string) $l['quantite_acceptee_cumulee'];
                $accepte  = (string) $l['quantite_acceptee'];

                $max     = $this->tolerance()->maxAccepte((int) $l['id_produit'], $commande);
                $nouveau = bcadd($cumul, $accepte, 3);

                if (bccomp($nouveau, $max, 3) > 0) {
                    throw new RegleMetierException(
                        'TOLERANCE_DEPASSEE',
                        'Quantité acceptée trop élevée : cumul ' . $nouveau . ' pour un maximum de ' . $max
                        . '. L\'excédent doit être mis en « refusé surplus ».'
                    );
                }

                $avant = $this->max0(bcsub($commande, $cumul, 3));
                $apres = $this->max0(bcsub($commande, $nouveau, 3));
                $route = bcsub($avant, $apres, 3);

                $plans[] = [
                    'ligne'        => $l,
                    'nouveau'      => $nouveau,
                    'apres'        => $apres,
                    'part_route'   => $route,
                    'part_surplus' => bcsub($accepte, $route, 3),
                ];
            }

            // ----- Le premier qui valide l'emporte (mise à jour conditionnelle) -----
            // La date de réception sert de départ au délai de retour du fournisseur.
            $this->db->table('bon_reception')
                ->where('id_br', $idBr)
                ->where('statut', 'BROUILLON')
                ->update(['statut' => 'VALIDE', 'date_reception' => date('Y-m-d H:i:s')]);
            if ($this->db->affectedRows() < 1) {
                throw new RegleMetierException('BR_DEJA_VALIDE', 'Ce bon de réception est déjà validé.', 409);
            }

            // ----- 2e passe : mouvements, quarantaine, retours, clôtures -----
            $nbRetours = 0;
            foreach ($plans as $p) {
                $l         = $p['ligne'];
                $idProduit = (int) $l['id_produit'];
                $idBrLigne = (int) $l['id_br_ligne'];

                if ($this->positive($p['part_route'])) {
                    $this->stock()->deplacer($idProduit, 'EN_ROUTE', 'DISPONIBLE', $p['part_route'], 'BR', $idBr, $idUtilisateur);
                }
                if ($this->positive($p['part_surplus'])) {
                    $this->stock()->deplacer($idProduit, null, 'DISPONIBLE', $p['part_surplus'], 'BR', $idBr, $idUtilisateur);
                }

                $quarantaine = (string) $l['quantite_quarantaine'];
                if ($this->positive($quarantaine)) {
                    $this->stock()->deplacer($idProduit, null, 'QUARANTAINE', $quarantaine, 'BR', $idBr, $idUtilisateur);
                    $this->quarantaine()->creerLot($idBrLigne, $idProduit, $quarantaine, $l['date_peremption'] ?: null);
                }

                $qualite = (string) $l['quantite_refusee_qualite'];
                $surplus = (string) $l['quantite_refusee_surplus'];
                $refuse  = bcadd($qualite, $surplus, 3);
                if ($this->positive($refuse)) {
                    $this->stock()->deplacer($idProduit, null, 'A_RETOURNER', $refuse, 'BR', $idBr, $idUtilisateur);
                }
                if ($this->positive($qualite)) {
                    $this->retour()->creerRetour($idBrLigne, $qualite, 'QUALITE');
                    $nbRetours++;
                }
                if ($this->positive($surplus)) {
                    $this->retour()->creerRetour($idBrLigne, $surplus, 'SURPLUS');
                    $nbRetours++;
                }

                $maj = ['quantite_acceptee_cumulee' => $p['nouveau']];
                if (bccomp($p['apres'], '0', 3) === 0) {
                    $maj['statut_ligne'] = 'CLOTUREE';
                }
                $this->db->table('bon_commande_ligne')
                    ->where('id_bc_ligne', (int) $l['id_bc_ligne'])
                    ->update($maj);
            }

            $this->bonCommande()->majStatutBc((int) $br['id_bc']);

            $this->audit()->log($idUtilisateur, 'BR_VALIDE', 'BON_RECEPTION', $idBr, [
                'reference'  => $br['reference'],
                'id_bc'      => (int) $br['id_bc'],
                'nb_lignes'  => count($plans),
                'nb_retours' => $nbRetours,
            ]);

            $this->notification()->notifierRole(
                'ACHAT',
                'INFO',
                'Réception ' . $br['reference'] . ' validée pour la commande ' . $br['reference_bc'] . '.',
                'BON_RECEPTION',
                $idBr
            );
        });
    }

    /**
     * Appelée par Mino à la sortie de quarantaine (REMIS_EN_STOCK).
     * Contrôle la tolérance, met à jour le cumul accepté et le statut de la ligne,
     * et RENVOIE la part « en route » à retirer du compteur (celle qui comble le reliquat).
     */
    public function accepterApresQuarantaine(int $idBcLigne, string $quantite, int $idUtilisateur): string
    {
        $quantite = $this->quantite($quantite);
        if (! $this->positive($quantite)) {
            throw new RegleMetierException('QUANTITE_INVALIDE', 'La quantité doit être strictement positive.');
        }

        return $this->transaction(function () use ($idBcLigne, $quantite, $idUtilisateur): string {
            $ligne = $this->db->query(
                'SELECT id_bc_ligne, id_bc, id_produit, quantite_commandee, quantite_acceptee_cumulee, statut_ligne
                   FROM bon_commande_ligne WHERE id_bc_ligne = ? FOR UPDATE',
                [$idBcLigne]
            )->getRowArray();

            if ($ligne === null) {
                throw new RegleMetierException('LIGNE_INTROUVABLE', 'Ligne de commande introuvable.', 404);
            }
            if ($ligne['statut_ligne'] === 'ANNULEE') {
                throw new RegleMetierException('LIGNE_ANNULEE', 'Cette ligne de commande est annulée.');
            }

            $commande = (string) $ligne['quantite_commandee'];
            $cumul    = (string) $ligne['quantite_acceptee_cumulee'];

            $max     = $this->tolerance()->maxAccepte((int) $ligne['id_produit'], $commande);
            $nouveau = bcadd($cumul, $quantite, 3);

            if (bccomp($nouveau, $max, 3) > 0) {
                throw new RegleMetierException(
                    'TOLERANCE_DEPASSEE',
                    'Remise en stock impossible : cumul ' . $nouveau . ' pour un maximum de ' . $max . '. Le surplus doit être retourné.'
                );
            }

            $avant = $this->max0(bcsub($commande, $cumul, 3));
            $apres = $this->max0(bcsub($commande, $nouveau, 3));
            $route = bcsub($avant, $apres, 3);

            $maj = ['quantite_acceptee_cumulee' => $nouveau];
            if (bccomp($apres, '0', 3) === 0 && $ligne['statut_ligne'] === 'OUVERTE') {
                $maj['statut_ligne'] = 'CLOTUREE';
            }
            $this->db->table('bon_commande_ligne')->where('id_bc_ligne', $idBcLigne)->update($maj);

            $this->bonCommande()->majStatutBc((int) $ligne['id_bc']);

            $this->audit()->log($idUtilisateur, 'QUARANTAINE_ACCEPTEE', 'BON_COMMANDE_LIGNE', $idBcLigne, [
                'quantite'   => $quantite,
                'part_route' => $route,
                'cumul'      => $nouveau,
            ]);

            return $route;
        });
    }

    /** @return array<string, mixed> le BR avec ses lignes */
    public function obtenirReception(int $idBr): array
    {
        $br = $this->db->table('bon_reception br')
            ->select('br.*, bl.id_bc, bl.reference_fournisseur AS reference_bl, bc.reference AS reference_bc')
            ->join('bon_livraison bl', 'bl.id_bl = br.id_bl')
            ->join('bon_commande bc', 'bc.id_bc = bl.id_bc')
            ->where('br.id_br', $idBr)
            ->get()->getRowArray();

        if ($br === null) {
            throw new RegleMetierException('BR_INTROUVABLE', 'Bon de réception introuvable.', 404);
        }

        $br['lignes'] = $this->db->table('bon_reception_ligne brl')
            ->select('brl.*, p.nom AS produit_nom, p.unite, l.quantite_commandee, l.quantite_acceptee_cumulee')
            ->join('bon_commande_ligne l', 'l.id_bc_ligne = brl.id_bc_ligne')
            ->join('produit p', 'p.id_produit = l.id_produit')
            ->where('brl.id_br', $idBr)
            ->orderBy('brl.id_br_ligne')
            ->get()->getResultArray();

        return $br;
    }

    // ==================================================================
    // Interne
    // ==================================================================

    /** @param mixed $valeur */
    private function quantite($valeur): string
    {
        $v = trim((string) ($valeur ?? '0'));
        if ($v === '') {
            $v = '0';
        }
        if (! preg_match('/^\d+(\.\d{1,3})?$/', $v)) {
            throw new RegleMetierException('QUANTITE_INVALIDE', 'Une quantité doit être un nombre positif ou nul (3 décimales maximum).');
        }

        return bcadd($v, '0', 3);
    }

    private function positive(string $q): bool
    {
        return bccomp($q, '0', 3) > 0;
    }

    private function max0(string $q): string
    {
        return $this->positive($q) ? bcadd($q, '0', 3) : '0.000';
    }

    /** @return mixed */
    private function transaction(callable $action)
    {
        $this->db->transBegin();

        try {
            $resultat = $action();
            $this->db->transCommit();

            return $resultat;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function audit(): object
    {
        return $this->audit ??= $this->resoudre('\\App\\Domain\\Socle\\AuditService');
    }

    private function notification(): object
    {
        return $this->notification ??= $this->resoudre('\\App\\Domain\\Socle\\NotificationService');
    }

    private function numero(): object
    {
        return $this->numero ??= $this->resoudre('\\App\\Domain\\Socle\\NumeroService');
    }

    private function stock(): object
    {
        return $this->stock ??= $this->resoudre('\\App\\Domain\\Stock\\StockService');
    }

    private function quarantaine(): object
    {
        return $this->quarantaine ??= $this->resoudre('\\App\\Domain\\Stock\\QuarantaineService');
    }

    private function retour(): object
    {
        return $this->retour ??= $this->resoudre('\\App\\Domain\\Commande\\RetourService');
    }

    private function tolerance(): object
    {
        return $this->tolerance ??= $this->resoudre('\\App\\Domain\\Commande\\ToleranceService');
    }

    private function bonCommande(): object
    {
        return $this->bonCommande ??= $this->resoudre('\\App\\Domain\\Commande\\BonCommandeService');
    }

    private function resoudre(string $classe): object
    {
        if (! class_exists($classe)) {
            throw new RuntimeException("La classe $classe n'existe pas encore (module d'un autre propriétaire).");
        }

        return new $classe();
    }
}