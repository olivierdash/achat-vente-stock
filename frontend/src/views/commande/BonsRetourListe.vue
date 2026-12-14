<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useCommandeStore } from '@/stores/commande'
import { formatDate } from '@/utils/format'
import PageCommande from '@/components/commande/PageCommande.vue'
import CarteCommande from '@/components/commande/CarteCommande.vue'
import BadgeStatut from '@/components/commande/BadgeStatut.vue'

const store = useCommandeStore()
const filtre = ref('')

function charger() {
  store.chargerRetours(filtre.value || undefined)
}

onMounted(charger)

const motifs: Record<string, string> = { SURPLUS: 'Surplus', QUALITE: 'Qualité', AUTRE: 'Autre' }
</script>

<template>
  <PageCommande titre="Bons de retour" soustitre="Produits refusés à renvoyer au fournisseur">
    <template #actions>
      <select v-model="filtre" class="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white" @change="charger">
        <option value="">Tous les statuts</option>
        <option value="PROPOSE">Proposé</option>
        <option value="ACCEPTE">Accepté</option>
        <option value="REFUSE">Refusé (surplus gardé)</option>
        <option value="CLOTURE">Clôturé</option>
      </select>
    </template>

    <p v-if="store.erreur" class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
      {{ store.erreur }}
    </p>

    <CarteCommande>
      <p v-if="store.chargement" class="text-slate-500 text-sm">Chargement…</p>
      <p v-else-if="store.bonsRetour.length === 0" class="text-center text-slate-500 py-8">
        Aucun bon de retour.
      </p>

      <div v-else class="overflow-x-auto -m-5">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 text-slate-600 text-left">
            <tr>
              <th class="px-5 py-3 font-medium">Référence</th>
              <th class="px-5 py-3 font-medium">Produit</th>
              <th class="px-5 py-3 font-medium text-right">Quantité</th>
              <th class="px-5 py-3 font-medium">Motif</th>
              <th class="px-5 py-3 font-medium">Fournisseur</th>
              <th class="px-5 py-3 font-medium">Date limite</th>
              <th class="px-5 py-3 font-medium">Statut</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="r in store.bonsRetour"
              :key="r.id_retour"
              :class="r.en_retard ? 'bg-red-50/60 hover:bg-red-50' : 'hover:bg-slate-50'"
            >
              <td class="px-5 py-3">
                <router-link
                  :to="{ name: 'bon-retour-detail', params: { id: r.id_retour } }"
                  class="font-medium text-blue-600 hover:underline"
                >
                  {{ r.reference }}
                </router-link>
              </td>
              <td class="px-5 py-3">{{ r.produit_nom }}</td>
              <td class="px-5 py-3 text-right tabular-nums">{{ r.quantite }} {{ r.unite }}</td>
              <td class="px-5 py-3">{{ motifs[r.motif] ?? r.motif }}</td>
              <td class="px-5 py-3">{{ r.fournisseur_nom }}</td>
              <td class="px-5 py-3">
                {{ formatDate(r.date_limite) }}
                <span v-if="r.en_retard" class="ml-1 inline-block px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-xs font-medium">
                  En retard
                </span>
              </td>
              <td class="px-5 py-3"><BadgeStatut :statut="r.statut" /></td>
            </tr>
          </tbody>
        </table>
      </div>
    </CarteCommande>
  </PageCommande>
</template>