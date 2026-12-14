import http from '@/api/http'

export type TypeReclamation = 'DETERIORATION' | 'MAUVAISE_QUALITE' | 'AUTRE'
export type StatutReclamation = 'OUVERTE' | 'EN_COURS' | 'RESOLUE' | 'REJETEE'

export interface Reclamation {
  id_reclamation: number
  id_bc: number
  reference_bc: string
  id_bc_ligne: number
  produit_nom: string
  unite: string
  type: TypeReclamation
  commentaire: string
  quantite_concernee: string | null
  statut: StatutReclamation
  id_auteur: number
  auteur_nom: string
  date_creation: string
  resolution: string | null
  date_resolution: string | null
}

export const reclamationApi = {
  lister(): Promise<Reclamation[]> {
    return http.get('/reclamations') as unknown as Promise<Reclamation[]>
  },

  creer(payload: {
    id_bc_ligne: number
    type: TypeReclamation
    commentaire: string
    quantite: string | null
  }): Promise<{ id_reclamation: number }> {
    return http.post('/reclamations', payload) as unknown as Promise<{ id_reclamation: number }>
  },

  changerStatut(
    id: number,
    statut: StatutReclamation,
    resolution: string | null
  ): Promise<{ id_reclamation: number; statut: StatutReclamation }> {
    return http.patch(`/reclamations/${id}`, { statut, resolution }) as unknown as Promise<{
      id_reclamation: number
      statut: StatutReclamation
    }>
  }
}
