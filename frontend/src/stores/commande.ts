import { defineStore } from 'pinia'
import { ref } from 'vue'
import {
  commandeApi,
  type BonCommande,
  type BonLivraison,
  type BonReception,
  type BonRetour,
  type DecisionReliquat,
  type DecisionRetard,
  type LivraisonPayload,
  type ReceptionPayload,
  type Reliquat,
} from '@/api/commande'
import mock from '@/mocks/commande.json'

const UTILISER_MOCK = false // passer à true tant que l'API n'est pas branchée (bons de commande seulement)

export const useCommandeStore = defineStore('commande', () => {
  const bonsCommande = ref<BonCommande[]>([])
  const bonCourant = ref<BonCommande | null>(null)
  const bonsRetour = ref<BonRetour[]>([])
  const retourCourant = ref<BonRetour | null>(null)
  const livraisons = ref<BonLivraison[]>([])
  const livraisonCourante = ref<BonLivraison | null>(null)
  const receptionCourante = ref<BonReception | null>(null)
  const reliquats = ref<Reliquat[]>([])
  const chargement = ref(false)
  const erreur = ref<string | null>(null)

  // ---------- Bons de commande ----------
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

  // ---------- Bons de livraison ----------
  async function creerLivraison(payload: LivraisonPayload): Promise<number | null> {
    erreur.value = null
    try {
      const r = await commandeApi.creerLivraison(payload)
      return r.id_bl
    } catch (e: any) {
      erreur.value = e?.message ?? 'Enregistrement impossible'
      return null
    }
  }

  async function chargerLivraisons() {
    erreur.value = null
    try {
      livraisons.value = await commandeApi.listerLivraisons()
    } catch (e: any) {
      erreur.value = e?.message ?? 'Erreur de chargement'
    }
  }

  async function chargerLivraison(id: number) {
    erreur.value = null
    try {
      livraisonCourante.value = await commandeApi.obtenirLivraison(id)
    } catch (e: any) {
      erreur.value = e?.message ?? 'Erreur de chargement'
    }
  }

  // ---------- Bons de réception ----------
  async function chargerReception(id: number) {
    erreur.value = null
    try {
      receptionCourante.value = await commandeApi.obtenirReception(id)
    } catch (e: any) {
      erreur.value = e?.message ?? 'Erreur de chargement'
    }
  }

  async function creerReception(payload: ReceptionPayload): Promise<number | null> {
    erreur.value = null
    try {
      const r = await commandeApi.creerReception(payload)
      await chargerReception(r.id_br)
      return r.id_br
    } catch (e: any) {
      erreur.value = e?.message ?? 'Enregistrement impossible'
      return null
    }
  }

  async function validerReception(id: number): Promise<boolean> {
    erreur.value = null
    try {
      await commandeApi.validerReception(id)
    } catch (e: any) {
      erreur.value = e?.message ?? 'Validation impossible'
      return false
    }
    await chargerReception(id)
    return true
  }

  // ---------- Bons de retour ----------
  async function chargerRetours(statut?: string) {
    chargement.value = true
    erreur.value = null
    try {
      bonsRetour.value = await commandeApi.listerBonsRetour(statut)
    } catch (e: any) {
      erreur.value = e?.message ?? 'Erreur de chargement'
    } finally {
      chargement.value = false
    }
  }

  async function chargerRetour(id: number) {
    chargement.value = true
    erreur.value = null
    try {
      retourCourant.value = await commandeApi.obtenirBonRetour(id)
    } catch (e: any) {
      erreur.value = e?.message ?? 'Erreur de chargement'
    } finally {
      chargement.value = false
    }
  }

  async function agirSurRetour(id: number, action: () => Promise<unknown>): Promise<boolean> {
    erreur.value = null
    try {
      await action()
    } catch (e: any) {
      erreur.value = e?.message ?? 'Action impossible'
      return false
    }
    await chargerRetour(id)
    return true
  }

  const accepterRetour = (id: number, date: string) =>
    agirSurRetour(id, () => commandeApi.accepterRetour(id, date))

  const confirmerEnlevement = (id: number) =>
    agirSurRetour(id, () => commandeApi.confirmerEnlevement(id))

  const garderSurplus = (id: number) =>
    agirSurRetour(id, () => commandeApi.garderSurplus(id))

  const deciderRetour = (
    id: number,
    decision: DecisionRetard,
    commentaire: string | null,
    nouvelleDate: string | null,
  ) => agirSurRetour(id, () => commandeApi.deciderRetour(id, decision, commentaire, nouvelleDate))

  // ---------- Reliquats ----------
  async function chargerReliquats(enRetard = false) {
    chargement.value = true
    erreur.value = null
    try {
      reliquats.value = await commandeApi.listerReliquats(enRetard)
    } catch (e: any) {
      erreur.value = e?.message ?? 'Erreur de chargement'
    } finally {
      chargement.value = false
    }
  }

  async function deciderReliquat(
    idBcLigne: number,
    decision: DecisionReliquat,
    commentaire: string | null,
    nouvelleDate: string | null,
    enRetard = false,
  ): Promise<boolean> {
    erreur.value = null
    try {
      await commandeApi.deciderReliquat(idBcLigne, decision, commentaire, nouvelleDate)
    } catch (e: any) {
      erreur.value = e?.message ?? 'Décision impossible'
      return false
    }
    await chargerReliquats(enRetard)
    return true
  }

  return {
    bonsCommande, bonCourant, bonsRetour, retourCourant,
    livraisons, livraisonCourante, receptionCourante, reliquats,
    chargement, erreur,
    charger, chargerDetail, creer,
    creerLivraison, chargerLivraisons, chargerLivraison,
    chargerReception, creerReception, validerReception,
    chargerRetours, chargerRetour, accepterRetour, confirmerEnlevement, garderSurplus, deciderRetour,
    chargerReliquats, deciderReliquat,
  }
})