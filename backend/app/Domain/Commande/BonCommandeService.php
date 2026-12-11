<?php

declare(strict_types=1);

namespace App\Domain\Commande;

use App\Domain\Socle\AuditService;
use App\Domain\Socle\NumeroService;
use App\Exceptions\RegleMetierException;
use App\Models\Commande\BonCommandeLigneModel;
use App\Models\Commande\BonCommandeModel;
use Closure;
use Throwable;

class BonCommandeService
{
    private BonCommandeModel $bonsCommande;
    private BonCommandeLigneModel $lignes;

    /** Les dépendances des modules Demande et Stock sont volontairement injectées. */
    public function __construct(
        ?BonCommandeModel $bonsCommande = null,
        ?BonCommandeLigneModel $lignes = null,
        ?object $demandes = null,
        ?object $demandeLignes = null,
        ?object $proformas = null,
        ?object $proformaLignes = null,
        ?object $statutsDemande = null,
        ?object $factures = null,
        ?NumeroService $numeros = null,
        ?object $stockService = null,
        ?object $demandeService = null,
        ?AuditService $audit = null,
        ?object $db = null,
        ?Closure $aujourdhui = null,
    ) {
        helper('montant');
        $this->bonsCommande = $bonsCommande ?? new BonCommandeModel();
        $this->lignes = $lignes ?? new BonCommandeLigneModel();
        $this->demandes = $demandes ?? new \App\Models\Demande\DemandeAchatModel();
        $this->demandeLignes = $demandeLignes ?? new \App\Models\Demande\DemandeAchatLigneModel();
        $this->proformas = $proformas ?? new \App\Models\Demande\ProformaModel();
        $this->proformaLignes = $proformaLignes ?? new \App\Models\Demande\ProformaLigneModel();
        $this->statutsDemande = $statutsDemande ?? new \App\Models\Demande\StatutDemandeAchatModel();
        $this->factures = $factures ?? new \App\Models\Facturation\FactureModel();
        $this->numeros = $numeros ?? new NumeroService();
        $this->stockService = $stockService ?? new \App\Domain\Stock\StockService();
        $this->demandeService = $demandeService ?? new \App\Domain\Demande\DemandeAchatService();
        $this->audit = $audit ?? new AuditService();
        $this->db = $db ?? \Config\Database::connect();
        $this->aujourdhui = $aujourdhui ?? static fn (): string => date('Y-m-d');
    }

    private object $demandes;
    private object $demandeLignes;
    private object $proformas;
    private object $proformaLignes;
    private object $statutsDemande;
    private object $factures;
    private NumeroService $numeros;
    private object $stockService;
    private object $demandeService;
    private AuditService $audit;
    private object $db;
    private Closure $aujourdhui;

    public function creerDepuisDemande(int $idDemande, int $idUtilisateur): int
    {
        $demande = $this->demandes->find($idDemande);
        if ($demande === null) {
            throw new RegleMetierException('DEMANDE_INTROUVABLE', 'Demande d’achat introuvable.', 404);
        }

        $statut = $this->statutsDemande->find((int) $demande['id_statut']);
        if (($statut['libelle'] ?? null) !== 'VALIDEE') {
            throw new RegleMetierException('DEMANDE_NON_VALIDEE', 'La demande doit être validée avant de créer un bon de commande.');
        }
        if ($this->bonsCommande->where('id_demande_achat', $idDemande)->first() !== null) {
            throw new RegleMetierException('BON_COMMANDE_EXISTANT', 'Un bon de commande existe déjà pour cette demande.', 409);
        }

        $proforma = $this->proformas->find((int) ($demande['id_proforma_choisi'] ?? 0));
        if ($proforma === null || (int) $proforma['id_demande_achat'] !== $idDemande) {
            throw new RegleMetierException('PROFORMA_CHOISI_INVALIDE', 'Le proforma choisi est introuvable ou ne correspond pas à la demande.');
        }

        $lignesDemande = $this->demandeLignes->where('id_demande_achat', $idDemande)->findAll();
        $prixParLigne = [];
        foreach ($this->proformaLignes->where('id_proforma', (int) $proforma['id_proforma'])->findAll() as $ligne) {
            $prixParLigne[(int) $ligne['id_ligne']] = (string) $ligne['prix_unitaire'];
        }
        if ($lignesDemande === [] || count($prixParLigne) !== count($lignesDemande)) {
            throw new RegleMetierException('PROFORMA_INCOMPLET', 'Le proforma choisi doit contenir un prix pour chaque ligne de la demande.');
        }

        $datePromise = (new \DateTimeImmutable(($this->aujourdhui)()))
            ->modify('+' . (int) $proforma['delai_livraison_jours'] . ' days')
            ->format('Y-m-d');

        $this->db->transStart();
        try {
            $idBc = (int) $this->bonsCommande->insert([
                'reference' => $this->numeros->suivant('BC'),
                'id_demande_achat' => $idDemande,
                'id_fournisseur' => (int) $proforma['id_fournisseur'],
                'id_emetteur' => $idUtilisateur,
                'delai_paiement_jours' => (int) $proforma['delai_paiement_jours'],
                'statut' => 'EMIS',
            ]);

            foreach ($lignesDemande as $ligneDemande) {
                $idLigneDemande = (int) $ligneDemande['id_ligne'];
                if (! array_key_exists($idLigneDemande, $prixParLigne)) {
                    throw new RegleMetierException('PROFORMA_INCOMPLET', 'Le proforma choisi est incomplet.');
                }
                $this->lignes->insert([
                    'id_bc' => $idBc,
                    'id_produit' => (int) $ligneDemande['id_produit'],
                    'quantite_commandee' => (string) $ligneDemande['quantite_a_acheter'],
                    'prix_unitaire' => $prixParLigne[$idLigneDemande],
                    'date_promise' => $datePromise,
                    'statut_ligne' => 'OUVERTE',
                ]);
                $this->stockService->deplacer(
                    (int) $ligneDemande['id_produit'],
                    null,
                    'EN_ROUTE',
                    (string) $ligneDemande['quantite_a_acheter'],
                    'BC',
                    $idBc,
                    $idUtilisateur,
                );
            }
            $this->demandeService->marquerCommandee($idDemande);
            $this->audit->log($idUtilisateur, 'BON_COMMANDE_CREE', 'BON_COMMANDE', $idBc, ['id_demande_achat' => $idDemande]);
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new RegleMetierException('CREATION_BON_COMMANDE_IMPOSSIBLE', 'Impossible de créer le bon de commande.', 500);
        }

        return $idBc;
    }

