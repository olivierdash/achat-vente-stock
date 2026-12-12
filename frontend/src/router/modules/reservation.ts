import { h } from 'vue'
import { RouterView } from 'vue-router'
import ReservationsListe from '@/views/stock/ReservationsListe.vue'
import ReservationFormulaire from '@/views/stock/ReservationFormulaire.vue'

export default {
  path: '/stock/reservations',
  component: { render: () => h(RouterView) },
  children: [
    {
      path: '',
      name: 'ReservationsListe',
      component: ReservationsListe
    },
    {
      path: 'nouvelle',
      name: 'ReservationFormulaire',
      component: ReservationFormulaire
    }
  ]
}
