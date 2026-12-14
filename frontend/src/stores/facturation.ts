import { defineStore } from 'pinia';
import { factureApi } from '@/api/facturation';
import donneesDemo from '@/mocks/facturation.json';

interface FactureState {
  factures: any[];
  facturesDemo: any[];
  modeDemo: boolean;
  totalFactures: number;
  factureCourante: any | null;
  paiementsCourants: any[];
  chargement: boolean;
  erreur: string | null;
}

export const useFacturationStore = defineStore('facturation', {
  state: (): FactureState => ({
    factures: donneesDemo.factures.map((facture) => ({ ...facture })),
    facturesDemo: donneesDemo.factures.map((facture) => ({ ...facture })),
    modeDemo: true,
    totalFactures: donneesDemo.factures.length,
    factureCourante: null,
    paiementsCourants: [],
    chargement: false,
    erreur: null
  }),

  actions: {
    async chargerFactures(filtres: Record<string, any> = {}) {
      this.chargement = true;
      this.erreur = null;
      if (this.modeDemo) {
        this.chargerFacturesDemo(filtres);
        this.chargement = false;
        return;
      }
      try {
        const reponse = await factureApi.liste(filtres);
        this.factures = reponse.data.data;
        this.totalFactures = reponse.data.pagination?.total ?? this.factures.length;
      } catch (err: any) {
        this.modeDemo = true;
        this.chargerFacturesDemo(filtres);
        this.erreur = err.response?.data?.erreur?.message || "Erreur de chargement. Mode démo activé.";
      } finally {
        this.chargement = false;
      }
    },

    async chargerFactureUnique(id: number) {
      this.chargement = true;
      this.erreur = null;
      if (this.modeDemo) {
        this.factureCourante = this.facturesDemo.find((f) => f.id_facture === id) || null;
        this.chargement = false;
        return;
      }
      try {
        const reponse = await factureApi.getById(id);
        this.factureCourante = reponse.data.data;
      } catch (err: any) {
        this.factureCourante = this.facturesDemo.find((f) => f.id_facture === id) || null;
        this.erreur = err.response?.data?.erreur?.message || "Mode démo activé.";
        if (this.factureCourante) this.modeDemo = true;
      } finally {
        this.chargement = false;
      }
    },

    async creerFacture(donnees: Record<string, any>) {
      this.erreur = null;
      try {
        const reponse = await factureApi.saisir(donnees);
        this.modeDemo = false;
        return reponse.data.data;
      } catch (err: any) {
        this.erreur = err.response?.data?.erreur?.message || "Échec de l'enregistrement.";
        // CORRECTIF : Utiliser l'opérateur de repli || pour s'assurer que ce n'est jamais null
        throw new Error(this.erreur || "Échec de l'enregistrement.");
      }
    },

    async annulerFacture(id: number) {
      this.erreur = null;
      if (this.modeDemo) {
        const facture = this.facturesDemo.find((item) => item.id_facture === id);
        if (!facture || ['PAYEE', 'PARTIELLEMENT_PAYEE', 'ANNULEE'].includes(facture.statut)) {
          throw new Error("Annulation impossible en mode démo.");
        }
        facture.statut = 'ANNULEE';
        if (this.factureCourante?.id_facture === id) this.factureCourante.statut = 'ANNULEE';
        return;
      }
      try {
        await factureApi.annuler(id);
        if (this.factureCourante && this.factureCourante.id_facture === id) this.factureCourante.statut = 'ANNULEE';
        const index = this.factures.findIndex(f => f.id_facture === id);
        if (index !== -1) this.factures[index].statut = 'ANNULEE';
      } catch (err: any) {
        this.erreur = err.response?.data?.erreur?.message || "Erreur d'annulation.";
        // CORRECTIF : Même chose ici
        throw new Error(this.erreur || "Erreur d'annulation.");
      }
    },

    async enregistrerPaiement(idFacture: number, donnees: Record<string, any>) {
      this.erreur = null;
      if (this.modeDemo) {
        const facture = this.facturesDemo.find(f => f.id_facture === idFacture);
        if (!facture) throw new Error("Facture introuvable.");
        const reste = parseFloat(facture.reste_a_payer) || 0;
        const versement = parseFloat(donnees.montant) || 0;
        if (versement > reste) throw new Error("Le montant dépasse le reste à payer.");
        
        facture.montant_paye = (parseFloat(facture.montant_paye || 0) + versement).toFixed(2);
        facture.reste_a_payer = (reste - versement).toFixed(2);
        facture.statut = parseFloat(facture.reste_a_payer) === 0 ? 'PAYEE' : 'PARTIELLEMENT_PAYEE';
        if (this.factureCourante?.id_facture === idFacture) this.factureCourante.statut = facture.statut;
        return;
      }
      try {
        const reponse = await factureApi.enregistrerPaiement(idFacture, donnees);
        return reponse.data.data;
      } catch (err: any) {
        this.erreur = err.response?.data?.erreur?.message || "Échec du paiement.";
        throw new Error(this.erreur || "Échec du paiement");
      }
    },

    chargerFacturesDemo(filtres: Record<string, any> = {}) {
      const filtre = this.facturesDemo.filter((f) =>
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
