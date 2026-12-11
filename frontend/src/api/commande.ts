import http from './http'

export interface BonCommandeLigne {
  id_bc_ligne: number
  id_produit: number
  produit_code: string
  produit_nom: string
  unite: string
  quantite_commandee: string
  prix_unitaire: string
  quantite_acceptee_cumulee: string
  reliquat: string
  date_promise: string
  statut_ligne: 'OUVERTE' | 'CLOTUREE' | 'ANNULEE'
}

export interface BonCommande {
  id_bc: number
  reference: string
  id_demande_achat: number
  id_fournisseur: number
  fournisseur_nom: string
  reference_demande?: string
  date_emission: string
  delai_paiement_jours: number
  statut: 'EMIS' | 'PARTIELLEMENT_RECU' | 'RECU' | 'CLOTURE' | 'ANNULE'
  montant_total?: string
  lignes?: BonCommandeLigne[]
}

export const commandeApi = {
  listerBonsCommande: (statut?: string): Promise<BonCommande[]> =>
    http.get('/bons-commande', { params: statut ? { statut } : {} }) as Promise<BonCommande[]>,

  obtenirBonCommande: (id: number): Promise<BonCommande> =>
    http.get(`/bons-commande/${id}`) as Promise<BonCommande>,

  creerBonCommande: (idDemandeAchat: number): Promise<{ id_bc: number }> =>
    http.post('/bons-commande', { id_demande_achat: idDemandeAchat }) as Promise<{ id_bc: number }>,
}