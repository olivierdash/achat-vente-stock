import { ROLES } from './constants'

// Une entrée de menu = un module. true = le rôle voit cette entrée.
// À ajuster au fil des modules ; c'est ICI qu'on décide, pas dans MainLayout.
const MENUS_PAR_ROLE = {
  [ROLES.DG]:         ['socle', 'demande', 'commande', 'stock', 'facturation', 'audit'],
  [ROLES.ACHAT]:      ['socle', 'demande', 'commande', 'stock'],
  [ROLES.FINANCE]:    ['socle', 'demande', 'facturation'],
  [ROLES.MAGASINIER]: ['commande', 'stock'],
  [ROLES.EMPLOYE]:    ['demande']
}

export function peutVoir(menu, role) {
  if (!role) return false
  return (MENUS_PAR_ROLE[role] || []).includes(menu)
}

export function menusVisibles(role) {
  return MENUS_PAR_ROLE[role] || []
}