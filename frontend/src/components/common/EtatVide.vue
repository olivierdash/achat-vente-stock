<script setup>
defineProps({
  message: { type: String, default: 'Aucun résultat.' },
  icone:   { type: String, default: '—' }
})
</script>

<template>
  <div class="etat-vide" role="status">
    <div class="icone" aria-hidden="true">{{ icone }}</div>
    <p class="message">{{ message }}</p>
    <slot />
  </div>
</template>

<style scoped>
.etat-vide {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 2.5rem 1rem;
  color: #777;
  text-align: center;
}
.icone {
  font-size: 2.5rem;
  line-height: 1;
}
.message {
  margin: 0;
  font-size: 0.95rem;
}
</style>