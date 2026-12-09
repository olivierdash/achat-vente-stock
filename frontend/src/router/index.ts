import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import ConnexionTest from '@/views/socle/ConnexionTest.vue'
import IntrouvableTest from '@/views/socle/IntrouvableTest.vue'

const routes: RouteRecordRaw[] = [
  { path: '/', redirect: '/connexion' },
  
  // Route temporaire pour tester, en attendant la vraie Connexion.vue d'ecrans-socle
  { 
    path: '/connexion', 
    name: 'connexion', 
    component: ConnexionTest,
    meta: { public: true }
  },

  // Les routes des modules seront ajoutées ici plus tard
  
  // Route 404 par défaut
  { 
    path: '/:pathMatch(.*)*', 
    name: 'introuvable', 
    component: IntrouvableTest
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