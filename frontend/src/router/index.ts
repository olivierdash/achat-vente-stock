import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import Connexion from '@/views/socle/Connexion.vue'
import Introuvable from '@/views/socle/Introuvable.vue'
import { demandeRoutes } from './modules/demande'

// Import des routes des modules
import { socleRoutes } from './modules/socle'
import { commandeRoutes } from './modules/commande'
import facturationRoutes from './modules/facturation'
import stockRoutes, { quarantaineRoute, reclamationsRoute } from './modules/stock'

const routes: RouteRecordRaw[] = [
  { path: '/', redirect: '/connexion' },
  
  { 
    path: '/connexion', 
    name: 'connexion', 
    component: Connexion,
    meta: { public: true }
  },

  // Routes des modules
  ...socleRoutes,
  ...demandeRoutes,
  ...commandeRoutes,
  stockRoutes,
  quarantaineRoute,
  reclamationsRoute,
  facturationRoutes as unknown as RouteRecordRaw,
  
  // Route 404 par défaut
  { 
    path: '/:pathMatch(.*)*', 
    name: 'introuvable', 
    component: Introuvable
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach((to) => {
  const auth = useAuthStore()
  
  if (to.meta.public) return true
  
  if (!auth.estConnecte) {
    return { name: 'connexion', query: { redirect: to.fullPath } }
  }
  
  if (to.meta.roles && !(to.meta.roles as string[]).includes(auth.role as string)) {
    return { name: 'introuvable' }
  }
  
  return true
})

export default router