<?php

namespace App\Domain\Facturation;

use App\Models\Facturation\FactureLigneModel;
use App\Models\Facturation\FactureModel;
use App\Domain\Socle\AuditService;
use App\Domain\Socle\NotificationService;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use DateTimeImmutable;
use DomainException;
use RuntimeException;
use Throwable;

class FactureService
{
    protected FactureModel $factureModel;
    protected FactureLigneModel $factureLigneModel;
    protected AuditService $auditService;
    protected NotificationService $notificationService;

    public function __construct()
    {
        $this->factureModel = model(FactureModel::class);
        $this->factureLigneModel = model(FactureLigneModel::class);
        $this->auditService = new AuditService();
        $this->notificationService = new NotificationService();
    }

    public function saisir(int $idBc, string $refFournisseur, string $dateFacture, array $lignes, int $idUtilisateur): int
    {
        if ($idBc < 1 || $idUtilisateur < 1) {
            throw new DomainException('Le bon de commande et l’utilisateur sont obligatoires.');
        }

        $db = Database::connect();
        $bc = $db->table('bon_commande')
            ->where('id_bc', $idBc)
            ->get()
            ->getRowArray();

        if (!$bc) {
            throw new DomainException("Le bon de commande spécifié n'existe pas.");
        }

        $refFournisseur = trim($refFournisseur);
        if ($refFournisseur === '') {
            throw new DomainException('La référence fournisseur est obligatoire.');
        }
        if ($lignes === []) {
            throw new DomainException('Une facture doit contenir au moins une ligne.');
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFacture);
        $erreursDate = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($erreursDate !== false && ($erreursDate['warning_count'] > 0 || $erreursDate['error_count'] > 0))
            || $date->format('Y-m-d') !== $dateFacture
        ) {
            throw new DomainException('La date de facture doit être une date valide au format AAAA-MM-JJ.');
        }

        if ((int) $bc['delai_paiement_jours'] < 0) {
            throw new DomainException('Le délai de paiement du bon de commande est invalide.');
        }

        $idFournisseur = (int) $bc['id_fournisseur'];
        $dateEcheance = $date
            ->modify('+' . (int) $bc['delai_paiement_jours'] . ' days')
            ->format('Y-m-d');

        $db->transBegin();

        try {
            if ($this->factureModel->existeReference($idFournisseur, $refFournisseur)) {
                throw new DomainException('Cette référence fournisseur est déjà enregistrée.');
            }

            $idFacture = $this->factureModel->insert([
                'reference_fournisseur' => $refFournisseur,
                'id_bc'                 => $idBc,
                'id_fournisseur'        => $idFournisseur,
                'date_facture'          => $dateFacture,
                'date_echeance'         => $dateEcheance,
                'statut'                => FactureModel::SAISIE,
                'motif_blocage'         => null,
                'id_saisi_par'          => $idUtilisateur,
            ], true);

            if (!is_numeric($idFacture) || (int) $idFacture < 1) {
                throw new RuntimeException("L'en-tête de la facture n'a pas pu être enregistré.");
            }

            $idFacture = (int) $idFacture;
            $this->factureLigneModel->insererLignes($idFacture, $lignes);
            $this->rapprocherFacture($idFacture);
            $facture = $this->factureModel->find($idFacture);
            $this->auditService->log($idUtilisateur, 'FACTURE_SAISIE', 'FACTURE', $idFacture, [
                'reference_fournisseur' => $refFournisseur,
                'statut' => $facture['statut'] ?? FactureModel::SAISIE,
            ]);

            if (!$db->transStatus()) {
                throw new RuntimeException("L'enregistrement de la facture a échoué.");
            }

            $db->transCommit();

            return $idFacture;
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }

