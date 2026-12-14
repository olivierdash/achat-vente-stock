<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Gestion des Départements</h1>
      <button
        @click="ouvrirFormulaire()"
        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow"
      >
        + Nouveau département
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
        :lignes="departements"
        :chargement="chargementListe"
        cle-ligne="id_departement"
        vide-message="Aucun département trouvé."
      >
        <template #cellule-actions="{ ligne }">
          <button
            @click="ouvrirFormulaire(ligne as Departement)"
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
          {{ form.id ? 'Modifier' : 'Créer' }} un département
        </h2>

        <p v-if="erreurSauvegarde" class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm">
          {{ erreurSauvegarde }}
        </p>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Titre</label>
          <input
            v-model="form.titre"
            type="text"
            class="w-full border-gray-300 rounded-md shadow-sm p-2 border focus:ring-blue-500 focus:border-blue-500"
            :disabled="enregistrement"
          />
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">
            ID Département Parent (optionnel)
          </label>
          <input
            v-model.number="form.id_departement_parent"
            type="number"
            class="w-full border-gray-300 rounded-md shadow-sm p-2 border"
            placeholder="Laisser vide si racine"
            :disabled="enregistrement"
          />
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">
            ID Manager (optionnel)
          </label>
          <input
            v-model.number="form.id_manager"
            type="number"
            class="w-full border-gray-300 rounded-md shadow-sm p-2 border"
            placeholder="ID de l'utilisateur"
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
import { getDepartements, creerDepartement, modifierDepartement } from '@/api/socle'

type Departement = {
  id_departement: number
  titre: string
  id_departement_parent: number | null
  id_manager: number | null
}

type DepartementForm = {
  id: number | null
  titre: string
  id_departement_parent: number | null
  id_manager: number | null
}

const departements = ref<Departement[]>([])
const chargementListe = ref(false)
const erreurChargement = ref('')
const messageSucces = ref('')

const modalOuverte = ref(false)
const enregistrement = ref(false)
const erreurSauvegarde = ref('')

const form = ref<DepartementForm>({
  id: null,
  titre: '',
  id_departement_parent: null,
  id_manager: null
})

const colonnes = [
  { cle: 'id_departement', libelle: 'ID', triable: true },
  { cle: 'titre', libelle: 'Titre', triable: true },
  {
    cle: 'id_departement_parent',
    libelle: 'Parent',
    format: (v: number | null) => v ?? '-'
  },
  {
    cle: 'id_manager',
    libelle: 'Manager (ID)',
    format: (v: number | null) => v ?? '-'
  },
  { cle: 'actions', libelle: 'Actions' }
]

const charger = async () => {
  chargementListe.value = true
  erreurChargement.value = ''
  try {
    const res: any = await getDepartements()
    departements.value = res
  } catch (e: any) {
    erreurChargement.value = e?.message ?? 'Erreur lors du chargement des départements.'
  } finally {
    chargementListe.value = false
  }
}

const ouvrirFormulaire = (dep: Departement | null = null) => {
  erreurSauvegarde.value = ''
  messageSucces.value = ''
  if (dep) {
    form.value = {
      id: dep.id_departement,
      titre: dep.titre,
      id_departement_parent: dep.id_departement_parent,
      id_manager: dep.id_manager
    }
  } else {
    form.value = {
      id: null,
      titre: '',
      id_departement_parent: null,
      id_manager: null
    }
  }
  modalOuverte.value = true
}

const fermerFormulaire = () => {
  if (enregistrement.value) return
  modalOuverte.value = false
}

const sauvegarder = async () => {
  if (!form.value.titre.trim()) {
    erreurSauvegarde.value = 'Le titre est obligatoire.'
    return
  }

  enregistrement.value = true
  erreurSauvegarde.value = ''
  messageSucces.value = ''

  try {
    const payload = {
      titre: form.value.titre.trim(),
      id_departement_parent: form.value.id_departement_parent || null,
      id_manager: form.value.id_manager || null
    }

    if (form.value.id) {
      await modifierDepartement(form.value.id, payload)
      messageSucces.value = `Département « ${payload.titre} » modifié.`
    } else {
      await creerDepartement(payload)
      messageSucces.value = `Département « ${payload.titre} » créé.`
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