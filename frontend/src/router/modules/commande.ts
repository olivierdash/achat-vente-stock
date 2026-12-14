import type { RouteRecordRaw } from 'vue-router'

export const commandeRoutes: RouteRecordRaw[] = [
  {
    path: '/bons-commande',
    name: 'bons-commande',
    component: () => import('@/views/commande/BonsCommandeListe.vue'),
    meta: { roles: ['ACHAT', 'DG', 'FINANCE', 'MAGASINIER'] },
  },
  {
    path: '/bons-commande/:id(\\d+)',
    name: 'bon-commande-detail',
    component: () => import('@/views/commande/BonCommandeDetail.vue'),
    meta: { roles: ['ACHAT', 'DG', 'FINANCE', 'MAGASINIER'] },
  },
  {
    path: '/bons-livraison/nouveau',
    name: 'bon-livraison-formulaire',
    component: () => import('@/views/commande/BonLivraisonFormulaire.vue'),
    meta: { roles: ['ACHAT', 'MAGASINIER'] },
  },
  {
    path: '/bons-reception/nouveau',
    name: 'bon-reception-formulaire',
    component: () => import('@/views/commande/BonReceptionFormulaire.vue'),
    meta: { roles: ['MAGASINIER'] },
  },
  {
    path: '/bons-retour',
    name: 'bons-retour',
    component: () => import('@/views/commande/BonsRetourListe.vue'),
    meta: { roles: ['ACHAT', 'DG', 'FINANCE', 'MAGASINIER'] },
  },
  {
    path: '/bons-retour/:id(\\d+)',
    name: 'bon-retour-detail',
    component: () => import('@/views/commande/BonRetourDetail.vue'),
    meta: { roles: ['ACHAT', 'DG', 'FINANCE', 'MAGASINIER'] },
  },
  {
    path: '/reliquats',
    name: 'reliquats',
    component: () => import('@/views/commande/ReliquatsListe.vue'),
    meta: { roles: ['ACHAT', 'DG'] },
  },
]

export default commandeRoutes