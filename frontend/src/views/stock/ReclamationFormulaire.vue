<script setup lang="ts">
import { ref } from 'vue'
import { reclamationApi, type TypeReclamation } from '@/api/reclamation'

const props = defineProps<{
  idBcLigne: number
  produitNom: string
  unite: string
}>()
const emit = defineEmits<{
  fermer: []
  cree: []
}>()

const type = ref<TypeReclamation>('DETERIORATION')
const commentaire = ref('')
const quantite = ref('')
const chargement = ref(false)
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

  return 'Impossible d’enregistrer la réclamation.'
}

async function enregistrer(): Promise<void> {
  if (commentaire.value.trim() === '') {
    erreur.value = 'Le commentaire est obligatoire.'
    return
  }

  chargement.value = true
  erreur.value = null

  try {
    await reclamationApi.creer({
      id_bc_ligne: props.idBcLigne,
      type: type.value,
      commentaire: commentaire.value.trim(),
      quantite: quantite.value.trim() || null
    })
    emit('cree')
    emit('fermer')
  } catch (erreurInconnue: unknown) {
    erreur.value = messageErreur(erreurInconnue)
  } finally {
    chargement.value = false
  }
}
</script>

<template>
  <div class="voile" role="presentation" @click.self="emit('fermer')">
    <section class="fenetre" role="dialog" aria-modal="true" aria-labelledby="titre-reclamation">
      <header class="entete">
        <h2 id="titre-reclamation">Nouvelle réclamation</h2>
        <button type="button" aria-label="Fermer" @click="emit('fermer')">×</button>
      </header>

      <p>Ligne {{ idBcLigne }} · {{ produitNom }}</p>

      <form class="formulaire" @submit.prevent="enregistrer">
        <label>
          Type
          <select v-model="type">
            <option value="DETERIORATION">Détérioration</option>
            <option value="MAUVAISE_QUALITE">Mauvaise qualité</option>
            <option value="AUTRE">Autre</option>
          </select>
        </label>

        <label>
          Quantité concernée ({{ unite }}, facultative)
          <input v-model="quantite" type="number" min="0.001" step="0.001">
        </label>

        <label>
          Commentaire
          <textarea v-model="commentaire" rows="4" required />
        </label>

        <p v-if="erreur" class="erreur" role="alert">{{ erreur }}</p>

        <footer>
          <button type="button" :disabled="chargement" @click="emit('fermer')">Annuler</button>
          <button type="submit" :disabled="chargement">
            {{ chargement ? 'Enregistrement…' : 'Enregistrer' }}
          </button>
        </footer>
      </form>
    </section>
  </div>
</template>

<style scoped>
.voile {
  position: fixed;
  inset: 0;
  z-index: 20;
  display: grid;
  place-items: center;
  padding: 1rem;
  background: rgb(15 23 42 / 55%);
}

.fenetre {
  width: min(100%, 34rem);
  padding: 1.25rem;
  border-radius: 0.6rem;
  background: white;
  box-shadow: 0 1rem 3rem rgb(15 23 42 / 25%);
}

.entete,
footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.entete h2 {
  margin: 0;
}

.formulaire,
.formulaire label {
  display: grid;
  gap: 0.6rem;
}

.formulaire {
  gap: 1rem;
}

input,
select,
textarea {
  width: 100%;
  padding: 0.5rem;
}

.erreur {
  color: #a61b1b;
}
</style>
