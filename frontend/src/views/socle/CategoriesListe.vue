<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Catégories de Produits</h1>
      <button @click="ouvrirFormulaire()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow">+ Nouvelle catégorie</button>
    </div>
    <div class="bg-white shadow rounded-lg overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="c in categories" :key="c.id_categorie">
            <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{{ c.nom }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
              <button @click="ouvrirFormulaire(c)" class="text-indigo-600 hover:text-indigo-900">Modifier</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-if="modalOuverte" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-md">
        <h2 class="text-xl font-bold mb-4">{{ form.id ? 'Modifier' : 'Créer' }} une catégorie</h2>
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Nom</label>
          <input v-model="form.nom" type="text" class="w-full border border-gray-300 rounded-md p-2" />
        </div>
        <div class="flex justify-end gap-2 mt-6">
          <button @click="modalOuverte = false" class="px-4 py-2 border rounded text-gray-600 hover:bg-gray-50">Annuler</button>
          <button @click="sauvegarder" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Enregistrer</button>
        </div>
      </div>
    </div>
  </div>
</template>
<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { getCategories, creerCategorie, modifierCategorie } from '@/api/socle'
const categories = ref<any[]>([])
const modalOuverte = ref(false)
const form = ref({ id: null as number | null, nom: '' })
const charger = async () => { const res: any = await getCategories(); categories.value = res }
const ouvrirFormulaire = (c: any = null) => {
  form.value = c ? { id: c.id_categorie, nom: c.nom } : { id: null, nom: '' }
  modalOuverte.value = true
}
const sauvegarder = async () => {
  if (form.value.id) await modifierCategorie(form.value.id, form.value)
  else await creerCategorie(form.value)
  modalOuverte.value = false; await charger()
}
onMounted(() => charger())
</script>