<script setup lang="ts">
import { computed } from 'vue'
import type { SaisieReception } from '@/api/commande'

const props = defineProps<{ saisie: SaisieReception; unite: string }>()

// Affichage uniquement : en millièmes d'unité pour éviter les erreurs de virgule flottante.
function milliemes(v: string): number {
  const n = Number.parseFloat((v ?? '').replace(',', '.'))
  return Number.isFinite(n) ? Math.round(n * 1000) : 0
}

const recue = computed(() => milliemes(props.saisie.quantite_recue))
const somme = computed(
  () =>
    milliemes(props.saisie.quantite_acceptee) +
    milliemes(props.saisie.quantite_quarantaine) +
    milliemes(props.saisie.quantite_refusee_qualite) +
    milliemes(props.saisie.quantite_refusee_surplus),
)
const coherent = computed(() => somme.value === recue.value)
const ecart = computed(() => ((recue.value - somme.value) / 1000).toFixed(3))
</script>

<template>
  <p class="text-sm" :class="coherent ? 'text-green-700' : 'text-red-600'">
    <template v-if="coherent">Répartition complète : {{ (recue / 1000).toFixed(3) }} {{ unite }} reçus.</template>
    <template v-else>
      Il reste {{ ecart }} {{ unite }} à répartir
      (reçu {{ (recue / 1000).toFixed(3) }}, réparti {{ (somme / 1000).toFixed(3) }}).
    </template>
  </p>
</template>