<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Produits</h1>
      <button @click="ouvrirFormulaire()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow">+ Nouveau produit</button>
    </div>
    <div class="bg-white shadow rounded-lg overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Catégorie (ID)</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="p in produits" :key="p.id_produit">
            <td class="px-6 py-4 whitespace-nowrap font-bold">{{ p.code }}</td>
            <td class="px-6 py-4 whitespace-nowrap">{{ p.nom }}</td>
            <td class="px-6 py-4 whitespace-nowrap">{{ p.id_categorie }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
              <button @click="ouvrirFormulaire(p)" class="text-indigo-600 hover:text-indigo-900">Modifier</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-if="modalOuverte" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-lg">
        <h2 class="text-xl font-bold mb-4">{{ form.id ? 'Modifier' : 'Créer' }} un produit</h2>
        <div class="grid grid-cols-2 gap-4">
          <div><label class="block text-sm mb-1">Code</label><input v-model="form.code" type="text" class="w-full border p-2 rounded" /></div>
          <div><label class="block text-sm mb-1">Nom</label><input v-model="form.nom" type="text" class="w-full border p-2 rounded" /></div>
          <div><label class="block text-sm mb-1">Unité (kg, t, pièce...)</label><input v-model="form.unite" type="text" class="w-full border p-2 rounded" /></div>
          <div><label class="block text-sm mb-1">ID Catégorie</label><input v-model.number="form.id_categorie" type="number" class="w-full border p-2 rounded" /></div>
          <div><label class="block text-sm mb-1">Tolérance (%)</label><input v-model.number="form.tolerance_pct" type="number" class="w-full border p-2 rounded" /></div>
          <div><label class="block text-sm mb-1">Quarantaine max (j)</label><input v-model.number="form.duree_max_quarantaine_jours" type="number" class="w-full border p-2 rounded" /></div>
        </div>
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
import { getProduits, creerProduit, modifierProduit } from '@/api/socle'
const produits = ref<any[]>([])
const modalOuverte = ref(false)
const form = ref({ id: null as number | null, code: '', nom: '', unite: '', id_categorie: 1, tolerance_pct: 0, duree_max_quarantaine_jours: 7 })
const charger = async () => { const res: any = await getProduits(); produits.value = res }
const ouvrirFormulaire = (p: any = null) => {
  form.value = p ? { id: p.id_produit, code: p.code, nom: p.nom, unite: p.unite, id_categorie: p.id_categorie, tolerance_pct: p.tolerance_pct, duree_max_quarantaine_jours: p.duree_max_quarantaine_jours } : { id: null, code: '', nom: '', unite: '', id_categorie: 1, tolerance_pct: 0, duree_max_quarantaine_jours: 7 }
  modalOuverte.value = true
}
const sauvegarder = async () => {
  if (form.value.id) await modifierProduit(form.value.id, form.value)
  else await creerProduit(form.value)
  modalOuverte.value = false; await charger()
}
onMounted(() => charger())
</script>