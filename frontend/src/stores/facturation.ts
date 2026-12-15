import { defineStore } from 'pinia';
import { factureApi } from '@/api/facturation';

// Déclaration des interfaces strictes pour remplacer les "any"
export interface FactureLigne {
  id_facture_ligne: number;
  id_br_ligne: number;
  produit_nom: string;
  quantite_facturee: string;
  prix_unitaire: string;
}

export interface Facture {
  id_facture: number;
  reference_fournisseur: string;
  id_bc: number;
  id_fournisseur: number;
  date_facture: string;
  date_reception: string;
  date_echeance: string;
  statut: string;
  motif_blocage: string | null;
  id_saisi_par: number;
  fournisseur_nom: string;
  bc_reference: string;
  montant_total: string;
  montant_paye: string;
  reste_a_payer: string;
  lignes?: FactureLigne[];
}

export interface Paiement {
  id_paiement: number;
  id_facture: number;
  montant: string;
  mode: string;
  reference: string | null;
  date_creation: string;
}

interface FactureState {
  factures: Facture[];
  totalFactures: number;
  factureCourante: Facture | null;
  paiementsCourants: Paiement[];
  chargement: boolean;
  erreur: string | null;
}

export const useFacturationStore = defineStore('facturation', {
  state: (): FactureState => ({
    factures: [],
    totalFactures: 0,
    factureCourante: null,
    paiementsCourants: [],
    chargement: false,
    erreur: null
  }),

  actions: {
    async chargerFactures(filtres: Record<string, string | number> = {}) {
      this.chargement = true;
      this.erreur = null;

      try {
        const reponse = await factureApi.liste(filtres);
        if (!Array.isArray(reponse)) {
          throw new Error('Le serveur a renvoyé un format invalide pour la liste des factures.');
        }

        this.factures = reponse as Facture[];
        this.totalFactures = this.factures.length;
      } catch (err: any) {
        this.factures = [];
        this.erreur = err?.message || "Erreur lors du chargement des factures depuis le serveur.";
      } finally {
        this.chargement = false;
      }
    },

    async chargerFactureUnique(id: number) {
      this.chargement = true;
      this.erreur = null;

      try {
        const reponse = await factureApi.getById(id);
        this.factureCourante = reponse as unknown as Facture;
      } catch (err: any) {
        this.factureCourante = null;
        this.erreur = err?.message || "Facture introuvable sur le serveur.";
      } finally {
        this.chargement = false;
      }
    },

    async creerFacture(donnees: Record<string, any>): Promise<any> {
      this.erreur = null;
      try {
        return await factureApi.saisir(donnees);
      } catch (err: any) {
        this.erreur = err?.message || "Échec de l'enregistrement de la facture.";
        throw new Error(this.erreur || "Échec de l'enregistrement de la facture.");
      }
    },

    async enregistrerPaiement(idFacture: number, donnees: Record<string, string>): Promise<any> {
      this.erreur = null;
      try {
        return await factureApi.enregistrerPaiement(idFacture, donnees);
      } catch (err: any) {
        this.erreur = err?.message || "Échec du traitement du paiement.";
        throw new Error(this.erreur || "Échec du traitement du paiement.");
      }
    },

    async annulerFacture(id: number): Promise<any> {
      this.erreur = null;
      try {
        const res = await factureApi.annuler(id);
        await this.chargerFactureUnique(id);
        return res;
      } catch (err: any) {
        this.erreur = err?.message || "Échec de l'annulation de la facture.";
        throw new Error(this.erreur || "Échec de l'annulation de la facture.");
      }
    }
  }
});