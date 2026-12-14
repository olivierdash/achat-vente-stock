<script setup lang="ts">
defineProps<{ titre: string; soustitre?: string }>()
</script>

<template>
  <div class="max-w-6xl mx-auto p-6">
    <header class="flex flex-wrap items-start justify-between gap-3 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-slate-800">{{ titre }}</h1>
        <p v-if="soustitre" class="text-sm text-slate-500 mt-1">{{ soustitre }}</p>
      </div>
      <div class="flex items-center gap-2">
        <slot name="actions" />
      </div>
    </header>

    <slot />
  </div>
</template>