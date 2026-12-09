import { defineStore } from 'pinia';
import { factureApi } from '@/api/facturation';
import donneesDemo from '@/mocks/facturation.json';


export const useFacturationStore = defineStore('facturation', {
  state: () => ({
    factures: donneesDemo.factures.map((facture) => ({ ...facture })),
    facturesDemo: donneesDemo.factures.map((facture) => ({ ...facture })),
    modeDemo: true,
    totalFactures: donneesDemo.factures.length,
    factureCourante: null,
    chargement: false,
    erreur: null
  }),

  actions: {



    /**
     * Charge le journal des factures depuis l'API Axios
     */
    async chargerFactures(filtres = {}) {
      this.chargement = true;
      this.erreur = null;
      if (this.modeDemo) {
        this.chargerFacturesDemo(filtres);
        this.chargement = false;
        return;
      }

      try {
        const reponse = await factureApi.liste(filtres);
        if (!Array.isArray(reponse.data.data)) {
          throw new Error('La réponse de l’API ne contient pas une liste de factures.');
        }
        this.factures = reponse.data.data;
        this.totalFactures = reponse.data.pagination?.total ?? this.factures.length;
      } catch (err) {
        this.modeDemo = true;
        this.chargerFacturesDemo(filtres);
        this.erreur = err.response?.data?.erreur?.message || "Erreur de chargement des factures.";
        this.erreur += ' Données de démonstration affichées.';
      } finally {
        this.chargement = false;
      }
    },




    /**
     * Récupère une facture unique et ses lignes de rapprochement détaillées
     */
    async chargerFactureUnique(id) {
      this.chargement = true;
      this.erreur = null;
      if (this.modeDemo) {
        this.factureCourante = this.facturesDemo.find((facture) => facture.id_facture === id) || null;
        this.erreur = this.factureCourante
          ? 'Mode démonstration : les modifications ne sont pas enregistrées dans la base.'
          : 'Facture introuvable dans les données de démonstration.';
        this.chargement = false;
        return;
      }

      try {
        const reponse = await factureApi.getById(id);
        this.factureCourante = reponse.data.data;
      } catch (err) {
        this.factureCourante = this.facturesDemo.find((facture) => facture.id_facture === id) || null;
        this.erreur = this.factureCourante
          ? 'API indisponible. Détail de démonstration affiché.'
          : err.response?.data?.erreur?.message || "Facture introuvable.";
        if (this.factureCourante) this.modeDemo = true;
      } finally {
        this.chargement = false;
      }
    },




    /**
     * Envoie la saisie au serveur et retourne l'ID créé si le rapprochement réussit
     */
    async creerFacture(donnees) {
      this.erreur = null;
      try {
        const reponse = await factureApi.saisir(donnees);
        this.modeDemo = false;
        return reponse.data.data; // Retourne l'objet contenant id_facture et le message
      } catch (err) {
        this.erreur = err.response?.data?.erreur?.message || "Échec de l'enregistrement de la facture.";
        throw new Error(this.erreur);
      }
    },




    /**
     * Annule une pièce comptable en direct et met à jour l'interface immédiatement
     */
    async annulerFacture(id) {
      this.erreur = null;
      if (this.modeDemo) {
        const facture = this.facturesDemo.find((item) => item.id_facture === id);
        if (!facture) {
          throw new Error('Facture introuvable dans les données de démonstration.');
        }
        if (['PAYEE', 'PARTIELLEMENT_PAYEE', 'ANNULEE'].includes(facture.statut)) {
          throw new Error("Cette facture ne peut pas être annulée dans son état actuel.");
        }

        facture.statut = 'ANNULEE';
        if (this.factureCourante?.id_facture === id) {
          this.factureCourante.statut = 'ANNULEE';
        }
        const factureAffichee = this.factures.find((item) => item.id_facture === id);
        if (factureAffichee) factureAffichee.statut = 'ANNULEE';
        return;
      }

      try {
        await factureApi.annuler(id);
        
        // Règle 3.4 : Changement d'état local répercuté instantanément à l'écran
        if (this.factureCourante && this.factureCourante.id_facture === id) {
          this.factureCourante.statut = 'ANNULEE';
        }
        const index = this.factures.findIndex(f => f.id_facture === id);
        if (index !== -1) {
          this.factures[index].statut = 'ANNULEE';
        }
      } catch (err) {
        this.erreur = err.response?.data?.erreur?.message || "Impossible d'annuler la facture.";
        throw new Error(this.erreur);
      }
    },



    chargerFacturesDemo(filtres = {}) {
      const facturesFiltrees = this.facturesDemo.filter((facture) =>
        (!filtres.statut || facture.statut === filtres.statut)
        && (!filtres.id_bc || facture.id_bc === Number(filtres.id_bc))
      );
      const decalage = Number(filtres.decalage) || 0;
      const limite = Number(filtres.limite) || facturesFiltrees.length;
      this.totalFactures = facturesFiltrees.length;
      this.factures = facturesFiltrees.slice(decalage, decalage + limite);
      this.erreur = 'Mode démonstration : les modifications ne sont pas enregistrées dans la base.';
    }
  },



  // =====================================================================
    // ACTION PAIEMENT 1 : ACCUMULER ET METTRE À JOUR LE RENDU VISUEL (RÈGLE 3.4)
    // =====================================================================
    async enregistrerPaiement(idFacture, donnees) {
      this.erreur = null;
      if (this.modeDemo) {
        const facture = this.facturesDemo.find(f => f.id_facture === idFacture);
        if (!facture) throw new Error("Facture introuvable.");

        // Simulation de la soustraction et déduction du nouveau statut local (Exemple du sucre)
        const resteActuel = parseFloat(facture.reste_a_payer) || 0;
        const versement = parseFloat(donnees.montant) || 0;
        if (versement > resteActuel) throw new Error("Le montant dépasse le reste à payer.");

        facture.montant_paye = (parseFloat(facture.montant_paye || 0) + versement).toFixed(2);
        facture.reste_a_payer = (resteActuel - versement).toFixed(2);
        facture.statut = parseFloat(facture.reste_a_payer) === 0 ? 'PAYEE' : 'PARTIELLEMENT_PAYEE';

        if (this.factureCourante?.id_facture === idFacture) {
          this.factureCourante.montant_paye = facture.montant_paye;
          this.factureCourante.reste_a_payer = facture.reste_a_payer;
          this.factureCourante.statut = facture.statut;
        }
        return;
      }

      try {
        const reponse = await factureApi.enregistrerPaiement(idFacture, donnees);
        return reponse.data.data;
      } catch (err) {
        this.erreur = err.response?.data?.erreur?.message || "Échec d'enregistrement du paiement.";
        throw new Error(this.erreur);
      }
    },

    // ACTION PAIEMENT 2 : LIRE L'HISTORIQUE CHRONOLOGIQUE
    async chargerPaiements(idFacture) {
      this.erreur = null;
      if (this.modeDemo) {
        this.paiementsCourants = []; // Vide par défaut en démo
        return;
      }
      try {
        const reponse = await factureApi.getHistoriquePaiements(idFacture);
        this.paiementsCourants = reponse.data.data;
      } catch (err) {
        this.erreur = err.response?.data?.erreur?.message || "Impossible de lire l'historique des règlements.";
      }
    }
});
