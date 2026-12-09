import { ROLES } from './constants'

// Un dictionnaire qui associe un rôle à la liste des menus qu'il peut voir.
const MENUS_PAR_ROLE: Record<string, string[]> = {
  [ROLES.DG]:         ['socle', 'demande', 'commande', 'stock', 'facturation', 'audit'],
  [ROLES.ACHAT]:      ['socle', 'demande', 'commande', 'stock'],
  [ROLES.FINANCE]:    ['socle', 'demande', 'facturation'],
  [ROLES.MAGASINIER]: ['commande', 'stock'],
  [ROLES.EMPLOYE]:    ['demande']
}

export function peutVoir(menu: string, role: string | null): boolean {
  if (!role) return false
  return (MENUS_PAR_ROLE[role] || []).includes(menu)
}

export function menusVisibles(role: string | null): string[] {
  if (!role) return []
  return MENUS_PAR_ROLE[role] || []
}