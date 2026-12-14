<script setup lang="ts">
import { onMounted } from 'vue'
import { useCommandeStore } from '@/stores/commande'
import { formatMontant, formatDate } from '@/utils/format'

const store = useCommandeStore()
onMounted(() => store.charger())
</script>

<template>
  <div class="p-4">
    <h1 class="text-xl font-semibold mb-4">Bons de commande</h1>

    <p v-if="store.chargement">Chargement…</p>
    <p v-else-if="store.erreur" class="text-red-600">{{ store.erreur }}</p>
    <p v-else-if="store.bonsCommande.length === 0">Aucun bon de commande.</p>

    <table v-else class="w-full text-sm border">
      <thead class="bg-gray-100 text-left">
        <tr>
          <th class="p-2">Référence</th>
          <th class="p-2">Fournisseur</th>
          <th class="p-2">Émis le</th>
          <th class="p-2">Statut</th>
          <th class="p-2 text-right">Montant</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="bc in store.bonsCommande" :key="bc.id_bc" class="border-t">
          <td class="p-2">
            <router-link :to="{ name: 'bon-commande-detail', params: { id: bc.id_bc } }" class="text-blue-600">
              {{ bc.reference }}
            </router-link>
          </td>
          <td class="p-2">{{ bc.fournisseur_nom }}</td>
          <td class="p-2">{{ formatDate(bc.date_emission) }}</td>
          <td class="p-2">{{ bc.statut }}</td>
          <td class="p-2 text-right">{{ bc.montant_total ? formatMontant(bc.montant_total) : '' }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>