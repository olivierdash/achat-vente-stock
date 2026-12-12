<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { reservationApi, type Reservation } from '@/api/reservation'

const reservations = ref<Reservation[]>([])
const chargement = ref(true)
const actionEnCours = ref<number | null>(null)
const erreur = ref('')

async function chargerReservations(): Promise<void> {
  chargement.value = true
  erreur.value = ''

  try {
    reservations.value = await reservationApi.lister()
  } catch (e: unknown) {
    erreur.value = messageErreur(e)
  } finally {
    chargement.value = false
  }
}

async function liberer(reservation: Reservation): Promise<void> {
  await executerAction(reservation, () => reservationApi.liberer(reservation.id_reservation))
}

async function consommer(reservation: Reservation): Promise<void> {
  await executerAction(reservation, () => reservationApi.consommer(reservation.id_reservation))
}

async function executerAction(
  reservation: Reservation,
  action: () => Promise<{ message: string }>
): Promise<void> {
  actionEnCours.value = reservation.id_reservation
  erreur.value = ''

  try {
    await action()
    await chargerReservations()
  } catch (e: unknown) {
    erreur.value = messageErreur(e)
  } finally {
    actionEnCours.value = null
  }
}

function messageErreur(e: unknown): string {
  if (typeof e === 'object' && e !== null && 'message' in e && typeof e.message === 'string') {
    return e.message
  }

  return 'Impossible de traiter la réservation. Réessayez.'
}

onMounted(() => {
  void chargerReservations()
})
</script>

<template>
  <main class="page-reservations">
    <header>
      <h1>Réservations de stock</h1>
      <RouterLink :to="{ name: 'ReservationFormulaire' }">Nouvelle réservation</RouterLink>
    </header>

    <p v-if="chargement" role="status">Chargement des réservations…</p>
    <p v-else-if="erreur" class="erreur" role="alert">{{ erreur }}</p>

    <div v-else class="tableau-reservations">
      <table>
        <thead>
          <tr>
            <th>Produit</th>
            <th>Quantité</th>
            <th>Demandeur</th>
            <th>Département</th>
            <th>Motif</th>
            <th>Statut</th>
            <th>Créée le</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="reservation in reservations" :key="reservation.id_reservation">
            <td>{{ reservation.code_produit }} — {{ reservation.nom_produit }}</td>
            <td>{{ reservation.quantite }} {{ reservation.unite }}</td>
            <td>{{ reservation.nom_demandeur }}</td>
            <td>{{ reservation.nom_departement }}</td>
            <td>{{ reservation.motif || '—' }}</td>
            <td>{{ reservation.statut }}</td>
            <td>{{ reservation.date_creation }}</td>
            <td>
              <template v-if="reservation.statut === 'ACTIVE'">
                <button
                  type="button"
                  :disabled="actionEnCours !== null"
                  @click="liberer(reservation)"
                >
                  Libérer
                </button>
                <button
                  type="button"
                  :disabled="actionEnCours !== null"
                  @click="consommer(reservation)"
                >
                  Consommer
                </button>
              </template>
              <span v-else>—</span>
            </td>
          </tr>
          <tr v-if="reservations.length === 0">
            <td colspan="8">Aucune réservation.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </main>
</template>

<style scoped>
.page-reservations {
  display: grid;
  gap: 1rem;
  padding: 1.5rem;
}

header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.tableau-reservations {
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

td button + button {
  margin-left: 0.5rem;
}

.erreur {
  color: #a61b1b;
}
</style>
