<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { reservationApi } from '@/api/reservation'

const router = useRouter()
const idProduit = ref('')
const quantite = ref('')
const motif = ref('')
const chargement = ref(false)
const erreur = ref('')

async function enregistrer(): Promise<void> {
  chargement.value = true
  erreur.value = ''

  try {
    await reservationApi.creer({
      id_produit: Number(idProduit.value),
      quantite: quantite.value,
      ...(motif.value.trim() ? { motif: motif.value.trim() } : {})
    })
    await router.push({ name: 'ReservationsListe' })
  } catch (e: unknown) {
    erreur.value = messageErreur(e)
  } finally {
    chargement.value = false
  }
}

function messageErreur(e: unknown): string {
  if (typeof e === 'object' && e !== null && 'message' in e && typeof e.message === 'string') {
    return e.message
  }

  return 'Impossible de créer la réservation. Réessayez.'
}
</script>

<template>
  <main class="page-reservation">
    <h1>Nouvelle réservation</h1>

    <form @submit.prevent="enregistrer">
      <label for="id-produit">Identifiant du produit</label>
      <input
        id="id-produit"
        v-model="idProduit"
        type="number"
        min="1"
        step="1"
        required
      />

      <label for="quantite">Quantité</label>
      <input
        id="quantite"
        v-model="quantite"
        type="number"
        min="0.001"
        step="0.001"
        required
      />

      <label for="motif">Motif (facultatif)</label>
      <textarea id="motif" v-model="motif" maxlength="255" rows="3" />

      <p v-if="erreur" class="erreur" role="alert">{{ erreur }}</p>

      <div class="actions">
        <RouterLink :to="{ name: 'ReservationsListe' }">Annuler</RouterLink>
        <button type="submit" :disabled="chargement">
          {{ chargement ? 'Enregistrement…' : 'Réserver' }}
        </button>
      </div>
    </form>
  </main>
</template>

<style scoped>
.page-reservation {
  display: grid;
  gap: 1rem;
  max-width: 36rem;
  padding: 1.5rem;
}

form {
  display: grid;
  gap: 0.75rem;
}

input,
textarea {
  padding: 0.6rem;
}

.actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 1rem;
  margin-top: 0.5rem;
}

.erreur {
  color: #a61b1b;
}
</style>
