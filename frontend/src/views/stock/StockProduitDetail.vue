<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useStockStore } from '@/stores/stock'
import CompteursStock from '@/components/stock/CompteursStock.vue'
import MouvementsListe from '@/components/stock/MouvementsListe.vue'

const props = defineProps<{
  idProduit: string
}>()

const store = useStockStore()
const dateDebut = ref('')
const dateFin = ref('')

function charger(): void {
  void store.chargerProduit(Number(props.idProduit), {
    date_debut: dateDebut.value || undefined,
    date_fin: dateFin.value || undefined
  })
}

onMounted(charger)
watch(() => props.idProduit, charger)
</script>

<template>
  <main class="page-stock">
    <RouterLink :to="{ name: 'StockListe' }">Retour à la liste du stock</RouterLink>

    <p v-if="store.chargement" role="status">Chargement du produit…</p>
    <p v-else-if="store.erreur" class="erreur" role="alert">{{ store.erreur }}</p>

    <template v-else-if="store.produitCourant">
      <header>
        <h1>{{ store.produitCourant.nom }}</h1>
        <p>{{ store.produitCourant.code }} · {{ store.produitCourant.unite }}</p>
      </header>

      <CompteursStock :stock="store.produitCourant" />

      <section>
        <h2>Journal des mouvements</h2>
        <form class="filtres" @submit.prevent="charger">
          <label>
            Du
            <input v-model="dateDebut" type="date">
          </label>
          <label>
            Au
            <input v-model="dateFin" type="date">
          </label>
          <button type="submit" :disabled="store.chargement">Filtrer</button>
        </form>

        <MouvementsListe :mouvements="store.mouvements" />
      </section>
    </template>
  </main>
</template>

<style scoped>
.page-stock {
  display: grid;
  gap: 1.25rem;
  padding: 1.5rem;
}

.filtres {
  display: flex;
  flex-wrap: wrap;
  align-items: end;
  gap: 1rem;
  margin-bottom: 1rem;
}

.filtres label {
  display: grid;
  gap: 0.35rem;
}

.filtres button {
  padding: 0.5rem 1rem;
}

.erreur {
  color: #a61b1b;
}
</style>
