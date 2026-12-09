import { h } from 'vue';
import { RouterView } from 'vue-router';

export default {
  path: '/facturation',
  // Syntaxe officielle Vue 3 pour créer un conteneur de routes enfants à la volée
  component: { render: () => h(RouterView) },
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
