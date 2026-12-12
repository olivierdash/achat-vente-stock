<script setup lang="ts">
import type { StockProduit } from '@/api/stock'

defineProps<{
  stock: StockProduit
}>()

const compteurs: Array<{ cle: keyof StockProduit; libelle: string }> = [
  { cle: 'disponible', libelle: 'Disponible' },
  { cle: 'reserve', libelle: 'Réservé' },
  { cle: 'en_route', libelle: 'En route' },
  { cle: 'quarantaine', libelle: 'Quarantaine' },
  { cle: 'a_retourner', libelle: 'À retourner' },
  { cle: 'utilisable', libelle: 'Utilisable' }
]
</script>

<template>
  <dl class="compteurs-stock">
    <div v-for="compteur in compteurs" :key="compteur.cle" class="compteur-stock">
      <dt>{{ compteur.libelle }}</dt>
      <dd>{{ stock[compteur.cle] }} {{ stock.unite }}</dd>
    </div>
  </dl>
</template>

<style scoped>
.compteurs-stock {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 0.75rem;
  margin: 0;
}

.compteur-stock {
  padding: 1rem;
  border: 1px solid #d6dbe1;
  border-radius: 0.5rem;
}

dt {
  color: #52606d;
}

dd {
  margin: 0.35rem 0 0;
  font-size: 1.15rem;
  font-weight: 700;
}
</style>
