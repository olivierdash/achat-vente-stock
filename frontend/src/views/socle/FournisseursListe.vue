<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Fournisseurs</h1>
      <button
        @click="ouvrirFormulaire()"
        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow"
      >
        + Nouveau fournisseur
      </button>
    </div>

    <p v-if="erreurChargement" class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm">
      {{ erreurChargement }}
    </p>

    <p v-if="messageSucces" class="mb-4 p-3 rounded bg-green-50 text-green-700 text-sm">
      {{ messageSucces }}
    </p>

    <div class="bg-white shadow rounded-lg overflow-hidden">
      <TableauDonnees
        :colonnes="colonnes"
        :lignes="fournisseurs"
        :chargement="chargementListe"
        cle-ligne="id_fournisseur"
        vide-message="Aucun fournisseur trouvé."
      >
        <template #cellule-actions="{ ligne }">
          <button
            @click="ouvrirFormulaire(ligne as Fournisseur)"
            class="text-indigo-600 hover:text-indigo-900"
          >
            Modifier
          </button>
        </template>
      </TableauDonnees>
    </div>

    <!-- Modal Formulaire -->
    <div
      v-if="modalOuverte"
      class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
      @click.self="fermerFormulaire"
    >
      <div class="bg-white rounded-lg p-6 w-full max-w-md">
        <h2 class="text-xl font-bold mb-4">
          {{ form.id ? 'Modifier' : 'Créer' }} un fournisseur
        </h2>

        <p v-if="erreurSauvegarde" class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm">
          {{ erreurSauvegarde }}
        </p>

        <div class="mb-4">
          <label class="block text-sm mb-1">Nom</label>
          <input
            v-model="form.nom"
            type="text"
            class="w-full border p-2 rounded"
            :disabled="enregistrement"
          />
        </div>

        <div class="mb-4">
          <label class="block text-sm mb-1">Délai de retour (jours)</label>
          <input
            v-model.number="form.delai_retour_jours"
            type="number"
            min="1"
            class="w-full border p-2 rounded"
            :disabled="enregistrement"
          />
        </div>

        <div class="flex justify-end gap-2 mt-6">
          <button
            type="button"
            @click="fermerFormulaire"
            class="px-4 py-2 border rounded"
            :disabled="enregistrement"
          >
            Annuler
          </button>
          <button
            type="button"
            @click="sauvegarder"
            class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700"
            :disabled="enregistrement"
          >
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
import { getFournisseurs, creerFournisseur, modifierFournisseur } from '@/api/socle'

type Fournisseur = {
  id_fournisseur: number
  nom: string
  delai_retour_jours: number
}

type FournisseurForm = {
  id: number | null
  nom: string
  delai_retour_jours: number
}

const DELAI_RETOUR_DEFAUT = 15

const fournisseurs = ref<Fournisseur[]>([])
const chargementListe = ref(false)
const erreurChargement = ref('')
const messageSucces = ref('')

const modalOuverte = ref(false)
const enregistrement = ref(false)
const erreurSauvegarde = ref('')

const form = ref<FournisseurForm>({
  id: null,
  nom: '',
  delai_retour_jours: DELAI_RETOUR_DEFAUT
})

const colonnes = [
  { cle: 'nom', libelle: 'Nom', triable: true },
  { cle: 'delai_retour_jours', libelle: 'Délai Retour (j)', triable: true },
  { cle: 'actions', libelle: 'Actions' }
]

const charger = async () => {
  chargementListe.value = true
  erreurChargement.value = ''
  try {
    const res: any = await getFournisseurs()
    fournisseurs.value = res
  } catch (e: any) {
    erreurChargement.value = e?.message ?? 'Erreur lors du chargement des fournisseurs.'
  } finally {
    chargementListe.value = false
  }
}

const ouvrirFormulaire = (f: Fournisseur | null = null) => {
  erreurSauvegarde.value = ''
  messageSucces.value = ''
  if (f) {
    form.value = {
      id: f.id_fournisseur,
      nom: f.nom,
      delai_retour_jours: f.delai_retour_jours
    }
  } else {
    form.value = {
      id: null,
      nom: '',
      delai_retour_jours: DELAI_RETOUR_DEFAUT
    }
  }
  modalOuverte.value = true
}

const fermerFormulaire = () => {
  if (enregistrement.value) return
  modalOuverte.value = false
}

const sauvegarder = async () => {
  if (!form.value.nom.trim()) {
    erreurSauvegarde.value = 'Le nom est obligatoire.'
    return
  }
  if (!form.value.delai_retour_jours || form.value.delai_retour_jours <= 0) {
    erreurSauvegarde.value = 'Le délai de retour doit être supérieur à 0.'
    return
  }

  enregistrement.value = true
  erreurSauvegarde.value = ''
  messageSucces.value = ''

  try {
    const payload = {
      nom: form.value.nom.trim(),
      delai_retour_jours: form.value.delai_retour_jours
    }

    if (form.value.id) {
      await modifierFournisseur(form.value.id, payload)
      messageSucces.value = `Fournisseur « ${payload.nom} » modifié.`
    } else {
      await creerFournisseur(payload)
      messageSucces.value = `Fournisseur « ${payload.nom} » créé.`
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

onMounted(() => charger())
</script>