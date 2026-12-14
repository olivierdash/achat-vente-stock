<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useCommandeStore } from '@/stores/commande'
import type { BonCommandeLigne } from '@/api/commande'
import { formatMontant, formatDate } from '@/utils/format'
import ReclamationFormulaire from '@/views/stock/ReclamationFormulaire.vue'

const route = useRoute()
const store = useCommandeStore()
const ligneReclamation = ref<BonCommandeLigne | null>(null)
const reclamationCreee = ref(false)

onMounted(() => store.chargerDetail(Number(route.params.id)))

function ouvrirReclamation(ligne: BonCommandeLigne): void {
  ligneReclamation.value = ligne
  reclamationCreee.value = false
}
</script>

<template>
  <div class="p-4">
    <router-link :to="{ name: 'bons-commande' }" class="text-blue-600">← Retour</router-link>

    <p v-if="store.chargement">Chargement…</p>
    <p v-else-if="store.erreur" class="text-red-600">{{ store.erreur }}</p>

    <template v-else-if="store.bonCourant">
      <h1 class="text-xl font-semibold my-3">
        Commande n° {{ store.bonCourant.id_bc }} · {{ store.bonCourant.reference }}
      </h1>
      <p v-if="reclamationCreee" role="status" class="text-green-700">
        La réclamation a été enregistrée.
        <router-link :to="{ name: 'ReclamationsListe' }" class="text-blue-600">Voir la liste</router-link>
      </p>
      <p>Fournisseur : {{ store.bonCourant.fournisseur_nom }}</p>
      <p>Émis le : {{ formatDate(store.bonCourant.date_emission) }}</p>
      <p>Délai de paiement : {{ store.bonCourant.delai_paiement_jours }} jours</p>
      <p class="mb-4">Statut : {{ store.bonCourant.statut }}</p>

      <table class="w-full text-sm border">
        <thead class="bg-gray-100 text-left">
          <tr>
            <th class="p-2">ID ligne</th>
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
            <td class="p-2">
              <button
                type="button"
                class="text-blue-600 underline"
                @click="ouvrirReclamation(l)"
              >
                {{ l.id_bc_ligne }}
              </button>
            </td>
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
      <router-link :to="{ name: 'ReclamationsListe' }" class="text-blue-600">
        Consulter les réclamations
      </router-link>
    </template>

    <ReclamationFormulaire
      v-if="ligneReclamation"
      :id-bc-ligne="ligneReclamation.id_bc_ligne"
      :produit-nom="ligneReclamation.produit_nom"
      :unite="ligneReclamation.unite"
      @fermer="ligneReclamation = null"
      @cree="reclamationCreee = true"
    />
  </div>
</template>