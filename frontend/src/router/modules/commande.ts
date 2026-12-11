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
]

export default commandeRoutes