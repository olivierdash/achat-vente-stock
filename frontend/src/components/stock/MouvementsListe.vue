<script setup lang="ts">
import type { MouvementStock } from '@/api/stock'

defineProps<{
  mouvements: MouvementStock[]
}>()

function compteur(libelle: string | null, vide: string): string {
  return libelle ?? vide
}
</script>

<template>
  <div class="tableau-mouvements">
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th>De</th>
          <th>Vers</th>
          <th>Quantité</th>
          <th>Document</th>
          <th>Utilisateur</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="mouvement in mouvements" :key="mouvement.id_mouvement">
          <td>{{ mouvement.date_mouvement }}</td>
          <td>{{ compteur(mouvement.compteur_source, 'Extérieur') }}</td>
          <td>{{ compteur(mouvement.compteur_cible, 'Sortie du système') }}</td>
          <td>{{ mouvement.quantite }}</td>
          <td>{{ mouvement.type_document }} #{{ mouvement.id_document }}</td>
          <td>#{{ mouvement.id_utilisateur }}</td>
        </tr>
        <tr v-if="mouvements.length === 0">
          <td colspan="6">Aucun mouvement pour cette période.</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.tableau-mouvements {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  padding: 0.7rem;
  border-bottom: 1px solid #d6dbe1;
  text-align: left;
  white-space: nowrap;
}
</style>
