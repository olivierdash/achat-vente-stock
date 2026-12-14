import { createRouter, createWebHistory } from 'vue-router';
// 1. IMPORTATION CONVENTIONNELLE DE VOTRE MODULE
import facturationRoutes from './modules/facturation.js';

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      redirect: '/facturation'
    },
    facturationRoutes
  ]
});

export default router;
