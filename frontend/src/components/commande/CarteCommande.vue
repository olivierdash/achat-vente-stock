<script setup lang="ts">
defineProps<{ titre?: string }>()
</script>

<template>
  <section class="bg-white border border-slate-200 rounded-xl shadow-sm mb-5 overflow-hidden">
    <h2 v-if="titre" class="px-5 py-3 text-sm font-semibold text-slate-700 bg-slate-50 border-b border-slate-200">
      {{ titre }}
    </h2>
    <div class="p-5">
      <slot />
    </div>
  </section>
</template>