import { defineStore } from 'pinia'
import { connecter as apiConnecter, moi as apiMoi } from '@/api/socle'
import type { Utilisateur } from '@/api/socle'

const CLE_TOKEN = 'auth_token'
const CLE_USER  = 'auth_utilisateur'

interface StateAuth {
  token: string | null
  utilisateur: Utilisateur | null
}

export const useAuthStore = defineStore('auth', {
  state: (): StateAuth => ({
    token: localStorage.getItem(CLE_TOKEN) || null,
    utilisateur: JSON.parse(localStorage.getItem(CLE_USER) || 'null')
  }),
  getters: {
    estConnecte: (state): boolean => !!state.token,
    role: (state): string | null => state.utilisateur?.role || null
  },
  actions: {
    async connecter(email: string, motDePasse: string) {
      const data = await apiConnecter(email, motDePasse)
      this.token = data.jeton
      this.utilisateur = data.utilisateur
      localStorage.setItem(CLE_TOKEN, data.jeton)
      localStorage.setItem(CLE_USER, JSON.stringify(data.utilisateur))
    },
    async rafraichirUtilisateur() {
      if (!this.token) return
      this.utilisateur = await apiMoi()
      localStorage.setItem(CLE_USER, JSON.stringify(this.utilisateur))
    },
    deconnecter() {
      this.token = null
      this.utilisateur = null
      localStorage.removeItem(CLE_TOKEN)
      localStorage.removeItem(CLE_USER)
    }
  }
})