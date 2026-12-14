// Copie des ENUM de database/schema_achat.sql.
// Ne jamais retaper un statut à la main dans une vue : utiliser ces constantes.

export const ROLES = Object.freeze({
  EMPLOYE:    'EMPLOYE',
  ACHAT:      'ACHAT',
  FINANCE:    'FINANCE',
  DG:         'DG',
  MAGASINIER: 'MAGASINIER'
})

export const PRIORITES = Object.freeze({
  NORMALE: 'NORMALE',
  URGENTE: 'URGENTE'
})

export const STATUTS_DEMANDE_ACHAT = Object.freeze({
  BROUILLON:      'BROUILLON',
  EN_COMPARAISON: 'EN_COMPARAISON',
  EN_VALIDATION:  'EN_VALIDATION',
  VALIDEE:        'VALIDEE',
  REJETEE:        'REJETEE',
  COMMANDEE:      'COMMANDEE',
  CLOTUREE:       'CLOTUREE'
})

export const DECISIONS_ETAPE = Object.freeze({
  EN_ATTENTE: 'EN_ATTENTE',
  VALIDEE:    'VALIDEE',
  REFUSEE:    'REFUSEE'
})

export const STATUTS_BC = Object.freeze({
  EMIS:              'EMIS',
  PARTIELLEMENT_RECU:'PARTIELLEMENT_RECU',
  RECU:              'RECU',
  CLOTURE:           'CLOTURE',
  ANNULE:            'ANNULE'
})

export const STATUTS_BC_LIGNE = Object.freeze({
  OUVERTE:  'OUVERTE',
  CLOTUREE: 'CLOTUREE',
  ANNULEE:  'ANNULEE'
})

export const STATUTS_BL = Object.freeze({
  BROUILLON: 'BROUILLON',
  VALIDE:    'VALIDE'
})

export const MOTIFS_RETOUR = Object.freeze({
  SURPLUS:  'SURPLUS',
  QUALITE:  'QUALITE',
  AUTRE:    'AUTRE'
})

export const STATUTS_RETOUR = Object.freeze({
  PROPOSE: 'PROPOSE',
  ACCEPTE: 'ACCEPTE',
  CLOTURE: 'CLOTURE',
  REFUSE:  'REFUSE'
})

export const STATUTS_QUARANTAINE = Object.freeze({
  EN_COURS:        'EN_COURS',
  REMIS_EN_STOCK:  'REMIS_EN_STOCK',
  RETOURNE:        'RETOURNE',
  REBUT:           'REBUT'
})

export const COMPTEURS_STOCK = Object.freeze({
  DISPONIBLE:   'DISPONIBLE',
  RESERVE:      'RESERVE',
  EN_ROUTE:     'EN_ROUTE',
  QUARANTAINE:  'QUARANTAINE',
  A_RETOURNER:  'A_RETOURNER'
})

export const STATUTS_FACTURE = Object.freeze({
  SAISIE:              'SAISIE',
  BLOQUEE:             'BLOQUEE',
  VALIDEE:             'VALIDEE',
  PARTIELLEMENT_PAYEE: 'PARTIELLEMENT_PAYEE',
  PAYEE:               'PAYEE',
  ANNULEE:             'ANNULEE'
})

export const MODES_PAIEMENT = Object.freeze({
  VIREMENT:     'VIREMENT',
  CHEQUE:       'CHEQUE',
  ESPECES:      'ESPECES',
  MOBILE_MONEY: 'MOBILE_MONEY'
})

export const TYPES_RECLAMATION = Object.freeze({
  DETERIORATION:    'DETERIORATION',
  MAUVAISE_QUALITE: 'MAUVAISE_QUALITE',
  AUTRE:            'AUTRE'
})

export const STATUTS_RECLAMATION = Object.freeze({
  OUVERTE:  'OUVERTE',
  EN_COURS: 'EN_COURS',
  RESOLUE:  'RESOLUE',
  REJETEE:  'REJETEE'
})

export const TYPES_NOTIFICATION = Object.freeze({
  RAPPEL:    'RAPPEL',
  ESCALADE:  'ESCALADE',
  A_VALIDER: 'A_VALIDER',
  INFO:      'INFO'
})

export const STATUTS_SURPLUS_CONSERVE = Object.freeze({
  EN_VALIDATION: 'EN_VALIDATION',
  CONFIRME:      'CONFIRME',
  REJETE:        'REJETE'
})

export const STATUTS_RESERVATION = Object.freeze({
  ACTIVE:    'ACTIVE',
  CONSOMMEE: 'CONSOMMEE',
  LIBEREE:   'LIBEREE'
})