    /**
     * Algorithme de rapprochement automatique (section 10.2).
     */
    public function rapprocherFacture(int $idFacture): void
    {
        if ($this->factureModel->find($idFacture) === null) {
            throw new PageNotFoundException('Facture introuvable.');
        }

        $lignesDetaillees = $this->factureLigneModel->lignesDetaillees($idFacture);
        if ($lignesDetaillees === []) {
            throw new DomainException('La facture doit contenir au moins une ligne rapprochable.');
        }

        $motifs = [];

        foreach ($lignesDetaillees as $ligne) {
            if ((int) $ligne['hors_commande'] === 1) {
                $motifs[] = "Produit '{$ligne['produit_nom']}' hors commande.";
                continue;
            }

            if (bccomp((string) $ligne['prix_unitaire'], (string) $ligne['prix_bc'], 2) !== 0) {
                $motifs[] = "prix facturé différent pour '{$ligne['produit_nom']}' "
                    . "({$ligne['prix_unitaire']} Ar au lieu de {$ligne['prix_bc']} Ar).";
            }

            $quantiteDejaFacturee = (string) $this->factureLigneModel->quantiteDejaFacturee(
                (int) $ligne['id_br_ligne'],
                $idFacture
            );
            $quantiteFacturable   = (string) $ligne['quantite_facturable'];
            $quantiteMaximale     = bcsub($quantiteFacturable, $quantiteDejaFacturee, 3);
            $quantiteFacturee     = (string) $ligne['quantite_facturee'];

            if (bccomp($quantiteFacturee, $quantiteMaximale, 3) === 1) {
                $motifs[] = "quantité facturée trop élevée pour '{$ligne['produit_nom']}' "
                    . "({$quantiteFacturee} au lieu de max {$quantiteMaximale}).";
            }
        }

        if ($motifs !== []) {
            $motifFinal = implode(' | ', $motifs);
            if (!$this->factureModel->changerStatut($idFacture, FactureModel::BLOQUEE, $motifFinal)) {
                throw new RuntimeException('Le statut bloqué de la facture n’a pas pu être enregistré.');
            }

            $this->notifierRoleAchat($idFacture, $motifFinal);

            return;
        }

        if (!$this->factureModel->changerStatut($idFacture, FactureModel::VALIDEE)) {
            throw new RuntimeException('La validation de la facture n’a pas pu être enregistrée.');
        }
    }

    public function annuler(int $idFacture, int $idUtilisateur): void
    {
        if ($idFacture < 1 || $idUtilisateur < 1) {
            throw new DomainException('La facture et l’utilisateur sont obligatoires.');
        }

        $db = Database::connect();
        $facture = $this->factureModel->find($idFacture);
        if (!$facture) {
            throw new PageNotFoundException('Facture introuvable.');
        }

        if ($facture['statut'] === FactureModel::ANNULEE) {
            throw new DomainException('Cette facture est déjà annulée.');
        }

        if (in_array($facture['statut'], [FactureModel::PAYEE, FactureModel::PARTIELLEMENT_PAYEE], true)) {
            throw new DomainException("Impossible d'annuler une facture contenant des paiements.");
        }

        if (!in_array($facture['statut'], [FactureModel::SAISIE, FactureModel::BLOQUEE, FactureModel::VALIDEE], true)) {
            throw new DomainException('Cette facture ne peut pas être annulée dans son état actuel.');
        }

        $db->transBegin();
        try {
            if (!$this->factureModel->changerStatut($idFacture, FactureModel::ANNULEE) || !$db->transStatus()) {
                throw new RuntimeException("L'annulation de la facture n'a pas pu être enregistrée.");
            }

            $this->auditService->log($idUtilisateur, 'FACTURE_ANNULEE', 'FACTURE', $idFacture);
            if (!$db->transStatus()) {
                throw new RuntimeException("L’audit de l’annulation de la facture n’a pas pu être enregistré.");
            }

            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }

    private function notifierRoleAchat(int $idFacture, string $motif): void
    {
        $message = mb_substr("Facture #{$idFacture} bloquée : {$motif}", 0, 255);
        $this->notificationService->notifierRole('ACHAT', 'INFO', $message, 'FACTURE', $idFacture);
    }

}
