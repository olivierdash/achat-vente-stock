<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{ statut: string }>()

const styles: Record<string, string> = {
  EMIS: 'bg-blue-100 text-blue-800',
  PARTIELLEMENT_RECU: 'bg-amber-100 text-amber-800',
  RECU: 'bg-green-100 text-green-800',
  CLOTURE: 'bg-slate-200 text-slate-700',
  CLOTUREE: 'bg-slate-200 text-slate-700',
  ANNULE: 'bg-red-100 text-red-800',
  ANNULEE: 'bg-red-100 text-red-800',
  OUVERTE: 'bg-blue-100 text-blue-800',
  PROPOSE: 'bg-amber-100 text-amber-800',
  ACCEPTE: 'bg-blue-100 text-blue-800',
  REFUSE: 'bg-red-100 text-red-800',
  BROUILLON: 'bg-slate-100 text-slate-700',
  VALIDE: 'bg-green-100 text-green-800',
}

const libelles: Record<string, string> = {
  EMIS: 'Émis',
  PARTIELLEMENT_RECU: 'Partiellement reçu',
  RECU: 'Reçu',
  CLOTURE: 'Clôturé',
  CLOTUREE: 'Clôturée',
  ANNULE: 'Annulé',
  ANNULEE: 'Annulée',
  OUVERTE: 'Ouverte',
  PROPOSE: 'Proposé',
  ACCEPTE: 'Accepté',
  REFUSE: 'Refusé (surplus gardé)',
  BROUILLON: 'Brouillon',
  VALIDE: 'Validé',
}

const classe = computed(() => styles[props.statut] ?? 'bg-slate-100 text-slate-700')
const texte = computed(() => libelles[props.statut] ?? props.statut)
</script>

<template>
  <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap" :class="classe">
    {{ texte }}
  </span>
</template>