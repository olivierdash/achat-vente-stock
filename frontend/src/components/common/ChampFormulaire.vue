<script setup>
defineProps({
  label:    { type: String, required: true },
  erreur:   { type: String, default: '' },
  requis:   { type: Boolean, default: false },
  aide:     { type: String, default: '' },
  idChamp:  { type: String, default: '' }
})
</script>

<template>
  <div class="champ" :class="{ 'champ--erreur': !!erreur }">
    <label :for="idChamp" class="label">
      {{ label }}
      <span v-if="requis" class="requis" aria-hidden="true">*</span>
    </label>

    <slot />

    <p v-if="aide && !erreur" class="aide">{{ aide }}</p>
    <p v-if="erreur" class="erreur" role="alert">{{ erreur }}</p>
  </div>
</template>

<style scoped>
.champ {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  margin-bottom: 0.9rem;
}
.label {
  font-size: 0.85rem;
  font-weight: 600;
  color: #333;
}
.requis {
  color: #c00;
  margin-left: 0.15rem;
}
.aide {
  margin: 0;
  font-size: 0.78rem;
  color: #666;
}
.erreur {
  margin: 0;
  font-size: 0.78rem;
  color: #c00;
}
.champ--erreur :deep(input),
.champ--erreur :deep(select),
.champ--erreur :deep(textarea) {
  border-color: #c00;
  outline-color: #c00;
}
</style>