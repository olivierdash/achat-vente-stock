<?php

namespace App\Domain\Facturation;

use App\Models\Facturation\FactureLigneModel;
use App\Models\Facturation\FactureModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use Config\Services as ConfigServices;
use DateTimeImmutable;
use DomainException;
use RuntimeException;
use Throwable;

class FactureService extends ConfigServices
{
    protected FactureModel $factureModel;
    protected FactureLigneModel $factureLigneModel;

    public function __construct()
    {
        $this->factureModel = model(FactureModel::class);
        $this->factureLigneModel = model(FactureLigneModel::class);
    }

    public function saisir(int $idBc, string $refFournisseur, string $dateFacture, array $lignes, int $idUtilisateur): int
    {
        $db = Database::connect();
        $bc = $db->table('bon_commande')
            ->where('id_bc', $idBc)
            ->get()
            ->getRowArray();

        if (!$bc) {
            throw new DomainException("Le bon de commande spécifié n'existe pas.");
        }

        $this->verifierRoleAchat($idUtilisateur);

        $refFournisseur = trim($refFournisseur);
        if ($refFournisseur === '') {
            throw new DomainException('La référence fournisseur est obligatoire.');
        }
        if ($lignes === []) {
            throw new DomainException('Une facture doit contenir au moins une ligne.');
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFacture);
        if ($date === false || $date->format('Y-m-d') !== $dateFacture) {
            throw new DomainException('La date de facture doit être une date valide au format AAAA-MM-JJ.');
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

            if ($this->comparerDecimaux((string) $ligne['prix_unitaire'], (string) $ligne['prix_bc'], 2) !== 0) {
                $motifs[] = "prix facturé différent pour '{$ligne['produit_nom']}' "
                    . "({$ligne['prix_unitaire']} Ar au lieu de {$ligne['prix_bc']} Ar).";
            }

            $quantiteDejaFacturee = (string) $this->factureLigneModel->quantiteDejaFacturee(
                (int) $ligne['id_br_ligne'],
                $idFacture
            );
            $quantiteMaximale = $this->versUnitesMinimales((string) $ligne['quantite_facturable'], 3)
                - $this->versUnitesMinimales($quantiteDejaFacturee, 3);
            $quantiteFacturee = (string) $ligne['quantite_facturee'];

            if ($this->versUnitesMinimales($quantiteFacturee, 3) > $quantiteMaximale) {
                $motifs[] = "quantité facturée trop élevée pour '{$ligne['produit_nom']}' "
                    . "({$quantiteFacturee} au lieu de max "
                    . number_format($quantiteMaximale / 1000, 3, '.', '') . ').';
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

        if (!$this->factureModel->changerStatut($idFacture, FactureModel::ANNULEE)) {
            throw new RuntimeException("L'annulation de la facture n'a pas pu être enregistrée.");
        }
    }

    private function verifierRoleAchat(int $idUtilisateur): void
    {
        $utilisateur = Database::connect()->table('utilisateur u')
            ->select('r.libelle')
            ->join('roles r', 'r.id_role = u.id_role')
            ->where('u.id_utilisateur', $idUtilisateur)
            ->get()
            ->getRowArray();

        if (!$utilisateur || $utilisateur['libelle'] !== 'ACHAT') {
            throw new DomainException('La saisie des factures est réservée au rôle ACHAT.');
        }
    }

    private function notifierRoleAchat(int $idFacture, string $motif): void
    {
        $db = Database::connect();
        $destinataires = $db->table('utilisateur u')
            ->select('u.id_utilisateur')
            ->join('roles r', 'r.id_role = u.id_role')
            ->where('r.libelle', 'ACHAT')
            ->get()
            ->getResultArray();

        if ($destinataires === []) {
            throw new RuntimeException('Aucun utilisateur du rôle ACHAT ne peut recevoir l’alerte de blocage.');
        }

        $message = mb_substr("Facture #{$idFacture} bloquée : {$motif}", 0, 255);
        $notifications = array_map(
            static fn (array $destinataire): array => [
                'id_destinataire' => (int) $destinataire['id_utilisateur'],
                'type'            => 'INFO',
                'message'         => $message,
                'type_cible'      => 'FACTURE',
                'id_cible'        => $idFacture,
            ],
            $destinataires
        );

        if ($db->table('notification')->insertBatch($notifications) === false) {
            throw new RuntimeException('L’alerte au rôle ACHAT n’a pas pu être enregistrée.');
        }
    }

    private function comparerDecimaux(string $premier, string $second, int $precision): int
    {
        return $this->versUnitesMinimales($premier, $precision)
            <=> $this->versUnitesMinimales($second, $precision);
    }

    private function versUnitesMinimales(string $nombre, int $precision): int
    {
        $nombre = trim($nombre);
        if (!preg_match('/^\d+(?:\.\d{1,' . $precision . '})?$/D', $nombre)) {
            throw new DomainException('Une quantité ou un prix de facture est invalide.');
        }

        [$entier, $fraction] = array_pad(explode('.', $nombre, 2), 2, '');
        $facteur = 10 ** $precision;

        return ((int) $entier * $facteur) + (int) str_pad($fraction, $precision, '0');
    }
}
