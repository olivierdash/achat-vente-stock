<script setup lang="ts">
import { ref, watch } from 'vue'
import { modifierParametre } from '@/api/socle'

type Parametre = { cle: string; description: string; valeur: string }

const props = defineProps<{ parametre: Parametre | null }>()
const emit = defineEmits<{
  (e: 'fermer'): void
  (e: 'modifie'): void
}>()

const valeur = ref('')
const enregistrement = ref(false)
const erreur = ref('')

watch(
  () => props.parametre,
  (p) => {
    valeur.value = p?.valeur ?? ''
    erreur.value = ''
  },
  { immediate: true }
)

const fermer = () => {
  if (enregistrement.value) return
  emit('fermer')
}

const enregistrer = async () => {
  if (!props.parametre) return
  if (valeur.value === props.parametre.valeur) {
    emit('fermer')
    return
  }
  enregistrement.value = true
  erreur.value = ''
  try {
    await modifierParametre(props.parametre.cle, valeur.value)
    emit('modifie')
  } catch (e: any) {
    erreur.value = e?.message ?? 'Erreur lors de la modification.'
  } finally {
    enregistrement.value = false
  }
}
</script>

<template>
  <div class="fond" @click.self="fermer">
    <div class="modale" role="dialog" aria-modal="true">
      <h2>Modifier le paramètre</h2>

      <dl class="details">
        <dt>Clé</dt>
        <dd><code>{{ parametre?.cle }}</code></dd>
        <dt>Description</dt>
        <dd>{{ parametre?.description || '—' }}</dd>
      </dl>

      <label class="champ">
        <span>Valeur</span>
        <input
          v-model="valeur"
          type="text"
          :disabled="enregistrement"
          @keyup.enter="enregistrer"
          autofocus
        />
      </label>

      <p v-if="erreur" class="erreur">{{ erreur }}</p>

      <div class="actions">
        <button type="button" class="btn-annuler" :disabled="enregistrement" @click="fermer">
          Annuler
        </button>
        <button type="button" class="btn-valider" :disabled="enregistrement" @click="enregistrer">
          {{ enregistrement ? 'Enregistrement…' : 'Enregistrer' }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.fond {
  position: fixed; inset: 0; background: rgba(0, 0, 0, 0.45);
  display: flex; align-items: center; justify-content: center; z-index: 50;
}
.modale {
  background: #fff; border-radius: 8px; padding: 1.5rem;
  width: 420px; max-width: 90vw;
}
h2 { margin: 0 0 1rem; font-size: 1.15rem; }
.details { display: grid; grid-template-columns: auto 1fr; gap: 0.4rem 0.8rem; margin: 0 0 1rem; font-size: 0.9rem; }
.details dt { color: #6b7280; }
.details dd { margin: 0; }
code { background: #f3f4f6; padding: 0.1rem 0.35rem; border-radius: 3px; font-size: 0.85rem; }
.champ { display: block; margin-bottom: 1rem; }
.champ span { display: block; font-size: 0.85rem; color: #374151; margin-bottom: 0.3rem; }
.champ input {
  width: 100%; padding: 0.5rem 0.6rem; border: 1px solid #d1d5db;
  border-radius: 6px; font-size: 0.95rem; box-sizing: border-box;
}
.champ input:disabled { background: #f9fafb; }
.erreur { color: #b91c1c; font-size: 0.85rem; margin: 0 0 0.75rem; }
.actions { display: flex; justify-content: flex-end; gap: 0.5rem; }
button { padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.9rem; cursor: pointer; border: 1px solid transparent; }
.btn-annuler { background: #f3f4f6; color: #374151; border-color: #d1d5db; }
.btn-valider { background: #2563eb; color: #fff; }
button:disabled { opacity: 0.6; cursor: not-allowed; }
</style>