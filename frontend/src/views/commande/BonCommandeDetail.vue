<script setup lang="ts">
import { watch } from 'vue'
import MontantAr from '@/components/common/MontantAr.vue'
import { useCommandeStore } from '@/stores/commande'
import { STATUTS_BC, STATUTS_BC_LIGNE } from '@/utils/constants'

const props = defineProps<{ id: string | number }>()
const store = useCommandeStore()
const statutsBc = STATUTS_BC
const statutsLigne = STATUTS_BC_LIGNE

watch(() => props.id, (id) => store.chargerBon(Number(id)), { immediate: true })
</script>

<template>
  <section>
    <RouterLink :to="{ name: 'bons-commande' }">← Bons de commande</RouterLink>
    <p v-if="store.chargement">Chargement…</p>
    <p v-else-if="store.erreur" class="erreur">{{ store.erreur }}</p>
    <template v-else-if="store.bonCourant">
      <h1>{{ store.bonCourant.reference }}</h1>
      <dl><dt>Demande</dt><dd>#{{ store.bonCourant.id_demande_achat }}</dd><dt>Statut</dt><dd>{{ Object.values(statutsBc).includes(store.bonCourant.statut) ? store.bonCourant.statut : '' }}</dd><dt>Délai de paiement</dt><dd>{{ store.bonCourant.delai_paiement_jours }} jours</dd></dl>
      <h2>Lignes commandées</h2>
      <table><thead><tr><th>Produit</th><th>Quantité commandée</th><th>Prix unitaire</th><th>Livraison promise</th><th>Statut</th></tr></thead>
        <tbody><tr v-for="ligne in store.bonCourant.lignes || []" :key="ligne.id_bc_ligne"><td>#{{ ligne.id_produit }}</td><td>{{ ligne.quantite_commandee }}</td><td><MontantAr :valeur="ligne.prix_unitaire" /></td><td>{{ ligne.date_promise }}</td><td>{{ Object.values(statutsLigne).includes(ligne.statut_ligne) ? ligne.statut_ligne : '' }}</td></tr></tbody>
      </table>
    </template>
  </section>
</template>

<style scoped>
section { padding: 1.5rem; } dl { display: grid; grid-template-columns: max-content 1fr; gap: .5rem 1rem; } dt { font-weight: bold; } dd { margin: 0; } table { width: 100%; border-collapse: collapse; background: white; } th, td { padding: .75rem; border-bottom: 1px solid #ddd; text-align: left; } .erreur { color: #a11; }
</style>
