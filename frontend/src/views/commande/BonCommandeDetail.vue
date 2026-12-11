<script setup lang="ts">
import { onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useCommandeStore } from '@/stores/commande'
import { formatMontant, formatDate } from '@/utils/format'

const route = useRoute()
const store = useCommandeStore()
onMounted(() => store.chargerDetail(Number(route.params.id)))
</script>

<template>
  <div class="p-4">
    <router-link :to="{ name: 'bons-commande' }" class="text-blue-600">← Retour</router-link>

    <p v-if="store.chargement">Chargement…</p>
    <p v-else-if="store.erreur" class="text-red-600">{{ store.erreur }}</p>

    <template v-else-if="store.bonCourant">
      <h1 class="text-xl font-semibold my-3">{{ store.bonCourant.reference }}</h1>
      <p>Fournisseur : {{ store.bonCourant.fournisseur_nom }}</p>
      <p>Émis le : {{ formatDate(store.bonCourant.date_emission) }}</p>
      <p>Délai de paiement : {{ store.bonCourant.delai_paiement_jours }} jours</p>
      <p class="mb-4">Statut : {{ store.bonCourant.statut }}</p>

      <table class="w-full text-sm border">
        <thead class="bg-gray-100 text-left">
          <tr>
            <th class="p-2">Produit</th>
            <th class="p-2 text-right">Commandé</th>
            <th class="p-2 text-right">Accepté</th>
            <th class="p-2 text-right">Reliquat</th>
            <th class="p-2 text-right">Prix unitaire</th>
            <th class="p-2">Date promise</th>
            <th class="p-2">Ligne</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="l in store.bonCourant.lignes" :key="l.id_bc_ligne" class="border-t">
            <td class="p-2">{{ l.produit_nom }}</td>
            <td class="p-2 text-right">{{ l.quantite_commandee }} {{ l.unite }}</td>
            <td class="p-2 text-right">{{ l.quantite_acceptee_cumulee }} {{ l.unite }}</td>
            <td class="p-2 text-right">{{ l.reliquat }} {{ l.unite }}</td>
            <td class="p-2 text-right">{{ formatMontant(l.prix_unitaire) }}</td>
            <td class="p-2">{{ formatDate(l.date_promise) }}</td>
            <td class="p-2">{{ l.statut_ligne }}</td>
          </tr>
        </tbody>
      </table>
    </template>
  </div>
</template>