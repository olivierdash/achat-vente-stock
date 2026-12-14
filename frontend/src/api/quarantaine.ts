import http from '@/api/http'

export type DecisionQuarantaine = 'REMIS_EN_STOCK' | 'RETOURNE' | 'REBUT'

export interface LotQuarantaine {
  id_lot: number
  id_br_ligne: number
  id_produit: number
  quantite: string
  date_entree: string
  date_limite: string
  id_escalade_vers: number | null
  statut: string
  produit_code: string
  produit_nom: string
  unite: string
  reference_br: string
  reference_bc: string
}

export const quarantaineApi = {
  lister(): Promise<LotQuarantaine[]> {
    return http.get('/quarantaine') as unknown as Promise<LotQuarantaine[]>
  },

  sortir(
    idLot: number,
    decision: DecisionQuarantaine,
    commentaire: string | null
  ): Promise<{ id_lot: number; statut: DecisionQuarantaine }> {
    return http.post(`/quarantaine/${idLot}/sortir`, { decision, commentaire }) as unknown as Promise<{
      id_lot: number
      statut: DecisionQuarantaine
    }>
  }
}
