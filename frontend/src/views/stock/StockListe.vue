<script setup lang="ts">
import { onMounted } from 'vue'
import { useStockStore } from '@/stores/stock'

const store = useStockStore()

onMounted(() => {
  void store.chargerStocks()
})
</script>

<template>
  <main class="page-stock">
    <h1>État du stock</h1>
    <RouterLink :to="{ name: 'QuarantaineListe' }">Consulter la quarantaine</RouterLink>

    <p v-if="store.chargement" role="status">Chargement du stock…</p>
    <p v-else-if="store.erreur" class="erreur" role="alert">{{ store.erreur }}</p>

    <div v-else class="tableau-stock">
      <table>
        <thead>
          <tr>
            <th>Code</th>
            <th>Produit</th>
            <th>Disponible</th>
            <th>Réservé</th>
            <th>En route</th>
            <th>Quarantaine</th>
            <th>À retourner</th>
            <th>Utilisable</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="stock in store.stocks" :key="stock.id_produit">
            <td>{{ stock.code }}</td>
            <td>
              <RouterLink :to="{ name: 'StockProduitDetail', params: { idProduit: stock.id_produit } }">
                {{ stock.nom }}
              </RouterLink>
            </td>
            <td>{{ stock.disponible }} {{ stock.unite }}</td>
            <td>{{ stock.reserve }} {{ stock.unite }}</td>
            <td>{{ stock.en_route }} {{ stock.unite }}</td>
            <td>{{ stock.quarantaine }} {{ stock.unite }}</td>
            <td>{{ stock.a_retourner }} {{ stock.unite }}</td>
            <td>{{ stock.utilisable }} {{ stock.unite }}</td>
          </tr>
          <tr v-if="store.stocks.length === 0">
            <td colspan="8">Aucun produit en stock.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </main>
</template>

<style scoped>
.page-stock {
  display: grid;
  gap: 1rem;
  padding: 1.5rem;
}

.tableau-stock {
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

.erreur {
  color: #a61b1b;
}
</style>
