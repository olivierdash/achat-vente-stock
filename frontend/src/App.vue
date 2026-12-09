<script setup lang="ts">
import { ref } from 'vue'
import DemandeFormulaire from '@/views/demande/DemandeFormulaire.vue'
import ValidationsListe from '@/views/demande/ValidationsListe.vue'

type Onglet = 'creation' | 'validation'

const onglet = ref<Onglet>('creation')
</script>

<template>
  <div class="application">
    <nav class="onglets" aria-label="Navigation du module Demande">
      <button
        type="button"
        :class="{ actif: onglet === 'creation' }"
        @click="onglet = 'creation'"
      >
        Nouvelle demande
      </button>
      <button
        type="button"
        :class="{ actif: onglet === 'validation' }"
        @click="onglet = 'validation'"
      >
        Validations
      </button>
    </nav>

    <DemandeFormulaire v-if="onglet === 'creation'" />
    <ValidationsListe v-else />
  </div>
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

.onglets {
  display: flex;
  gap: 0.4rem;
  justify-content: center;
  padding: 1.25rem 1rem 0;
}

.onglets button {
  border: 1px solid #cbdad5;
  border-radius: 999px;
  background: #ffffff;
  color: #536862;
  cursor: pointer;
  font-weight: 700;
  padding: 0.55rem 1.1rem;
}

.onglets button.actif {
  border-color: #21705a;
  background: #21705a;
  color: #ffffff;
}
</style>
