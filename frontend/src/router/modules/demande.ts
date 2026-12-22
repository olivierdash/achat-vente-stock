import DemandeFormulaire from '@/views/demande/DemandeFormulaire.vue'
import ProformasSaisie from '@/views/demande/ProformasSaisie.vue'
import ValidationsListe from '@/views/demande/ValidationsListe.vue'

export const demandeRoutes = [
  {
    path: '/demandes-achat',
    name: 'DemandeFormulaire',
    component: DemandeFormulaire,
    meta: { roles: ['EMPLOYE', 'ACHAT', 'DG', 'FINANCE'] }
  },
  {
    path: '/demandes-achat/:id/proformas',
    name: 'ProformasSaisie',
    component: ProformasSaisie,
    meta: { roles: ['EMPLOYE', 'ACHAT', 'DG', 'FINANCE'] }
  },
  {
    path: '/validations/a-traiter',
    name: 'ValidationsListe',
    component: ValidationsListe,
    meta: { roles: ['EMPLOYE', 'ACHAT', 'DG', 'FINANCE'] }
  }
]