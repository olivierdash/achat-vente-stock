import { defineStore } from 'pinia'
import {
  stockApi,
  type FiltresMouvementsStock,
  type MouvementStock,
  type StockProduit
} from '@/api/stock'
import mock from '@/mocks/stock.json'

const UTILISER_MOCK = false

function messageErreur(erreur: unknown, messageParDefaut: string): string {
  if (
    typeof erreur === 'object'
    && erreur !== null
    && 'message' in erreur
    && typeof erreur.message === 'string'
  ) {
    return erreur.message
  }

  return messageParDefaut
}

interface StockState {
  stocks: StockProduit[]
  produitCourant: StockProduit | null
  mouvements: MouvementStock[]
  chargement: boolean
  erreur: string | null
}

export const useStockStore = defineStore('stock', {
  state: (): StockState => ({
    stocks: [],
    produitCourant: null,
    mouvements: [],
    chargement: false,
    erreur: null
  }),

  actions: {
    async chargerStocks(): Promise<void> {
      this.chargement = true
      this.erreur = null

      try {
        this.stocks = UTILISER_MOCK
          ? mock.stocks
          : await stockApi.lister()
      } catch (erreur: unknown) {
        this.erreur = messageErreur(erreur, 'Impossible de charger le stock.')
      } finally {
        this.chargement = false
      }
    },

    async chargerProduit(
      idProduit: number,
      filtres: Omit<FiltresMouvementsStock, 'id_produit'> = {}
    ): Promise<void> {
      this.chargement = true
      this.erreur = null

      try {
        const [produit, mouvements] = UTILISER_MOCK
          ? [
              mock.stocks.find((stock) => stock.id_produit === idProduit) ?? null,
              mock.mouvements.filter((mouvement) =>
                mouvement.id_produit === idProduit
                && (!filtres.date_debut || mouvement.date_mouvement.slice(0, 10) >= filtres.date_debut)
                && (!filtres.date_fin || mouvement.date_mouvement.slice(0, 10) <= filtres.date_fin)
              )
            ]
          : await Promise.all([
              stockApi.voir(idProduit),
              stockApi.mouvements({ ...filtres, id_produit: idProduit })
            ])

        this.produitCourant = produit
        this.mouvements = mouvements ?? []
      } catch (erreur: unknown) {
        this.produitCourant = null
        this.mouvements = []
        this.erreur = messageErreur(erreur, 'Impossible de charger le détail du stock.')
      } finally {
        this.chargement = false
      }
    }
  }
})
