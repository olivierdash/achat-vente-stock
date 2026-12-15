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
export type DecisionReliquat = 'RELANCER' | 'ANNULER_RESTE' | 'COMMANDER_AILLEURS'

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

export interface Reliquat {
  id_bc_ligne: number
  id_bc: number
  reference_bc: string
  produit_nom: string
  unite: string
  fournisseur_nom: string
  quantite_commandee: string
  quantite_acceptee_cumulee: string
  reliquat: string
  prix_unitaire: string
  budget_a_liberer: string
  date_promise: string
  en_retard: boolean
  partiel: boolean
  nb_relances: number
  max_relances: number
  relances_restantes: number
}

export interface LivraisonPayload {
  id_bc: number
  reference_fournisseur: string
  date_livraison: string
  lignes: { id_bc_ligne: number; quantite_annoncee: string }[]
}

export interface LivraisonLigne {
  id_bl_ligne: number
  id_bc_ligne: number
  quantite_annoncee: string
  produit_nom: string
  unite: string
}

export interface BonLivraison {
  id_bl: number
  id_bc: number
  reference_fournisseur: string
  date_livraison: string
  reference_bc: string
  fournisseur_nom?: string
  id_br?: number | null
  lignes?: LivraisonLigne[]
}

export interface SaisieReception {
  quantite_recue: string
  quantite_acceptee: string
  quantite_quarantaine: string
  quantite_refusee_qualite: string
  quantite_refusee_surplus: string
  date_peremption: string
}

export interface ReceptionLigne extends SaisieReception {
  id_br_ligne: number
  id_bc_ligne: number
  produit_nom: string
  unite: string
  quantite_commandee: string
  quantite_acceptee_cumulee: string
}

export interface BonReception {
  id_br: number
  reference: string
  id_bl: number
  statut: 'BROUILLON' | 'VALIDE'
  reference_bl: string
  reference_bc: string
  lignes: ReceptionLigne[]
}

export interface ReceptionPayload {
  id_bl: number
  lignes: (SaisieReception & { id_bc_ligne: number })[]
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

  listerLivraisons: (): Promise<BonLivraison[]> =>
    http.get('/bons-livraison') as Promise<BonLivraison[]>,

  obtenirLivraison: (id: number): Promise<BonLivraison> =>
    http.get(`/bons-livraison/${id}`) as Promise<BonLivraison>,

  // Bons de réception
  creerReception: (payload: ReceptionPayload): Promise<{ id_br: number }> =>
    http.post('/bons-reception', payload) as Promise<{ id_br: number }>,

  obtenirReception: (id: number): Promise<BonReception> =>
    http.get(`/bons-reception/${id}`) as Promise<BonReception>,

  validerReception: (id: number): Promise<unknown> =>
    http.post(`/bons-reception/${id}/valider`, {}),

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

  // Reliquats
  listerReliquats: (enRetard = false): Promise<Reliquat[]> =>
    http.get('/reliquats', { params: enRetard ? { en_retard: 1 } : {} }) as Promise<Reliquat[]>,

  deciderReliquat: (
    idBcLigne: number,
    decision: DecisionReliquat,
    commentaire: string | null,
    nouvelleDate: string | null,
  ): Promise<unknown> =>
    http.post(`/reliquats/${idBcLigne}/decision`, {
      decision,
      commentaire,
      nouvelle_date: nouvelleDate,
    }),
}