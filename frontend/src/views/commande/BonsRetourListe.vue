<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useCommandeStore } from '@/stores/commande'
import { formatDate } from '@/utils/format'

const store = useCommandeStore()
const filtre = ref('')

function charger() {
  store.chargerRetours(filtre.value || undefined)
}

onMounted(charger)
</script>

<template>
  <div class="p-4">
    <h1 class="text-xl font-semibold mb-4">Bons de retour</h1>

    <label class="block mb-3">
      <span class="text-sm mr-2">Statut</span>
      <select v-model="filtre" class="border p-1" @change="charger">
        <option value="">Tous</option>
        <option value="PROPOSE">Proposé</option>
        <option value="ACCEPTE">Accepté</option>
        <option value="REFUSE">Refusé (surplus gardé)</option>
        <option value="CLOTURE">Clôturé</option>
      </select>
    </label>

    <p v-if="store.chargement">Chargement…</p>
    <p v-else-if="store.erreur" class="text-red-600">{{ store.erreur }}</p>
    <p v-else-if="store.bonsRetour.length === 0">Aucun bon de retour.</p>

    <table v-else class="w-full text-sm border">
      <thead class="bg-gray-100 text-left">
        <tr>
          <th class="p-2">Référence</th>
          <th class="p-2">Produit</th>
          <th class="p-2 text-right">Quantité</th>
          <th class="p-2">Motif</th>
          <th class="p-2">Fournisseur</th>
          <th class="p-2">Limite</th>
          <th class="p-2">Statut</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="r in store.bonsRetour" :key="r.id_retour" class="border-t">
          <td class="p-2">
            <router-link :to="{ name: 'bon-retour-detail', params: { id: r.id_retour } }" class="text-blue-600">
              {{ r.reference }}
            </router-link>
          </td>
          <td class="p-2">{{ r.produit_nom }}</td>
          <td class="p-2 text-right">{{ r.quantite }} {{ r.unite }}</td>
          <td class="p-2">{{ r.motif }}</td>
          <td class="p-2">{{ r.fournisseur_nom }}</td>
          <td class="p-2">
            {{ formatDate(r.date_limite) }}
            <span v-if="r.en_retard" class="ml-1 text-red-600 font-semibold">En retard</span>
          </td>
          <td class="p-2">{{ r.statut }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>