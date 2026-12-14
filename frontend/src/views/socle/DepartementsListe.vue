<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Gestion des Départements</h1>
      <button @click="ouvrirFormulaire()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow">
        + Nouveau département
      </button>
    </div>

    <!-- Tableau -->
    <div class="bg-white shadow rounded-lg overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Titre</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Parent</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Manager (ID)</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="dep in departements" :key="dep.id_departement">
            <td class="px-6 py-4 whitespace-nowrap">{{ dep.id_departement }}</td>
            <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{{ dep.titre }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-gray-500">{{ dep.id_departement_parent || '-' }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-gray-500">{{ dep.id_manager || '-' }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
              <button @click="ouvrirFormulaire(dep)" class="text-indigo-600 hover:text-indigo-900">Modifier</button>
            </td>
          </tr>
          <tr v-if="departements.length === 0">
            <td colspan="5" class="px-6 py-4 text-center text-gray-500">Aucun département trouvé.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal Formulaire -->
    <div v-if="modalOuverte" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-md">
        <h2 class="text-xl font-bold mb-4">{{ form.id ? 'Modifier' : 'Créer' }} un département</h2>
        
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Titre</label>
          <input v-model="form.titre" type="text" class="w-full border-gray-300 rounded-md shadow-sm p-2 border focus:ring-blue-500 focus:border-blue-500" />
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">ID Département Parent (optionnel)</label>
          <input v-model.number="form.id_departement_parent" type="number" class="w-full border-gray-300 rounded-md shadow-sm p-2 border" placeholder="Laisser vide si racine" />
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">ID Manager (optionnel)</label>
          <input v-model.number="form.id_manager" type="number" class="w-full border-gray-300 rounded-md shadow-sm p-2 border" placeholder="ID de l'utilisateur" />
        </div>

        <div class="flex justify-end gap-2 mt-6">
          <button @click="modalOuverte = false" class="px-4 py-2 border rounded text-gray-600 hover:bg-gray-50">Annuler</button>
          <button @click="sauvegarder" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700" :disabled="chargement">
            {{ chargement ? 'Enregistrement...' : 'Enregistrer' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { getDepartements, creerDepartement, modifierDepartement } from '@/api/socle'

const departements = ref<any[]>([])
const modalOuverte = ref(false)
const chargement = ref(false)

const form = ref({
  id: null as number | null,
  titre: '',
  id_departement_parent: null as number | null,
  id_manager: null as number | null
})

const charger = async () => {
  try {
    const res: any = await getDepartements()
    departements.value = res
  } catch (e) {
    console.error('Erreur chargement départements', e)
  }
}

const ouvrirFormulaire = (dep: any = null) => {
  if (dep) {
    form.value = { 
      id: dep.id_departement, 
      titre: dep.titre, 
      id_departement_parent: dep.id_departement_parent, 
      id_manager: dep.id_manager 
    }
  } else {
    form.value = { id: null, titre: '', id_departement_parent: null, id_manager: null }
  }
  modalOuverte.value = true
}

const sauvegarder = async () => {
  chargement.value = true
  try {
    const payload: any = {
      titre: form.value.titre,
      id_departement_parent: form.value.id_departement_parent || null,
      id_manager: form.value.id_manager || null
    }
    
    if (form.value.id) {
      await modifierDepartement(form.value.id, payload)
    } else {
      await creerDepartement(payload)
    }
    
    modalOuverte.value = false
    await charger()
  } catch (e: any) {
    alert(e.message || 'Erreur lors de la sauvegarde')
  } finally {
    chargement.value = false
  }
}

onMounted(() => {
  charger()
})
</script>