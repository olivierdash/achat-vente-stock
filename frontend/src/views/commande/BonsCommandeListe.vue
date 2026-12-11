<script setup lang="ts">
import { onMounted } from 'vue'
import { useCommandeStore } from '@/stores/commande'
import { STATUTS_BC } from '@/utils/constants'

const store = useCommandeStore()
const statuts = STATUTS_BC

onMounted(() => store.chargerBonsCommande())
</script>

<template>
  <section>
    <header class="entete">
      <div><h1>Bons de commande</h1><p>Commandes émises à partir de demandes validées.</p></div>
      <span v-if="store.modeDemo" class="info">Mode démo</span>
    </header>
    <p v-if="store.chargement">Chargement des bons de commande…</p>
    <p v-else-if="store.erreur" class="erreur">{{ store.erreur }}</p>
    <table v-else>
      <thead><tr><th>Référence</th><th>Demande</th><th>Fournisseur</th><th>Délai paiement</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        <tr v-for="bon in store.bonsCommande" :key="bon.id_bc">
          <td>{{ bon.reference }}</td><td>#{{ bon.id_demande_achat }}</td><td>#{{ bon.id_fournisseur }}</td>
          <td>{{ bon.delai_paiement_jours }} jours</td>
          <td><span class="statut">{{ Object.values(statuts).includes(bon.statut) ? bon.statut : '' }}</span></td>
          <td><RouterLink :to="{ name: 'bon-commande-detail', params: { id: bon.id_bc } }">Détail</RouterLink></td>
        </tr>
        <tr v-if="store.bonsCommande.length === 0"><td colspan="6">Aucun bon de commande.</td></tr>
      </tbody>
    </table>
  </section>
</template>

<style scoped>
section { padding: 1.5rem; } .entete { display: flex; justify-content: space-between; align-items: start; } h1 { margin-bottom: .2rem; } table { width: 100%; border-collapse: collapse; background: white; } th, td { padding: .75rem; border-bottom: 1px solid #ddd; text-align: left; } .statut, .info { padding: .2rem .5rem; background: #e8f0fe; border-radius: .3rem; } .erreur { color: #a11; }
</style>
