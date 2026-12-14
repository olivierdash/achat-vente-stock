<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Catégories de Produits</h1>
      <button
        @click="ouvrirFormulaire()"
        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow"
      >
        + Nouvelle catégorie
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
        :lignes="categories"
        :chargement="chargementListe"
        cle-ligne="id_categorie"
        vide-message="Aucune catégorie trouvée."
      >
        <template #cellule-actions="{ ligne }">
          <button
            @click="ouvrirFormulaire(ligne as Categorie)"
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
          {{ form.id ? 'Modifier' : 'Créer' }} une catégorie
        </h2>

        <p v-if="erreurSauvegarde" class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm">
          {{ erreurSauvegarde }}
        </p>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Nom</label>
          <input
            v-model="form.nom"
            type="text"
            class="w-full border border-gray-300 rounded-md p-2"
            :disabled="enregistrement"
          />
        </div>

        <div class="flex justify-end gap-2 mt-6">
          <button
            type="button"
            @click="fermerFormulaire"
            class="px-4 py-2 border rounded text-gray-600 hover:bg-gray-50"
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
import { getCategories, creerCategorie, modifierCategorie } from '@/api/socle'

type Categorie = {
  id_categorie: number
  nom: string
}

type CategorieForm = {
  id: number | null
  nom: string
}

const categories = ref<Categorie[]>([])
const chargementListe = ref(false)
const erreurChargement = ref('')
const messageSucces = ref('')

const modalOuverte = ref(false)
const enregistrement = ref(false)
const erreurSauvegarde = ref('')

const form = ref<CategorieForm>({
  id: null,
  nom: ''
})

const colonnes = [
  { cle: 'nom', libelle: 'Nom', triable: true },
  { cle: 'actions', libelle: 'Actions' }
]

const charger = async () => {
  chargementListe.value = true
  erreurChargement.value = ''
  try {
    const res: any = await getCategories()
    categories.value = res
  } catch (e: any) {
    erreurChargement.value = e?.message ?? 'Erreur lors du chargement des catégories.'
  } finally {
    chargementListe.value = false
  }
}

const ouvrirFormulaire = (c: Categorie | null = null) => {
  erreurSauvegarde.value = ''
  messageSucces.value = ''
  if (c) {
    form.value = { id: c.id_categorie, nom: c.nom }
  } else {
    form.value = { id: null, nom: '' }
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

  enregistrement.value = true
  erreurSauvegarde.value = ''
  messageSucces.value = ''

  try {
    const payload = { nom: form.value.nom.trim() }

    if (form.value.id) {
      await modifierCategorie(form.value.id, payload)
      messageSucces.value = `Catégorie « ${payload.nom} » modifiée.`
    } else {
      await creerCategorie(payload)
      messageSucces.value = `Catégorie « ${payload.nom} » créée.`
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