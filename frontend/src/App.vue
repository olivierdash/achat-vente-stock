<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AppSidebar from '@/components/AppSidebar.vue'

const route = useRoute()
const auth = useAuthStore()

const afficherSidebar = computed(() => {
  if (!auth.estConnecte) return false
  if (route.meta.public) return false
  return true
})
</script>

<template>
  <div v-if="afficherSidebar" class="layout">
    <AppSidebar />
    <main class="contenu">
      <RouterView />
    </main>
  </div>
  <RouterView v-else />
</template>

<style>
.layout {
  display: flex;
  min-height: 100vh;
}
.contenu {
  flex: 1;
  padding: 1.5rem;
}
</style>
