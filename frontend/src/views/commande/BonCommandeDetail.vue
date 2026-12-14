<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useCommandeStore } from '@/stores/commande'
import type { BonCommandeLigne } from '@/api/commande'
import { formatDate, formatMontant } from '@/utils/format'
import PageCommande from '@/components/commande/PageCommande.vue'
import CarteCommande from '@/components/commande/CarteCommande.vue'
import BadgeStatut from '@/components/commande/BadgeStatut.vue'
import ReclamationFormulaire from '@/views/stock/ReclamationFormulaire.vue'

const route = useRoute()
const store = useCommandeStore()

const ligneReclamation = ref<BonCommandeLigne | null>(null)
const reclamationCreee = ref(false)

onMounted(() => store.chargerDetail(Number(route.params.id)))

const bc = computed(() => store.bonCourant)

// Affichage uniquement : le calcul métier reste côté API.
function pourcentage(accepte: string, commande: string): number {
  const c = Number.parseFloat(commande)
  const a = Number.parseFloat(accepte)
  if (!Number.isFinite(c) || c <= 0 || !Number.isFinite(a)) return 0
  return Math.min(100, Math.round((a / c) * 100))
}

function ouvrirReclamation(ligne: BonCommandeLigne): void {
  ligneReclamation.value = ligne
  reclamationCreee.value = false
}
</script>

<template>
  <PageCommande :titre="bc ? bc.reference : 'Bon de commande'" soustitre="Détail de la commande et avancement de la réception">
    <template #actions>
      <router-link :to="{ name: 'bons-commande' }" class="text-sm text-slate-600 hover:text-slate-900">
        ← Retour à la liste
      </router-link>
      <router-link :to="{ name: 'ReclamationsListe' }" class="text-sm text-indigo-600 hover:underline">
        Consulter les réclamations
      </router-link>
    </template>

    <p v-if="store.chargement" class="text-slate-500 text-sm">Chargement...</p>
    <p v-else-if="store.erreur" class="rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
      {{ store.erreur }}
    </p>

    <template v-else-if="bc">
      <p v-if="reclamationCreee" role="status" class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">
        La réclamation a été enregistrée.
        <router-link :to="{ name: 'ReclamationsListe' }" class="text-blue-600 underline ml-1">Voir la liste</router-link>
      </p>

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
                <th class="px-5 py-3 font-medium">ID ligne</th>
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
                <td class="px-5 py-3">
                  <button
                    type="button"
                    class="text-indigo-600 hover:underline font-medium"
                    title="Créer une réclamation sur cette ligne"
                    @click="ouvrirReclamation(l)"
                  >
                    {{ l.id_bc_ligne }}
                  </button>
                </td>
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

      <ReclamationFormulaire
        v-if="ligneReclamation"
        :id-bc-ligne="ligneReclamation.id_bc_ligne"
        :produit-nom="ligneReclamation.produit_nom"
        :unite="ligneReclamation.unite"
        @fermer="ligneReclamation = null"
        @creee="reclamationCreee = true"
      />
    </template>
  </PageCommande>
</template>