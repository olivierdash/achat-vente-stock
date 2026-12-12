import http from '@/api/http'

export interface Reservation {
  id_reservation: number
  id_produit: number
  quantite: string
  id_demandeur: number
  id_departement: number
  motif: string | null
  statut: 'ACTIVE' | 'CONSOMMEE' | 'LIBEREE'
  date_creation: string
  date_sortie: string | null
  code_produit: string
  nom_produit: string
  unite: string
  nom_demandeur: string
  nom_departement: string
}

export interface NouvelleReservation {
  id_produit: number
  quantite: string
  motif?: string
}

export interface ReservationCreee {
  id_reservation: number
}

export const reservationApi = {
  lister(): Promise<Reservation[]> {
    return http.get('/reservations') as unknown as Promise<Reservation[]>
  },

  creer(reservation: NouvelleReservation): Promise<ReservationCreee> {
    return http.post('/reservations', reservation) as unknown as Promise<ReservationCreee>
  },

  liberer(idReservation: number): Promise<{ message: string }> {
    return http.post(`/reservations/${idReservation}/liberer`) as unknown as Promise<{ message: string }>
  },

  consommer(idReservation: number): Promise<{ message: string }> {
    return http.post(`/reservations/${idReservation}/consommer`) as unknown as Promise<{ message: string }>
  }
}
