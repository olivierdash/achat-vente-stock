import { h } from 'vue'
import { RouterView } from 'vue-router'
import StockListe from '@/views/stock/StockListe.vue'
import StockProduitDetail from '@/views/stock/StockProduitDetail.vue'
import QuarantaineListe from '@/views/stock/QuarantaineListe.vue'
import ReclamationsListe from '@/views/stock/ReclamationsListe.vue'

export default {
  path: '/stock',
  component: { render: () => h(RouterView) },
  meta: { roles: ['ACHAT', 'DG', 'MAGASINIER'] },
  children: [
    {
      path: '',
      name: 'StockListe',
      component: StockListe
    },
    {
      path: ':idProduit',
      name: 'StockProduitDetail',
      component: StockProduitDetail,
      props: true
    }
  ]
}

export const quarantaineRoute = {
  path: '/quarantaine',
  name: 'QuarantaineListe',
  component: QuarantaineListe,
  meta: { roles: ['MAGASINIER', 'DG'] }
}

export const reclamationsRoute = {
  path: '/reclamations',
  name: 'ReclamationsListe',
  component: ReclamationsListe,
  meta: { roles: ['ACHAT', 'DG', 'FINANCE', 'MAGASINIER'] }
}
