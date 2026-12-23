import DemandeFormulaire from '@/views/demande/DemandeFormulaire.vue'
import ProformasSaisie from '@/views/demande/ProformasSaisie.vue'
import ComparaisonFournisseurs from '@/views/demande/ComparaisonFournisseurs.vue'
import ValidationChaine from '@/views/demande/ValidationChaine.vue'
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
    path: '/demandes-achat/:id/comparaison',
    name: 'ComparaisonFournisseurs',
    component: ComparaisonFournisseurs,
    meta: { roles: ['EMPLOYE', 'ACHAT', 'DG', 'FINANCE'] }
  },
  {
    path: '/demandes-achat/:id/validation',
    name: 'ValidationChaine',
    component: ValidationChaine,
    meta: { roles: ['EMPLOYE', 'ACHAT', 'DG', 'FINANCE'] }
  },
  {
    path: '/validations/a-traiter',
    name: 'ValidationsListe',
    component: ValidationsListe,
    meta: { roles: ['EMPLOYE', 'ACHAT', 'DG', 'FINANCE'] }
  }
]