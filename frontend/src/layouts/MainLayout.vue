<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { menusVisibles } from '@/utils/permissions'

const auth = useAuthStore()
const router = useRouter()

const menus = computed(() => menusVisibles(auth.role))

const entrees = {
  socle:       { label: 'Administration', to: '/departements' },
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
        <template v-for="cle in menus" :key="cle">
          <!-- Menu spécial pour le socle -->
          <div v-if="cle === 'socle'" class="menu-groupe">
            <div class="lien-titre">Administration</div>
            <template v-if="auth.role === 'DG'">
              <RouterLink to="/departements" class="lien lien--sous" active-class="lien--actif">Départements</RouterLink>
              <RouterLink to="/utilisateurs" class="lien lien--sous" active-class="lien--actif">Utilisateurs</RouterLink>
              <RouterLink to="/parametres" class="lien lien--sous" active-class="lien--actif">Paramètres</RouterLink>
            </template>
            <template v-if="auth.role === 'ACHAT'">
              <RouterLink to="/categories" class="lien lien--sous" active-class="lien--actif">Catégories</RouterLink>
              <RouterLink to="/produits" class="lien lien--sous" active-class="lien--actif">Produits</RouterLink>
              <RouterLink to="/fournisseurs" class="lien lien--sous" active-class="lien--actif">Fournisseurs</RouterLink>
            </template>
          </div>
          <!-- Autres menus -->
          <RouterLink
            v-else
            :to="entrees[cle].to"
            class="lien"
            active-class="lien--actif"
          >
            {{ entrees[cle].label }}
          </RouterLink>
        </template>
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
  overflow-y: auto;
}
.lien {
  padding: 0.8rem 1.2rem;
  color: #cbd5e1;
  text-decoration: none;
  transition: background 0.2s;
  display: block;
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

/* Sous-menu */
.menu-groupe {
  margin-bottom: 0.5rem;
}
.lien-titre {
  padding: 0.8rem 1.2rem 0.4rem;
  font-size: 0.75rem;
  text-transform: uppercase;
  color: #94a3b8;
  font-weight: bold;
  letter-spacing: 0.05em;
}
.lien--sous {
  padding-left: 2rem !important;
  font-size: 0.9rem;
}
</style>