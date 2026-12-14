<script setup>
defineProps({
  texte: { type: String, default: 'Chargement…' }
})
</script>

<template>
  <div class="chargement" role="status" aria-live="polite">
    <span class="spinner" aria-hidden="true"></span>
    <span class="texte">{{ texte }}</span>
  </div>
</template>

<style scoped>
.chargement {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.6rem;
  padding: 1.5rem;
  color: #555;
  font-size: 0.95rem;
}
.spinner {
  width: 18px;
  height: 18px;
  border: 2px solid #ccc;
  border-top-color: #333;
  border-radius: 50%;
  animation: tourner 0.8s linear infinite;
}
@keyframes tourner {
  to { transform: rotate(360deg); }
}
</style>