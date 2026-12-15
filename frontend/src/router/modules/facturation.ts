import { h, type Component } from 'vue';
import { RouterView } from 'vue-router';

const pages = import.meta.glob('../../views/facturation/*.vue');

export default {
  path: '/facturation',
  component: { render: () => h(RouterView) },
  children: [
    {
      path: '',
      name: 'FacturesListe',
      component: pages['../../views/facturation/FacturesListe.vue'] as unknown as Component
    },
    {
      path: 'saisie',
      name: 'FactureFormulaire',
      component: pages['../../views/facturation/FactureFormulaire.vue'] as unknown as Component
    },
    {
      path: ':id(\\d+)',
      name: 'FactureDetail',
      component: pages['../../views/facturation/FactureDetail.vue'] as unknown as Component,
      props: true
    },
    {
      path: 'notifications',
      name: 'NotificationsListe',
      component: pages['../../views/facturation/NotificationsListe.vue'] as unknown as Component
    },
    {
      path: 'audit',
      name: 'AuditListe',
      component: pages['../../views/facturation/AuditListe.vue'] as unknown as Component
    }
  ]
};