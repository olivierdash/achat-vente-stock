import { h } from 'vue'
import { RouterView } from 'vue-router'
import StockListe from '@/views/stock/StockListe.vue'
import StockProduitDetail from '@/views/stock/StockProduitDetail.vue'

export default {
  path: '/stock',
  component: { render: () => h(RouterView) },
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
