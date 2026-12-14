<script setup lang="ts">
import { onMounted, ref } from 'vue'
import {
  reclamationApi,
  type Reclamation,
  type StatutReclamation,
  type TypeReclamation
} from '@/api/reclamation'

const reclamations = ref<Reclamation[]>([])
const statuts = ref<Record<number, StatutReclamation | undefined>>({})
const resolutions = ref<Record<number, string | undefined>>({})
const chargement = ref(false)
const erreur = ref<string | null>(null)

function libelleType(type: TypeReclamation): string {
  const libelles: Record<TypeReclamation, string> = {
    DETERIORATION: 'Détérioration',
    MAUVAISE_QUALITE: 'Mauvaise qualité',
    AUTRE: 'Autre'
  }

  return libelles[type]
}

function libelleStatut(statut: StatutReclamation): string {
  const libelles: Record<StatutReclamation, string> = {
    OUVERTE: 'Ouverte',
    EN_COURS: 'En cours',
    RESOLUE: 'Résolue',
    REJETEE: 'Rejetée'
  }

  return libelles[statut]
}

function messageErreur(erreurInconnue: unknown): string {
  if (
    typeof erreurInconnue === 'object'
    && erreurInconnue !== null
    && 'message' in erreurInconnue
    && typeof erreurInconnue.message === 'string'
  ) {
    return erreurInconnue.message
  }

  return 'Impossible de charger les réclamations.'
}

async function charger(): Promise<void> {
  chargement.value = true
  erreur.value = null

  try {
    reclamations.value = await reclamationApi.lister()
  } catch (erreurInconnue: unknown) {
    erreur.value = messageErreur(erreurInconnue)
  } finally {
    chargement.value = false
  }
}

async function changerStatut(reclamation: Reclamation): Promise<void> {
  const statut = statuts.value[reclamation.id_reclamation]
  if (!statut) {
    erreur.value = 'Choisissez un statut.'
    return
  }

  chargement.value = true
  erreur.value = null

  try {
    const resolution = resolutions.value[reclamation.id_reclamation]?.trim() || null
    await reclamationApi.changerStatut(reclamation.id_reclamation, statut, resolution)
    reclamation.statut = statut
    reclamation.resolution = resolution
    reclamation.date_resolution = ['RESOLUE', 'REJETEE'].includes(statut)
      ? new Date().toISOString()
      : null
  } catch (erreurInconnue: unknown) {
    erreur.value = messageErreur(erreurInconnue)
  } finally {
    chargement.value = false
  }
}

onMounted(charger)
</script>

<template>
  <main class="page-reclamations">
    <RouterLink :to="{ name: 'bons-commande' }">Retour aux commandes</RouterLink>
    <h1>Réclamations</h1>

    <p v-if="chargement" role="status">Chargement des réclamations…</p>
    <p v-if="erreur" class="erreur" role="alert">{{ erreur }}</p>

    <div v-if="!chargement" class="tableau">
      <table>
        <thead>
          <tr>
            <th>N°</th>
            <th>Commande</th>
            <th>Ligne</th>
            <th>Produit</th>
            <th>Type</th>
            <th>Quantité</th>
            <th>Commentaire</th>
            <th>Auteur</th>
            <th>Statut / résolution</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="reclamation in reclamations" :key="reclamation.id_reclamation">
            <td>{{ reclamation.id_reclamation }}</td>
            <td>{{ reclamation.reference_bc }} ({{ reclamation.id_bc }})</td>
            <td>{{ reclamation.id_bc_ligne }}</td>
            <td>{{ reclamation.produit_nom }}</td>
            <td>{{ libelleType(reclamation.type) }}</td>
            <td>{{ reclamation.quantite_concernee || '—' }} {{ reclamation.unite }}</td>
            <td>{{ reclamation.commentaire }}</td>
            <td>{{ reclamation.auteur_nom }}</td>
            <td>
              <form class="form-statut" @submit.prevent="changerStatut(reclamation)">
                <select v-model="statuts[reclamation.id_reclamation]" :disabled="chargement">
                  <option :value="undefined" disabled>{{ libelleStatut(reclamation.statut) }}</option>
                  <option value="OUVERTE">Ouverte</option>
                  <option value="EN_COURS">En cours</option>
                  <option value="RESOLUE">Résolue</option>
                  <option value="REJETEE">Rejetée</option>
                </select>
                <input
                  v-model="resolutions[reclamation.id_reclamation]"
                  type="text"
                  placeholder="Résolution / note"
                  :disabled="chargement"
                >
                <button type="submit" :disabled="chargement">Mettre à jour</button>
              </form>
            </td>
          </tr>
          <tr v-if="reclamations.length === 0">
            <td colspan="9">Aucune réclamation enregistrée.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </main>
</template>

<style scoped>
.page-reclamations {
  display: grid;
  gap: 1rem;
  padding: 1.5rem;
}

.tableau {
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
  vertical-align: top;
}

.form-statut {
  display: grid;
  min-width: 13rem;
  gap: 0.4rem;
}

.erreur {
  color: #a61b1b;
}
</style>
