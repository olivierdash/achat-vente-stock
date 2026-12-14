<script setup lang="ts">
import { onMounted, ref } from 'vue'
import {
  quarantaineApi,
  type DecisionQuarantaine,
  type LotQuarantaine
} from '@/api/quarantaine'

const lots = ref<LotQuarantaine[]>([])
const decisions = ref<Record<number, DecisionQuarantaine | undefined>>({})
const commentaires = ref<Record<number, string | undefined>>({})
const chargement = ref(false)
const lotEnTraitement = ref<number | null>(null)
const erreur = ref<string | null>(null)

function messageErreur(erreurInconnue: unknown): string {
  if (
    typeof erreurInconnue === 'object'
    && erreurInconnue !== null
    && 'message' in erreurInconnue
    && typeof erreurInconnue.message === 'string'
  ) {
    return erreurInconnue.message
  }

  return 'Impossible de traiter le lot de quarantaine.'
}

async function charger(): Promise<void> {
  chargement.value = true
  erreur.value = null

  try {
    lots.value = await quarantaineApi.lister()
  } catch (erreurInconnue: unknown) {
    erreur.value = messageErreur(erreurInconnue)
  } finally {
    chargement.value = false
  }
}

async function sortir(lot: LotQuarantaine): Promise<void> {
  const decision = decisions.value[lot.id_lot]
  if (!decision) {
    erreur.value = 'Choisissez une décision pour ce lot.'
    return
  }

  const commentaire = commentaires.value[lot.id_lot]?.trim() ?? ''
  if (decision === 'REBUT' && commentaire === '') {
    erreur.value = 'Un commentaire est obligatoire pour mettre le lot au rebut.'
    return
  }

  lotEnTraitement.value = lot.id_lot
  erreur.value = null

  try {
    await quarantaineApi.sortir(lot.id_lot, decision, commentaire || null)
    lots.value = lots.value.filter((element) => element.id_lot !== lot.id_lot)
  } catch (erreurInconnue: unknown) {
    erreur.value = messageErreur(erreurInconnue)
  } finally {
    lotEnTraitement.value = null
  }
}

onMounted(charger)
</script>

<template>
  <main class="page-quarantaine">
    <RouterLink :to="{ name: 'StockListe' }">Retour au stock</RouterLink>
    <h1>Lots en quarantaine</h1>

    <p v-if="chargement" role="status">Chargement des lots…</p>
    <p v-if="erreur" class="erreur" role="alert">{{ erreur }}</p>

    <div v-if="!chargement" class="tableau-quarantaine">
      <table>
        <thead>
          <tr>
            <th>Produit</th>
            <th>Quantité</th>
            <th>Réception</th>
            <th>Date limite</th>
            <th>Décision</th>
            <th>Commentaire</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="lot in lots" :key="lot.id_lot">
            <td>{{ lot.produit_code }} · {{ lot.produit_nom }}</td>
            <td>{{ lot.quantite }} {{ lot.unite }}</td>
            <td>{{ lot.reference_br }}</td>
            <td>{{ lot.date_limite }}</td>
            <td>
              <select v-model="decisions[lot.id_lot]" :aria-label="`Décision pour ${lot.produit_nom}`">
                <option :value="undefined" disabled>Choisir…</option>
                <option value="REMIS_EN_STOCK">Remettre en stock</option>
                <option value="RETOURNE">Retourner</option>
                <option value="REBUT">Mettre au rebut</option>
              </select>
            </td>
            <td>
              <textarea
                v-model="commentaires[lot.id_lot]"
                :aria-label="`Commentaire pour ${lot.produit_nom}`"
                rows="2"
              />
            </td>
            <td>
              <button
                type="button"
                :disabled="lotEnTraitement !== null"
                @click="sortir(lot)"
              >
                {{ lotEnTraitement === lot.id_lot ? 'Traitement…' : 'Valider' }}
              </button>
            </td>
          </tr>
          <tr v-if="lots.length === 0">
            <td colspan="7">Aucun lot en cours de quarantaine.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </main>
</template>

<style scoped>
.page-quarantaine {
  display: grid;
  gap: 1rem;
  padding: 1.5rem;
}

.tableau-quarantaine {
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

textarea {
  min-width: 12rem;
}

.erreur {
  color: #a61b1b;
}
</style>
