<script setup>
import { computed } from 'vue'
import {
  STATUTS_DEMANDE_ACHAT, STATUTS_BC, STATUTS_FACTURE,
  STATUTS_RETOUR, STATUTS_QUARANTAINE, STATUTS_RECLAMATION,
  STATUTS_RESERVATION, STATUTS_SURPLUS_CONSERVE, DECISIONS_ETAPE
} from '@/utils/constants'

const props = defineProps({
  statut: { type: String, required: true },
  type:   { type: String, default: 'neutre' } // demande | bc | facture | retour | quarantaine | reclamation | reservation | surplus | etape
})

// Couleur par statut. Un statut inconnu tombe sur "neutre".
const COULEURS = {
  // demande
  [STATUTS_DEMANDE_ACHAT.BROUILLON]:       'neutre',
  [STATUTS_DEMANDE_ACHAT.EN_COMPARAISON]:  'info',
  [STATUTS_DEMANDE_ACHAT.EN_VALIDATION]:   'attention',
  [STATUTS_DEMANDE_ACHAT.VALIDEE]:         'succes',
  [STATUTS_DEMANDE_ACHAT.REJETEE]:         'danger',
  [STATUTS_DEMANDE_ACHAT.COMMANDEE]:       'succes',
  [STATUTS_DEMANDE_ACHAT.CLOTUREE]:        'neutre',
  // bon de commande
  [STATUTS_BC.EMIS]:               'info',
  [STATUTS_BC.PARTIELLEMENT_RECU]: 'attention',
  [STATUTS_BC.RECU]:               'succes',
  [STATUTS_BC.CLOTURE]:            'neutre',
  [STATUTS_BC.ANNULE]:             'danger',
  // facture
  [STATUTS_FACTURE.SAISIE]:              'info',
  [STATUTS_FACTURE.BLOQUEE]:             'danger',
  [STATUTS_FACTURE.VALIDEE]:             'succes',
  [STATUTS_FACTURE.PARTIELLEMENT_PAYEE]: 'attention',
  [STATUTS_FACTURE.PAYEE]:               'succes',
  [STATUTS_FACTURE.ANNULEE]:             'neutre',
  // retour
  [STATUTS_RETOUR.PROPOSE]: 'info',
  [STATUTS_RETOUR.ACCEPTE]: 'attention',
  [STATUTS_RETOUR.CLOTURE]: 'succes',
  [STATUTS_RETOUR.REFUSE]:  'danger',
  // quarantaine
  [STATUTS_QUARANTAINE.EN_COURS]:       'attention',
  [STATUTS_QUARANTAINE.REMIS_EN_STOCK]: 'succes',
  [STATUTS_QUARANTAINE.RETOURNE]:       'info',
  [STATUTS_QUARANTAINE.REBUT]:          'danger',
  // réclamation
  [STATUTS_RECLAMATION.OUVERTE]:  'danger',
  [STATUTS_RECLAMATION.EN_COURS]: 'attention',
  [STATUTS_RECLAMATION.RESOLUE]:  'succes',
  [STATUTS_RECLAMATION.REJETEE]:  'neutre',
  // réservation
  [STATUTS_RESERVATION.ACTIVE]:    'info',
  [STATUTS_RESERVATION.CONSOMMEE]: 'succes',
  [STATUTS_RESERVATION.LIBEREE]:   'neutre',
  // surplus conservé
  [STATUTS_SURPLUS_CONSERVE.EN_VALIDATION]: 'attention',
  [STATUTS_SURPLUS_CONSERVE.CONFIRME]:      'succes',
  [STATUTS_SURPLUS_CONSERVE.REJETE]:        'danger',
  // étape de validation
  [DECISIONS_ETAPE.EN_ATTENTE]: 'attention',
  [DECISIONS_ETAPE.VALIDEE]:    'succes',
  [DECISIONS_ETAPE.REFUSEE]:    'danger'
}

const couleur = computed(() => COULEURS[props.statut] || 'neutre')
const libelle = computed(() => props.statut.replace(/_/g, ' ').toLowerCase())
</script>

<template>
  <span class="badge" :class="`badge--${couleur}`" :title="statut">
    {{ libelle }}
  </span>
</template>

<style scoped>
.badge {
  display: inline-block;
  padding: 0.15rem 0.55rem;
  border-radius: 999px;
  font-size: 0.78rem;
  font-weight: 600;
  text-transform: capitalize;
  white-space: nowrap;
}
.badge--neutre    { background: #eee; color: #444; }
.badge--info      { background: #e3f0ff; color: #0b4a8f; }
.badge--attention { background: #fff3d6; color: #8a5a00; }
.badge--succes    { background: #e0f6e5; color: #1f6b2f; }
.badge--danger    { background: #fde3e3; color: #a11d1d; }
</style>