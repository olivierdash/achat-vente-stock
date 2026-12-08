import { defineStore } from 'pinia';
import { factureApi } from '@/api/facturation';

export const useFacturationStore = defineStore('facturation', {
  state: () => ({
    factures: [],
    factureCourante: null,
    chargement: false,
    erreur: null
  }),

  actions: {
    async chargerFactures(filtres = {}) {
      this.chargement = true;
      this.erreur = null;
      try {
        this.factures = await factureApi.liste(filtres);
      } catch (err) {
        this.erreur = err.message;
      } finally {
        this.chargement = false;
      }
    },

    async chargerFactureUnique(id) {
      this.chargement = true;
      this.erreur = null;
      try {
        this.factureCourante = await factureApi.getById(id);
      } catch (err) {
        this.erreur = err.message;
      } finally {
        this.chargement = false;
      }
    },

    async creerFacture(donnees) {
      this.erreur = null;
      try {
        const resultat = await factureApi.saisir(donnees);
        return resultat;
      } catch (err) {
        this.erreur = err.message;
        throw err;
      }
    },

    async annulerFacture(id) {
      this.erreur = null;
      try {
        await factureApi.annuler(id);
        // Met à jour localement le statut de la facture si elle est présente dans la liste
        const index = this.factures.findIndex(f => f.id_facture === id);
        if (index !== -1) {
          this.factures[index].statut = 'ANNULEE';
        }
        if (this.factureCourante && this.factureCourante.id_facture === id) {
          this.factureCourante.statut = 'ANNULEE';
        }
      } catch (err) {
        this.erreur = err.message;
        throw err;
      }
    }
  }
});
