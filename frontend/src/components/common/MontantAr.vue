<script setup>
import { computed } from 'vue'
import { formatMontant } from '@/utils/format'

const props = defineProps({
  valeur: { type: [String, Number], default: null }
})

const affiche = computed(() => formatMontant(props.valeur))
</script>

<template>
  <span class="montant">{{ affiche }}</span>
</template>

<style scoped>
.montant {
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}
</style>