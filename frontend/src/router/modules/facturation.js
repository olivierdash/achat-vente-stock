export default {
  path: '/facturation',
  component: () => import('@/layouts/DashboardLayout.vue'), // Ou votre layout par défaut
  children: [
    {
      path: '',
      name: 'FacturesListe',
      component: () => import('@/views/facturation/FacturesListe.vue')
    },
    {
      path: 'saisie',
      name: 'FactureFormulaire',
      component: () => import('@/views/facturation/FactureFormulaire.vue')
    },
    {
      path: ':id',
      name: 'FactureDetail',
      component: () => import('@/views/facturation/FactureDetail.vue'),
      props: true
    }
  ]
};
