<script setup lang="ts">
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { menu } from './menu'

const auth = useAuthStore()

const menuVisible = computed(() =>
    menu
        .map((groupe) => ({
            ...groupe,
            items: groupe.items.filter((item) =>
                item.roles.includes(auth.role as string)
            ),
        }))
        .filter((groupe) => groupe.items.length > 0)
)
</script>

<template>
    <aside class="sidebar">
        <div class="sidebar-titre">Mon application</div>

        <nav>
            <section v-for="groupe in menuVisible" :key="groupe.titre" class="groupe">
                <h3>{{ groupe.titre }}</h3>
                <RouterLink v-for="item in groupe.items" :key="item.to" :to="item.to" exact-active-class="actif"
                    class="lien">
                    {{ item.libelle }}
                </RouterLink>
            </section>
        </nav>
    </aside>
</template>

<style scoped>
.sidebar {
    width: 240px;
    background: #1f2937;
    color: #e5e7eb;
    padding: 1rem;
    overflow-y: auto;
}

.sidebar-titre {
    font-size: 1.1rem;
    font-weight: bold;
    margin-bottom: 1.5rem;
}

.groupe {
    margin-bottom: 1.25rem;
}

.groupe h3 {
    font-size: 0.7rem;
    text-transform: uppercase;
    color: #9ca3af;
    margin: 0 0 0.5rem;
}

.lien {
    display: block;
    padding: 0.5rem 0.75rem;
    border-radius: 6px;
    color: inherit;
    text-decoration: none;
}

.lien:hover {
    background: #374151;
}

.lien.actif {
    background: #2563eb;
    color: white;
}
</style>