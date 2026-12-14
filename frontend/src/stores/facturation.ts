import { defineStore } from 'pinia';
import { factureApi } from '@/api/facturation';
import donneesDemo from '@/mocks/facturation.json';

// Interrupteur de développement. Aucun repli automatique : si l'API échoue, on affiche son erreur.
const UTILISER_MOCK = false;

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

      if (UTILISER_MOCK) {
        this.chargerFacturesDemo(filtres);
        this.chargement = false;
        return;
      }

      try {
        const reponse = await factureApi.liste(filtres);
        this.factures = reponse as unknown as Facture[]; 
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

      if (UTILISER_MOCK) {
        this.factureCourante = (donneesDemo.factures as Facture[]).find((f) => f.id_facture === id) || null;
        this.chargement = false;
        return;
      }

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
    },

    chargerFacturesDemo(filtres: Record<string, string | number> = {}) {
      const filtre = (donneesDemo.factures as Facture[]).filter((f) =>
        (!filtres.statut || f.statut === filtres.statut) &&
        (!filtres.id_bc || f.id_bc === Number(filtres.id_bc))
      );
      this.totalFactures = filtre.length;
      const dec = Number(filtres.decalage) || 0;
      const lim = Number(filtres.limite) || filtre.length;
      this.factures = filtre.slice(dec, dec + lim);
    }
  }
});