import { defineStore } from 'pinia'
import { ref } from 'vue'
import { commandeApi, type BonCommande } from '@/api/commande'
import mock from '@/mocks/commande.json'

const UTILISER_MOCK = false // passer à true tant que l'API n'est pas branchée

export const useCommandeStore = defineStore('commande', () => {
  const bonsCommande = ref<BonCommande[]>([])
  const bonCourant = ref<BonCommande | null>(null)
  const chargement = ref(false)
  const erreur = ref<string | null>(null)

  async function charger(statut?: string) {
    chargement.value = true
    erreur.value = null
    try {
      bonsCommande.value = UTILISER_MOCK
        ? (mock.bons_commande as BonCommande[])
        : await commandeApi.listerBonsCommande(statut)
    } catch (e: any) {
      erreur.value = e?.message ?? 'Erreur de chargement'
    } finally {
      chargement.value = false
    }
  }

  async function chargerDetail(id: number) {
    chargement.value = true
    erreur.value = null
    try {
      bonCourant.value = UTILISER_MOCK
        ? ((mock.bons_commande as BonCommande[]).find((b) => b.id_bc === id) ?? null)
        : await commandeApi.obtenirBonCommande(id)
    } catch (e: any) {
      erreur.value = e?.message ?? 'Erreur de chargement'
    } finally {
      chargement.value = false
    }
  }

  async function creer(idDemandeAchat: number): Promise<number> {
    const r = await commandeApi.creerBonCommande(idDemandeAchat)
    return r.id_bc
  }

  return { bonsCommande, bonCourant, chargement, erreur, charger, chargerDetail, creer }
})