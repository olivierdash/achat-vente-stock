import type { RouteRecordRaw } from 'vue-router'

export const commandeRoutes: RouteRecordRaw[] = [
  { path: '/bons-commande', name: 'bons-commande', component: () => import('@/views/commande/BonsCommandeListe.vue'), meta: { roles: ['ACHAT'] } },
  { path: '/bons-commande/:id', name: 'bon-commande-detail', component: () => import('@/views/commande/BonCommandeDetail.vue'), props: true, meta: { roles: ['ACHAT'] } },
]
