<script setup>
import { computed } from 'vue'
import { formatQuantite } from '@/utils/format'

const props = defineProps({
  valeur: { type: [String, Number], default: null },
  unite:  { type: String, default: '' }
})

const affiche = computed(() => formatQuantite(props.valeur, props.unite))
</script>

<template>
  <span class="quantite">{{ affiche }}</span>
</template>

<style scoped>
.quantite {
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}
</style>