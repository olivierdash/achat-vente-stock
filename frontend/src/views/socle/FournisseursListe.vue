<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Fournisseurs</h1>
      <button @click="ouvrirFormulaire()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow">+ Nouveau fournisseur</button>
    </div>
    <div class="bg-white shadow rounded-lg overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Délai Retour (j)</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="f in fournisseurs" :key="f.id_fournisseur">
            <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{{ f.nom }}</td>
            <td class="px-6 py-4 whitespace-nowrap">{{ f.delai_retour_jours }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
              <button @click="ouvrirFormulaire(f)" class="text-indigo-600 hover:text-indigo-900">Modifier</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-if="modalOuverte" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-md">
        <h2 class="text-xl font-bold mb-4">{{ form.id ? 'Modifier' : 'Créer' }} un fournisseur</h2>
        <div class="mb-4"><label class="block text-sm mb-1">Nom</label><input v-model="form.nom" type="text" class="w-full border p-2 rounded" /></div>
        <div class="mb-4"><label class="block text-sm mb-1">Délai de retour (jours)</label><input v-model.number="form.delai_retour_jours" type="number" class="w-full border p-2 rounded" /></div>
        <div class="flex justify-end gap-2 mt-6">
          <button @click="modalOuverte = false" class="px-4 py-2 border rounded">Annuler</button>
          <button @click="sauvegarder" class="px-4 py-2 bg-blue-600 text-white rounded">Enregistrer</button>
        </div>
      </div>
    </div>
  </div>
</template>
<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { getFournisseurs, creerFournisseur, modifierFournisseur } from '@/api/socle'
const fournisseurs = ref<any[]>([])
const modalOuverte = ref(false)
const form = ref({ id: null as number | null, nom: '', delai_retour_jours: 15 })
const charger = async () => { const res: any = await getFournisseurs(); fournisseurs.value = res }
const ouvrirFormulaire = (f: any = null) => {
  form.value = f ? { id: f.id_fournisseur, nom: f.nom, delai_retour_jours: f.delai_retour_jours } : { id: null, nom: '', delai_retour_jours: 15 }
  modalOuverte.value = true
}
const sauvegarder = async () => {
  if (form.value.id) await modifierFournisseur(form.value.id, form.value)
  else await creerFournisseur(form.value)
  modalOuverte.value = false; await charger()
}
onMounted(() => charger())
</script>