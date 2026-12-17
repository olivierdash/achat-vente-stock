<script setup lang="ts">
import DemandeFormulaire from '@/views/demande/DemandeFormulaire.vue'
</script>

<template>
  <DemandeFormulaire />
</template>

<style>
:root {
  color: #132b25;
  background: #f4f8f6;
  font-family:
    Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI',
    sans-serif;
  font-synthesis: none;
  text-rendering: optimizeLegibility;
}

* {
  box-sizing: border-box;
}

body {
  margin: 0;
  min-width: 320px;
  min-height: 100vh;
  background:
    radial-gradient(circle at 8% 0%, #e2f1ec 0, transparent 32rem),
    #f4f8f6;
}

button,
input,
select,
textarea {
  font-family: inherit;
}
</style>
