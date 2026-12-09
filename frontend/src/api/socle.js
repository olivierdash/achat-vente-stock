import http from './http'

export function connecter(email, motDePasse) {
  return http.post('/auth/connexion', { email, mot_de_passe: motDePasse })
}

export function moi() {
  return http.get('/auth/moi')
}