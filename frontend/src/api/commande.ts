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

export type StatutRetour = 'PROPOSE' | 'ACCEPTE' | 'CLOTURE' | 'REFUSE'
export type MotifRetour = 'SURPLUS' | 'QUALITE' | 'AUTRE'
export type DecisionRetard = 'RELANCER' | 'A_NOS_FRAIS' | 'GARDER' | 'REBUT'

export interface BonRetour {
  id_retour: number
  reference: string
  id_br_ligne: number
  id_fournisseur: number
  fournisseur_nom: string
  produit_nom: string
  unite: string
  quantite: string
  motif: MotifRetour
  statut: StatutRetour
  date_creation: string
  date_limite: string
  date_enlevement_prevue: string | null
  commentaire: string | null
  en_retard: boolean
  surplus?: { statut: string; id_demande_achat: number; reference_demande: string } | null
}

export interface LivraisonPayload {
  id_bc: number
  reference_fournisseur: string
  date_livraison: string
  lignes: { id_bc_ligne: number; quantite_annoncee: string }[]
}

export const commandeApi = {
  // Bons de commande
  listerBonsCommande: (statut?: string): Promise<BonCommande[]> =>
    http.get('/bons-commande', { params: statut ? { statut } : {} }) as Promise<BonCommande[]>,

  obtenirBonCommande: (id: number): Promise<BonCommande> =>
    http.get(`/bons-commande/${id}`) as Promise<BonCommande>,

  creerBonCommande: (idDemandeAchat: number): Promise<{ id_bc: number }> =>
    http.post('/bons-commande', { id_demande_achat: idDemandeAchat }) as Promise<{ id_bc: number }>,

  // Bons de livraison
  creerLivraison: (payload: LivraisonPayload): Promise<{ id_bl: number }> =>
    http.post('/bons-livraison', payload) as Promise<{ id_bl: number }>,

  // Bons de retour
  listerBonsRetour: (statut?: string): Promise<BonRetour[]> =>
    http.get('/bons-retour', { params: statut ? { statut } : {} }) as Promise<BonRetour[]>,

  obtenirBonRetour: (id: number): Promise<BonRetour> =>
    http.get(`/bons-retour/${id}`) as Promise<BonRetour>,

  accepterRetour: (id: number, dateEnlevementPrevue: string): Promise<unknown> =>
    http.post(`/bons-retour/${id}/accepter`, { date_enlevement_prevue: dateEnlevementPrevue }),

  confirmerEnlevement: (id: number): Promise<unknown> =>
    http.post(`/bons-retour/${id}/confirmer-enlevement`, {}),

  garderSurplus: (id: number): Promise<unknown> =>
    http.post(`/bons-retour/${id}/garder`, {}),

  deciderRetour: (
    id: number,
    decision: DecisionRetard,
    commentaire: string | null,
    nouvelleDate: string | null,
  ): Promise<unknown> =>
    http.post(`/bons-retour/${id}/decider`, {
      decision,
      commentaire,
      nouvelle_date: nouvelleDate,
    }),
}