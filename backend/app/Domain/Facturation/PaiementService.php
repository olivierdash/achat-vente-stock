<?php

namespace App\Domain\Facturation;

use App\Models\Facturation\FactureModel;
use App\Models\Facturation\PaiementModel;
use Config\Database;
use DomainException;
use Exception;
use RuntimeException;
use Throwable;

class PaiementService 
{
    protected PaiementModel $paiementModel;
    protected FactureModel $factureModel;

    public function __construct()
    {
        $this->paiementModel = model(PaiementModel::class);
        $this->factureModel = model(FactureModel::class);
    }

    public function checkrole(int $idUtilisateur): void{
        $utilisateur = Database::connect()->table('utilisateur u')
            -> select('r.libelle')
            -> join('roles r','r.id_role=u.id_role')
            -> where('u.id_utilisateur',$idUtilisateur)
            ->get()
            -> getRowArray();
        if(!$utilisateur || $utilisateur['libelle'] !== 'FINANCE'){
            throw new Exception("la finance seul a le droit d'effectuer un paiement ");
        }
    }

    public function payerFacture(int $idFacture, string $montant, string $mode, ?string $reference, int $idUtilisateur): void{
        $db = Database::connect();
        $this-> checkrole($idUtilisateur);
        $facture = $this->factureModel->find($idFacture);
        if(!$facture){ throw new Exception("Aucune facture ne correspond à l'id");}
        if(!in_array($facture['statut'], [FactureModel::SAISIE,FactureModel::PARTIELLEMENT_PAYEE],true)){
            throw new Exception("Seules les factures VALIDEES ou PARTIELLEMENT_PAYEE peuvent être payées.");
        }
        $parametrePaiement = $db->table('parametre')->where('cle', 'PAIEMENT_PARTIEL_AUTORISE')->get()->getRowArray();
        $paiementPartielAutorise = $parametrePaiement ? (int)$parametrePaiement['valeur'] : 0;

        if ($paiementPartielAutorise === 0) {
            // Appel au modèle/service d'Aristide [A] pour vérifier si le BC lié possède encore des lignes ouvertes
            $bclModel = model('App\Models\Commande\BonCommandeLigneModel');
            if ($bclModel && method_exists($bclModel, 'where')) {
                $lignesOuvertes = $bclModel->where('id_bc', $facture['id_bc'])->where('statut_ligne', 'OUVERTE')->countAllResults();
                if ($lignesOuvertes > 0) {
                    throw new DomainException("Paiement refusé : des lignes de commande sont encore ouvertes sur le Bon de Commande lié.");
                }
            }
        }

        $solde = $this->factureModel->solde($idFacture);
        if (!$solde) {
            throw new RuntimeException("Impossible de récupérer l'état du solde comptable de la facture.");
        }

        $resteAPayer = (string) $solde['reste_a_payer'];
        // bccomp($montant, $resteAPayer, 2) === 1 signifie que le montant saisi est STRICTEMENT supérieur au reste à payer
        if (bccomp($montant, $resteAPayer, 2) === 1) {
            throw new DomainException("Le montant du paiement ({$montant} Ar) dépasse le reste à payer de la facture ({$resteAPayer} Ar).");
        }

        // 6. Enregistrement sécurisé du paiement sous transaction globale
        $db->transBegin();

        try {
            // Insertion de la pièce de règlement
            $this->paiementModel->insert([
                'id_facture' => $idFacture,
                'montant'    => $montant,
                'mode'       => $mode,
                'reference'  => trim((string)$reference) ?: null,
                'id_payeur'  => $idUtilisateur,
            ]);

            // Calcul du nouveau reste à payer
            $nouveauReste = bcsub($resteAPayer, $montant, 2);

            // Déduction du statut final de la facture
            $nouveauStatut = (bccomp($nouveauReste, '0.00', 2) === 0) 
                ? FactureModel::PAYEE 
                : FactureModel::PARTIELLEMENT_PAYEE;

            $this->factureModel->changerStatut($idFacture, $nouveauStatut);

            // 7. Notification de clôture automatique envoyée au module d'Aristide [A] si la facture est soldée
            if ($nouveauStatut === FactureModel::PAYEE) {
                $bcService = model('App\Domain\Commande\BonCommandeService');
                if ($bcService && method_exists($bcService, 'cloturerSiTermine')) {
                    $bcService->cloturerSiTermine((int)$facture['id_bc']);
                }
            }

            // 8. Écriture obligatoire de l'Audit Log d'Olivier [Section 3.4]
            $db->table('audit_log')->insert([
                'id_utilisateur' => $idUtilisateur,
                'action'         => 'PAIEMENT',
                'type_cible'     => 'FACTURE',
                'id_cible'       => $idFacture,
                'details'        => json_encode(['montant' => $montant, 'statut_facture' => $nouveauStatut]),
                'date_action'    => date('Y-m-d H:i:s'),
            ]);

            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
