import type { RouteRecordRaw } from "vue-router";

export const socleRoutes: RouteRecordRaw[] = [
  { path: '/departements', name: 'departements', component: () => import('@/views/socle/DepartementsListe.vue'), meta: { roles: ['DG'] } },
  { path: '/utilisateurs', name: 'utilisateurs', component: () => import('@/views/socle/UtilisateursListe.vue'), meta: { roles: ['DG'] } },
  { path: '/parametres',   name: 'parametres',   component: () => import('@/views/socle/ParametresListe.vue'),   meta: { roles: ['DG'] } },
  { path: '/categories',   name: 'categories',   component: () => import('@/views/socle/CategoriesListe.vue'),   meta: { roles: ['ACHAT'] } },
  { path: '/produits',     name: 'produits',     component: () => import('@/views/socle/ProduitsListe.vue'),     meta: { roles: ['ACHAT'] } },
  { path: '/fournisseurs', name: 'fournisseurs', component: () => import('@/views/socle/FournisseursListe.vue'), meta: { roles: ['ACHAT'] } },
];
