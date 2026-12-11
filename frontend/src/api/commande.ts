import http from './http'

export interface BonCommande {
  id_bc: number
  reference: string
  id_demande_achat: number
  id_fournisseur: number
  delai_paiement_jours: number
  statut: string
  lignes?: BonCommandeLigne[]
}

export interface BonCommandeLigne {
  id_bc_ligne: number
  id_produit: number
  quantite_commandee: string
  prix_unitaire: string
  quantite_acceptee_cumulee: string
  date_promise: string
  statut_ligne: string
}

export const commandeApi = {
  lister: () => http.get<BonCommande[]>('/bons-commande'),
  obtenir: (id: number) => http.get<BonCommande>(`/bons-commande/${id}`),
  creer: (idDemande: number) => http.post<{ id_bc: number }>('/bons-commande', { id_demande_achat: idDemande }),
}
