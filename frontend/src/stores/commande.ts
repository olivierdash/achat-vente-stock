import { defineStore } from 'pinia'
import { commandeApi, type BonCommande } from '@/api/commande'
import donneesDemo from '@/mocks/commande.json'

interface EtatCommande {
  bonsCommande: BonCommande[]
  bonCourant: BonCommande | null
  chargement: boolean
  erreur: string | null
  modeDemo: boolean
}

export const useCommandeStore = defineStore('commande', {
  state: (): EtatCommande => ({
    bonsCommande: donneesDemo.bons_commande as BonCommande[],
    bonCourant: null,
    chargement: false,
    erreur: null,
    modeDemo: true,
  }),
  actions: {
    async chargerBonsCommande() {
      this.chargement = true; this.erreur = null
      try {
        this.bonsCommande = await commandeApi.lister()
        this.modeDemo = false
      } catch (erreur: any) {
        this.bonsCommande = donneesDemo.bons_commande as BonCommande[]
        this.modeDemo = true
        this.erreur = erreur.message || 'Impossible de charger les bons de commande. Mode démo activé.'
      } finally { this.chargement = false }
    },
    async chargerBon(id: number) {
      this.chargement = true; this.erreur = null
      try { this.bonCourant = await commandeApi.obtenir(id); this.modeDemo = false }
      catch (erreur: any) {
        this.bonCourant = (donneesDemo.bons_commande as BonCommande[]).find((bon) => bon.id_bc === id) || null
        this.erreur = erreur.message || 'Bon de commande introuvable.'
      } finally { this.chargement = false }
    },
    async creerBon(idDemande: number) {
      const resultat = await commandeApi.creer(idDemande)
      await this.chargerBonsCommande()
      return resultat.id_bc
    },
  },
})
