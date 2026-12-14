<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useCommandeStore } from '@/stores/commande'
import { formatDate, formatMontant } from '@/utils/format'
import PageCommande from '@/components/commande/PageCommande.vue'
import CarteCommande from '@/components/commande/CarteCommande.vue'
import BadgeStatut from '@/components/commande/BadgeStatut.vue'

const route = useRoute()
const store = useCommandeStore()

onMounted(() => store.chargerDetail(Number(route.params.id)))

const bc = computed(() => store.bonCourant)

// Affichage uniquement : le calcul métier reste côté API.
function pourcentage(accepte: string, commande: string): number {
  const c = Number.parseFloat(commande)
  const a = Number.parseFloat(accepte)
  if (!Number.isFinite(c) || c <= 0 || !Number.isFinite(a)) return 0
  return Math.min(100, Math.round((a / c) * 100))
}
</script>

<template>
  <PageCommande :titre="bc ? bc.reference : 'Bon de commande'" soustitre="Détail de la commande et avancement de la réception">
    <template #actions>
      <router-link :to="{ name: 'bons-commande' }" class="text-sm text-slate-600 hover:text-slate-900">
        ← Retour à la liste
      </router-link>
    </template>

    <p v-if="store.chargement" class="text-slate-500 text-sm">Chargement…</p>
    <p v-else-if="store.erreur" class="rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
      {{ store.erreur }}
    </p>

    <template v-else-if="bc">
      <CarteCommande titre="Informations">
        <dl class="grid grid-cols-2 md:grid-cols-4 gap-5 text-sm">
          <div>
            <dt class="text-slate-500">Fournisseur</dt>
            <dd class="font-medium mt-0.5">{{ bc.fournisseur_nom }}</dd>
          </div>
          <div>
            <dt class="text-slate-500">Émis le</dt>
            <dd class="font-medium mt-0.5">{{ formatDate(bc.date_emission) }}</dd>
          </div>
          <div>
            <dt class="text-slate-500">Délai de paiement</dt>
            <dd class="font-medium mt-0.5">{{ bc.delai_paiement_jours }} jours</dd>
          </div>
          <div>
            <dt class="text-slate-500">Statut</dt>
            <dd class="mt-0.5"><BadgeStatut :statut="bc.statut" /></dd>
          </div>
        </dl>
      </CarteCommande>

      <CarteCommande titre="Lignes de commande">
        <div class="overflow-x-auto -m-5">
          <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-600 text-left">
              <tr>
                <th class="px-5 py-3 font-medium">Produit</th>
                <th class="px-5 py-3 font-medium text-right">Commandé</th>
                <th class="px-5 py-3 font-medium w-48">Réception</th>
                <th class="px-5 py-3 font-medium text-right">Reliquat</th>
                <th class="px-5 py-3 font-medium text-right">Prix unitaire</th>
                <th class="px-5 py-3 font-medium">Date promise</th>
                <th class="px-5 py-3 font-medium">Ligne</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="l in bc.lignes" :key="l.id_bc_ligne">
                <td class="px-5 py-3 font-medium">{{ l.produit_nom }}</td>
                <td class="px-5 py-3 text-right tabular-nums">{{ l.quantite_commandee }} {{ l.unite }}</td>
                <td class="px-5 py-3">
                  <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div
                      class="h-full bg-green-500"
                      :style="{ width: pourcentage(l.quantite_acceptee_cumulee, l.quantite_commandee) + '%' }"
                    />
                  </div>
                  <div class="text-xs text-slate-500 mt-1">
                    {{ l.quantite_acceptee_cumulee }} acceptés
                  </div>
                </td>
                <td class="px-5 py-3 text-right tabular-nums">{{ l.reliquat }} {{ l.unite }}</td>
                <td class="px-5 py-3 text-right tabular-nums">{{ formatMontant(l.prix_unitaire) }}</td>
                <td class="px-5 py-3 text-slate-600">{{ formatDate(l.date_promise) }}</td>
                <td class="px-5 py-3"><BadgeStatut :statut="l.statut_ligne" /></td>
              </tr>
            </tbody>
          </table>
        </div>
      </CarteCommande>
    </template>
  </PageCommande>
</template>