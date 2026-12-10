<script setup>
const props = defineProps({
  ouvert:           { type: Boolean, default: false },
  titre:            { type: String, default: 'Confirmer' },
  message:          { type: String, default: '' },
  libelleConfirmer: { type: String, default: 'Confirmer' },
  libelleAnnuler:   { type: String, default: 'Annuler' },
  variante:         { type: String, default: 'normale' } // 'normale' | 'danger'
})

const emit = defineEmits(['confirmer', 'annuler'])

function fermer() {
  emit('annuler')
}
</script>

<template>
  <Teleport to="body">
    <div v-if="ouvert" class="voile" @click.self="fermer">
      <div class="boite" role="dialog" aria-modal="true" :aria-label="titre">
        <header class="entete">
          <h2 class="titre">{{ titre }}</h2>
        </header>

        <div class="corps">
          <slot>
            <p class="message">{{ message }}</p>
          </slot>
        </div>

        <footer class="pied">
          <button type="button" class="btn btn--annuler" @click="fermer">
            {{ libelleAnnuler }}
          </button>
          <button
            type="button"
            class="btn"
            :class="variante === 'danger' ? 'btn--danger' : 'btn--ok'"
            @click="emit('confirmer')"
          >
            {{ libelleConfirmer }}
          </button>
        </footer>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.voile {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 1rem;
}
.boite {
  background: #fff;
  border-radius: 8px;
  width: 100%;
  max-width: 460px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
  display: flex;
  flex-direction: column;
}
.entete {
  padding: 1rem 1.25rem 0.5rem;
}
.titre {
  margin: 0;
  font-size: 1.1rem;
}
.corps {
  padding: 0.25rem 1.25rem 1rem;
  color: #333;
}
.message {
  margin: 0;
  line-height: 1.4;
}
.pied {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  padding: 0.75rem 1.25rem 1.25rem;
}
.btn {
  border: none;
  padding: 0.5rem 0.9rem;
  border-radius: 5px;
  cursor: pointer;
  font-size: 0.9rem;
}
.btn--annuler {
  background: #eee;
  color: #333;
}
.btn--ok {
  background: #2563eb;
  color: #fff;
}
.btn--danger {
  background: #c62828;
  color: #fff;
}
.btn:hover { filter: brightness(0.95); }
</style>