    public function aLigneOuverte(int $idBc): bool
    {
        return $this->lignes->where('id_bc', $idBc)->where('statut_ligne', 'OUVERTE')->first() !== null;
    }

    public function majStatutBc(int $idBc): void
    {
        $bc = $this->bonsCommande->find($idBc);
        if ($bc === null) {
            throw new RegleMetierException('BON_COMMANDE_INTROUVABLE', 'Bon de commande introuvable.', 404);
        }
        if ($bc['statut'] === 'CLOTURE' || $bc['statut'] === 'ANNULE') {
            return;
        }
        $lignes = $this->lignes->where('id_bc', $idBc)->findAll();
        $ouverte = false;
        $aReception = false;
        foreach ($lignes as $ligne) {
            $ouverte = $ouverte || $ligne['statut_ligne'] === 'OUVERTE';
            $aReception = $aReception || montant_cmp((string) $ligne['quantite_acceptee_cumulee'], '0') > 0;
        }
        $nouveauStatut = $ouverte ? ($aReception ? 'PARTIELLEMENT_RECU' : 'EMIS') : 'RECU';
        if ($bc['statut'] !== $nouveauStatut) {
            $this->bonsCommande->update($idBc, ['statut' => $nouveauStatut]);
            $this->audit->log(null, 'STATUT_BON_COMMANDE_MODIFIE', 'BON_COMMANDE', $idBc, ['statut' => $nouveauStatut]);
        }
    }

    public function cloturerSiTermine(int $idBc): void
    {
        if ($this->aLigneOuverte($idBc)) {
            return;
        }
        foreach ($this->factures->where('id_bc', $idBc)->findAll() as $facture) {
            if (! in_array($facture['statut'], ['PAYEE', 'ANNULEE'], true)) {
                return;
            }
        }
        $bc = $this->bonsCommande->find($idBc);
        if ($bc === null) {
            throw new RegleMetierException('BON_COMMANDE_INTROUVABLE', 'Bon de commande introuvable.', 404);
        }
        if ($bc['statut'] !== 'CLOTURE') {
            $this->db->transStart();
            try {
            $this->bonsCommande->update($idBc, ['statut' => 'CLOTURE']);
            $this->demandeService->cloturer((int) $bc['id_demande_achat']);
            $this->audit->log(null, 'BON_COMMANDE_CLOTURE', 'BON_COMMANDE', $idBc);
            } catch (Throwable $e) {
                $this->db->transRollback();
                throw $e;
            }
            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                throw new RegleMetierException('CLOTURE_BON_COMMANDE_IMPOSSIBLE', 'Impossible de clôturer le bon de commande.', 500);
            }
        }
    }

    public function lister(): array
    {
        return $this->bonsCommande->orderBy('id_bc', 'DESC')->findAll();
    }

    public function detail(int $idBc): array
    {
        $bc = $this->bonsCommande->find($idBc);
        if ($bc === null) {
            throw new RegleMetierException('BON_COMMANDE_INTROUVABLE', 'Bon de commande introuvable.', 404);
        }
        $bc['lignes'] = $this->lignes->where('id_bc', $idBc)->findAll();
        return $bc;
    }
}
