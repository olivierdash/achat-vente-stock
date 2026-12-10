import { h } from 'vue';
import { RouterView } from 'vue-router';

// Vite scanne et pré-charge automatiquement vos 5 composants d'un coup de manière transparente
const pages = import.meta.glob('../../views/facturation/*.vue');

export default {
  path: '/facturation',
  component: { render: () => h(RouterView) },
  children: [
    {
      path: '',
      name: 'FacturesListe',
      component: pages['../../views/facturation/FacturesListe.vue']
    },
    {
      path: 'saisie',
      name: 'FactureFormulaire',
      component: pages['../../views/facturation/FactureFormulaire.vue']
    },
    {
      path: ':id',
      name: 'FactureDetail',
      component: pages['../../views/facturation/FactureDetail.vue'],
      props: true
    },
    {
      path: 'notifications',
      name: 'NotificationsListe',
      component: pages['../../views/facturation/NotificationsListe.vue']
    },
    {
      path: 'audit',
      name: 'AuditListe',
      component: pages['../../views/facturation/AuditListe.vue']
    }
  ]
};
