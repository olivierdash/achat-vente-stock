import { requete } from './http'

export interface CompteursStock {
  disponible: string
  reserve: string
  en_route: string
  quarantaine: string
  a_retourner: string
  utilisable: string
}

export interface Produit {
  id_produit: number
  code: string
  nom: string
  unite: string
  id_categorie: number
  categorie: string
  surplus_autorise: boolean
  perissable: boolean
  stock: CompteursStock
}

export interface Utilisateur {
  id_utilisateur: number
  nom: string
  email: string
  id_role: number
  role: string
  id_departement: number
  departement: string
}

export type Priorite = 'NORMALE' | 'URGENTE'

export interface LigneDemandePayload {
  id_produit: number
  quantite_besoin: string
}

export interface CreerDemandePayload {
  id_demandeur: number
  date_souhaitee: string | null
  priorite: Priorite
  motif: string | null
  lignes: LigneDemandePayload[]
}

export interface LigneDemande {
  id_ligne: number
  id_demande_achat: number
  id_produit: number
  quantite_besoin: string
  quantite_a_acheter: string
}

export interface DemandeAchat {
  id_demande_achat: number
  reference: string
  id_demandeur: number
  id_departement: number
  date_creation: string
  date_souhaitee: string | null
  priorite: Priorite
  motif: string | null
  id_statut: number
  statut: string | null
  derogation: boolean
  lignes?: LigneDemande[]
}

export function listerUtilisateurs(): Promise<Utilisateur[]> {
  return requete<Utilisateur[]>('/utilisateurs')
}

export function listerProduits(idDepartement?: number): Promise<Produit[]> {
  const chemin =
    idDepartement === undefined
      ? '/produits'
      : `/produits?id_departement=${encodeURIComponent(String(idDepartement))}`

  return requete<Produit[]>(chemin)
}

export function creerDemande(payload: CreerDemandePayload): Promise<DemandeAchat> {
  return requete<DemandeAchat>('/demandes-achat', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function listerDemandes(idDemandeur?: number): Promise<DemandeAchat[]> {
  const chemin =
    idDemandeur === undefined
      ? '/demandes-achat'
      : `/demandes-achat?id_demandeur=${encodeURIComponent(String(idDemandeur))}`

  return requete<DemandeAchat[]>(chemin)
}

export function soumettreDemande(idDemande: number): Promise<DemandeAchat> {
  return requete<DemandeAchat>(
    `/demandes-achat/${encodeURIComponent(String(idDemande))}/soumettre`,
    { method: 'POST' },
  )
}

export type DecisionValidation = 'VALIDEE' | 'REFUSEE'

export interface DemandeAValider extends DemandeAchat {
  demandeur: string | null
}

export interface DecisionValidationPayload {
  id_utilisateur: number
  decision: DecisionValidation
  commentaire?: string | null
}

export function listerValidationsATraiter(idUtilisateur: number): Promise<DemandeAValider[]> {
  return requete<DemandeAValider[]>(
    `/validations/a-traiter?id_utilisateur=${encodeURIComponent(String(idUtilisateur))}`,
  )
}

export function deciderValidation(
  idDemande: number,
  payload: DecisionValidationPayload,
): Promise<DemandeAchat> {
  return requete<DemandeAchat>(
    `/validations/${encodeURIComponent(String(idDemande))}/decision`,
    {
      method: 'POST',
      body: JSON.stringify(payload),
    },
  )
}
