<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { menusVisibles } from '@/utils/permissions'

const auth = useAuthStore()
const router = useRouter()

const menus = computed(() => menusVisibles(auth.role))

const entrees = {
  socle:       { label: 'Socle',       to: '/socle' },
  demande:     { label: 'Demande',     to: '/demandes-achat' },
  commande:    { label: 'Commande',    to: '/bons-commande' },
  stock:       { label: 'Stock',       to: '/stock' },
  facturation: { label: 'Facturation', to: '/factures' },
  audit:       { label: 'Audit',       to: '/audit' }
}

function deconnecter() {
  auth.deconnecter()
  router.push({ name: 'connexion' })
}
</script>

<template>
  <div class="layout">
    <aside class="menu">
      <div class="logo">Projet Achat</div>
      <nav class="navigation">
        <RouterLink
          v-for="cle in menus"
          :key="cle"
          :to="entrees[cle].to"
          class="lien"
          active-class="lien--actif"
        >
          {{ entrees[cle].label }}
        </RouterLink>
      </nav>
      <div class="pied-menu">
        <div class="utilisateur" v-if="auth.utilisateur">
          {{ auth.utilisateur.nom }} ({{ auth.role }})
        </div>
        <button class="btn-deconnexion" @click="deconnecter">
          Déconnexion
        </button>
      </div>
    </aside>

    <main class="contenu">
      <header class="entete">
        <!-- La cloche de notifications sera branchée ici par Toky -->
        <slot name="cloche" />
      </header>
      <div class="page">
        <RouterView />
      </div>
    </main>
  </div>
</template>

<style scoped>
.layout {
  display: flex;
  height: 100vh;
  font-family: sans-serif;
  background: #f4f5f7;
}
.menu {
  width: 240px;
  background: #1e293b;
  color: #fff;
  display: flex;
  flex-direction: column;
}
.logo {
  padding: 1.2rem;
  font-size: 1.2rem;
  font-weight: bold;
  border-bottom: 1px solid #334155;
  text-align: center;
}
.navigation {
  flex: 1;
  display: flex;
  flex-direction: column;
  padding: 1rem 0;
}
.lien {
  padding: 0.8rem 1.2rem;
  color: #cbd5e1;
  text-decoration: none;
  transition: background 0.2s;
}
.lien:hover {
  background: #334155;
  color: #fff;
}
.lien--actif {
  background: #2563eb;
  color: #fff;
  font-weight: 600;
  border-left: 4px solid #60a5fa;
}
.pied-menu {
  padding: 1rem;
  border-top: 1px solid #334155;
  font-size: 0.85rem;
}
.utilisateur {
  margin-bottom: 0.5rem;
  color: #94a3b8;
}
.btn-deconnexion {
  width: 100%;
  padding: 0.5rem;
  background: #ef4444;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
}
.btn-deconnexion:hover {
  background: #dc2626;
}
.contenu {
  flex: 1;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.entete {
  height: 60px;
  background: #fff;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  padding: 0 1.5rem;
}
.page {
  flex: 1;
  padding: 1.5rem;
  overflow-y: auto;
}
</style>