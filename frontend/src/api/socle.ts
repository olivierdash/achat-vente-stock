import http from './http'

export interface Utilisateur {
  id_utilisateur: number
  nom: string
  email: string
  role: string
  id_departement: number
}

export interface ReponseConnexion {
  jeton: string
  utilisateur: Utilisateur
}

export function connecter(email: string, motDePasse: string): Promise<ReponseConnexion> {
  return http.post('/auth/connexion', { email, mot_de_passe: motDePasse })
}

export function moi(): Promise<Utilisateur> {
  return http.get('/auth/moi')
}