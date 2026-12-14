<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useCommandeStore } from '@/stores/commande'
import { formatDate, formatMontant } from '@/utils/format'
import PageCommande from '@/components/commande/PageCommande.vue'
import CarteCommande from '@/components/commande/CarteCommande.vue'
import BadgeStatut from '@/components/commande/BadgeStatut.vue'

const store = useCommandeStore()
const filtre = ref('')

function charger() {
  store.charger(filtre.value || undefined)
}

onMounted(charger)
</script>

<template>
  <PageCommande titre="Bons de commande" soustitre="Commandes émises aux fournisseurs et état de leur réception">
    <template #actions>
      <select v-model="filtre" class="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white" @change="charger">
        <option value="">Tous les statuts</option>
        <option value="EMIS">Émis</option>
        <option value="PARTIELLEMENT_RECU">Partiellement reçu</option>
        <option value="RECU">Reçu</option>
        <option value="CLOTURE">Clôturé</option>
        <option value="ANNULE">Annulé</option>
      </select>
      <router-link
        :to="{ name: 'bon-livraison-formulaire' }"
        class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg"
      >
        Saisir un BL
      </router-link>
    </template>

    <p v-if="store.erreur" class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
      {{ store.erreur }}
    </p>

    <CarteCommande>
      <p v-if="store.chargement" class="text-slate-500 text-sm">Chargement…</p>
      <p v-else-if="store.bonsCommande.length === 0" class="text-center text-slate-500 py-8">
        Aucun bon de commande.
      </p>

      <div v-else class="overflow-x-auto -m-5">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 text-slate-600 text-left">
            <tr>
              <th class="px-5 py-3 font-medium">Référence</th>
              <th class="px-5 py-3 font-medium">Fournisseur</th>
              <th class="px-5 py-3 font-medium">Émis le</th>
              <th class="px-5 py-3 font-medium">Statut</th>
              <th class="px-5 py-3 font-medium text-right">Montant</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="bc in store.bonsCommande" :key="bc.id_bc" class="hover:bg-slate-50">
              <td class="px-5 py-3">
                <router-link
                  :to="{ name: 'bon-commande-detail', params: { id: bc.id_bc } }"
                  class="font-medium text-blue-600 hover:underline"
                >
                  {{ bc.reference }}
                </router-link>
              </td>
              <td class="px-5 py-3">{{ bc.fournisseur_nom }}</td>
              <td class="px-5 py-3 text-slate-600">{{ formatDate(bc.date_emission) }}</td>
              <td class="px-5 py-3"><BadgeStatut :statut="bc.statut" /></td>
              <td class="px-5 py-3 text-right font-medium tabular-nums">
                {{ bc.montant_total ? formatMontant(bc.montant_total) : '' }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </CarteCommande>
  </PageCommande>
</template>