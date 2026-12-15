import http from '@/api/http'

export interface StockProduit {
  id_produit: number
  code: string
  nom: string
  unite: string
  disponible: string
  reserve: string
  en_route: string
  quarantaine: string
  a_retourner: string
  utilisable: string
}

export interface MouvementStock {
  id_mouvement: number
  id_produit: number
  compteur_source: string | null
  compteur_cible: string | null
  quantite: string
  type_document: string
  id_document: number
  id_utilisateur: number
  date_mouvement: string
}

export interface FiltresMouvementsStock {
  id_produit?: number
  date_debut?: string
  date_fin?: string
}

export const stockApi = {
  lister(): Promise<StockProduit[]> {
    return http.get('/stock') as unknown as Promise<StockProduit[]>
  },

  voir(idProduit: number): Promise<StockProduit> {
    return http.get(`/stock/${idProduit}`) as unknown as Promise<StockProduit>
  },

  mouvements(filtres: FiltresMouvementsStock = {}): Promise<MouvementStock[]> {
    return http.get('/mouvements-stock', { params: filtres }) as unknown as Promise<MouvementStock[]>
  }
}
