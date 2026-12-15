<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Gestion des Utilisateurs</h1>
      <button @click="ouvrirFormulaire()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow">
        + Nouvel utilisateur
      </button>
    </div>

    <p v-if="erreurChargement" class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm">
      {{ erreurChargement }}
    </p>

    <p v-if="messageSucces" class="mb-4 p-3 rounded bg-green-50 text-green-700 text-sm">
      {{ messageSucces }}
    </p>

    <div class="bg-white shadow rounded-lg overflow-hidden">
      <TableauDonnees :colonnes="colonnes" :lignes="utilisateurs" :chargement="chargementListe"
        cle-ligne="id_utilisateur" vide-message="Aucun utilisateur trouvé.">
        <template #cellule-id_role="{ ligne }">
          <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
            {{ utilisateurDe(ligne).role || utilisateurDe(ligne).id_role }}
          </span>
        </template>

        <template #cellule-actif="{ valeur }">
          <span :class="valeur ? 'text-green-600' : 'text-red-600'">
            {{ valeur ? 'Actif' : 'Inactif' }}
          </span>
        </template>

        <template #cellule-actions="{ ligne }">
          <button @click="ouvrirFormulaire(utilisateurDe(ligne))" class="text-indigo-600 hover:text-indigo-900 mr-4">
            Modifier
          </button>
          <button
            v-if="utilisateurDe(ligne).actif && utilisateurDe(ligne).id_utilisateur !== auth.utilisateur?.id_utilisateur"
            @click="desactiver(utilisateurDe(ligne).id_utilisateur)" class="text-red-600 hover:text-red-900"
            :disabled="desactivationEnCours === utilisateurDe(ligne).id_utilisateur">
            {{ desactivationEnCours === utilisateurDe(ligne).id_utilisateur ? 'Désactivation...' : 'Désactiver' }}
          </button>
        </template>
      </TableauDonnees>
    </div>

    <!-- Modal Formulaire -->
    <div v-if="modalOuverte" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
      @click.self="fermerFormulaire">
      <div class="bg-white rounded-lg p-6 w-full max-w-md">
        <h2 class="text-xl font-bold mb-4">
          {{ form.id ? 'Modifier' : 'Créer' }} un utilisateur
        </h2>

        <p v-if="erreurSauvegarde" class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm">
          {{ erreurSauvegarde }}
        </p>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Nom</label>
          <input v-model="form.nom" type="text" class="w-full border border-gray-300 rounded-md p-2"
            :disabled="enregistrement" />
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
          <input v-model="form.email" type="email" class="w-full border border-gray-300 rounded-md p-2"
            :disabled="enregistrement" />
        </div>

        <div v-if="!form.id" class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Mot de passe</label>
          <input v-model="form.mot_de_passe" type="password" class="w-full border border-gray-300 rounded-md p-2"
            :disabled="enregistrement" />
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Rôle</label>
          <select v-model.number="form.id_role" class="w-full border border-gray-300 rounded-md p-2"
            :disabled="enregistrement">
            <option :value="1">Employé</option>
            <option :value="2">Achat</option>
            <option :value="3">Finance</option>
            <option :value="4">DG</option>
            <option :value="5">Magasinier</option>
          </select>
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">ID Département</label>
          <input v-model.number="form.id_departement" type="number" min="1"
            class="w-full border border-gray-300 rounded-md p-2" :disabled="enregistrement" />
        </div>

        <div class="flex justify-end gap-2 mt-6">
          <button type="button" @click="fermerFormulaire"
            class="px-4 py-2 border rounded text-gray-600 hover:bg-gray-50" :disabled="enregistrement">
            Annuler
          </button>
          <button type="button" @click="sauvegarder" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700"
            :disabled="enregistrement">
            {{ enregistrement ? 'Enregistrement...' : 'Enregistrer' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import TableauDonnees from '@/components/common/TableauDonnees.vue'
import {
  getUtilisateurs,
  creerUtilisateur,
  modifierUtilisateur,
  desactiverUtilisateur
} from '@/api/socle'
import { useAuthStore } from '@/stores/auth'

type Utilisateur = {
  id_utilisateur: number
  nom: string
  email: string
  id_role: number
  role?: string
  id_departement: number
  actif: boolean
}

type UtilisateurForm = {
  id: number | null
  nom: string
  email: string
  mot_de_passe: string
  id_role: number
  id_departement: number
}

const auth = useAuthStore()

const utilisateurs = ref<Utilisateur[]>([])
const chargementListe = ref(false)
const erreurChargement = ref('')
const messageSucces = ref('')
const utilisateurDe = (l: unknown): Utilisateur => l as Utilisateur
const modalOuverte = ref(false)
const enregistrement = ref(false)
const erreurSauvegarde = ref('')
const desactivationEnCours = ref<number | null>(null)

const form = ref<UtilisateurForm>({
  id: null,
  nom: '',
  email: '',
  mot_de_passe: '',
  id_role: 1,
  id_departement: 2
})

const colonnes = [
  { cle: 'nom', libelle: 'Nom', triable: true },
  { cle: 'email', libelle: 'Email', triable: true },
  { cle: 'id_role', libelle: 'Rôle' },
  { cle: 'actif', libelle: 'Statut' },
  { cle: 'actions', libelle: 'Actions' }
]

const charger = async () => {
  chargementListe.value = true
  erreurChargement.value = ''
  try {
    const res: any = await getUtilisateurs()
    utilisateurs.value = res
  } catch (e: any) {
    erreurChargement.value = e?.message ?? 'Erreur lors du chargement des utilisateurs.'
  } finally {
    chargementListe.value = false
  }
}

const ouvrirFormulaire = (u: Utilisateur | null = null) => {
  erreurSauvegarde.value = ''
  messageSucces.value = ''
  if (u) {
    form.value = {
      id: u.id_utilisateur,
      nom: u.nom,
      email: u.email,
      mot_de_passe: '',
      id_role: u.id_role,
      id_departement: u.id_departement
    }
  } else {
    form.value = {
      id: null,
      nom: '',
      email: '',
      mot_de_passe: '',
      id_role: 1,
      id_departement: 2
    }
  }
  modalOuverte.value = true
}

const fermerFormulaire = () => {
  if (enregistrement.value) return
  modalOuverte.value = false
}

const sauvegarder = async () => {
  if (!form.value.nom.trim() || !form.value.email.trim()) {
    erreurSauvegarde.value = 'Le nom et l’email sont obligatoires.'
    return
  }
  if (!form.value.id && !form.value.mot_de_passe.trim()) {
    erreurSauvegarde.value = 'Le mot de passe est obligatoire à la création.'
    return
  }
  if (!form.value.id_role || form.value.id_role <= 0) {
    erreurSauvegarde.value = 'Le rôle est obligatoire.'
    return
  }
  if (!form.value.id_departement || form.value.id_departement <= 0) {
    erreurSauvegarde.value = 'Le département est obligatoire.'
    return
  }

  enregistrement.value = true
  erreurSauvegarde.value = ''
  messageSucces.value = ''

  try {
    const payload: Partial<UtilisateurForm> = {
      nom: form.value.nom.trim(),
      email: form.value.email.trim(),
      id_role: form.value.id_role,
      id_departement: form.value.id_departement
    }
    if (!form.value.id || form.value.mot_de_passe.trim()) {
      payload.mot_de_passe = form.value.mot_de_passe.trim()
    }

    if (form.value.id) {
      await modifierUtilisateur(form.value.id, payload)
      messageSucces.value = `Utilisateur « ${payload.nom} » modifié.`
    } else {
      await creerUtilisateur(payload)
      messageSucces.value = `Utilisateur « ${payload.nom} » créé.`
    }

    modalOuverte.value = false
    await charger()
    setTimeout(() => {
      messageSucces.value = ''
    }, 4000)
  } catch (e: any) {
    erreurSauvegarde.value = e?.message ?? 'Erreur lors de la sauvegarde.'
  } finally {
    enregistrement.value = false
  }
}

const desactiver = async (id: number) => {
  if (!window.confirm('Désactiver cet utilisateur ?')) return
  desactivationEnCours.value = id
  erreurChargement.value = ''
  messageSucces.value = ''
  try {
    await desactiverUtilisateur(id)
    messageSucces.value = 'Utilisateur désactivé.'
    await charger()
    setTimeout(() => {
      messageSucces.value = ''
    }, 4000)
  } catch (e: any) {
    erreurChargement.value = e?.message ?? 'Erreur lors de la désactivation.'
  } finally {
    desactivationEnCours.value = null
  }
}

onMounted(() => charger())
</script>