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

export interface Fournisseur {
  id_fournisseur: number
  nom: string
  actif?: boolean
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
  id_proforma_choisi?: number | null
  derogation: boolean
  lignes?: LigneDemande[]
}

export function listerUtilisateurs(): Promise<Utilisateur[]> {
  return requete<Utilisateur[]>('/utilisateurs')
}

export function listerFournisseurs(): Promise<Fournisseur[]> {
  return requete<Fournisseur[]>('/fournisseurs')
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

export function obtenirDemande(idDemande: number): Promise<DemandeAchat> {
  return requete<DemandeAchat>(`/demandes-achat/${encodeURIComponent(String(idDemande))}`)
}

export function soumettreDemande(idDemande: number): Promise<DemandeAchat> {
  return requete<DemandeAchat>(
    `/demandes-achat/${encodeURIComponent(String(idDemande))}/soumettre`,
    { method: 'POST' },
  )
}

export interface LigneProforma {
  id_proforma_ligne: number
  id_proforma: number
  id_ligne: number
  id_produit: number
  produit_code?: string
  produit_nom?: string
  quantite_a_acheter: string
  prix_unitaire: string
}

export interface Proforma {
  id_proforma: number
  id_demande_achat: number
  id_fournisseur: number
  fournisseur_nom: string
  delai_livraison_jours: number
  delai_paiement_jours: number
  date_saisie: string
  montant_total: string | null
  lignes: LigneProforma[]
}

export interface CreerProformaPayload {
  id_fournisseur: number
  delai_livraison_jours: number
  delai_paiement_jours: number
  prix_par_ligne: Record<string, string>
}

export function listerProformas(idDemande: number): Promise<Proforma[]> {
  return requete<Proforma[]>(
    `/demandes-achat/${encodeURIComponent(String(idDemande))}/proformas`,
  )
}

export function creerProforma(
  idDemande: number,
  payload: CreerProformaPayload,
): Promise<Proforma> {
  return requete<Proforma>(
    `/demandes-achat/${encodeURIComponent(String(idDemande))}/proformas`,
    {
      method: 'POST',
      body: JSON.stringify(payload),
    },
  )
}

export interface OffreComparee extends Proforma {
  ecart_montant: string
  ecart_pct: string
  candidate: boolean
  retenue: boolean
}

export interface Comparaison {
  id_demande_achat: number
  reference: string
  priorite: Priorite
  id_proforma_choisi: number | null
  derogation: boolean
  commentaire_choix: string | null
  seuils: { pct: string; montant: string }
  choix: number
  derogation_proposee: boolean
  offres: OffreComparee[]
}

export interface ChoixProformaPayload {
  id_proforma_choisi?: number | null
  commentaire_choix?: string | null
}

export function obtenirComparaison(idDemande: number): Promise<Comparaison> {
  return requete<Comparaison>(
    `/demandes-achat/${encodeURIComponent(String(idDemande))}/comparaison`,
  )
}

export function choisirProforma(
  idDemande: number,
  payload: ChoixProformaPayload = {},
): Promise<Comparaison> {
  return requete<Comparaison>(
    `/demandes-achat/${encodeURIComponent(String(idDemande))}/choix`,
    {
      method: 'POST',
      body: JSON.stringify(payload),
    },
  )
}

export function lancerValidation(idDemande: number): Promise<DemandeAchat> {
  return requete<DemandeAchat>(
    `/demandes-achat/${encodeURIComponent(String(idDemande))}/lancer-validation`,
    { method: 'POST' },
  )
}

export interface UtilisateurMinimal {
  id_utilisateur: number
  nom: string
  role: string
}

export interface EtapeValidation {
  id_etape: number
  id_demande_achat: number
  ordre: number
  id_validateur_attendu: number | null
  id_role_attendu: number | null
  role_attendu: string | null
  id_validateur_reel: number | null
  decision: 'EN_ATTENTE' | 'VALIDEE' | 'REFUSEE'
  date_reception_etape: string | null
  rappel_envoye: boolean
  date_decision: string | null
  commentaire: string | null
  validateur_attendu?: UtilisateurMinimal | null
  validateur_reel?: UtilisateurMinimal | null
}

export type DecisionValidation = 'VALIDEE' | 'REFUSEE'

export interface DemandeAValider extends DemandeAchat {
  demandeur: string | null
  id_etape: number | null
  ordre_etape: number | null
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
  idEtape: number,
  payload: DecisionValidationPayload,
): Promise<DemandeAchat> {
  return requete<DemandeAchat>(
    `/validations/${encodeURIComponent(String(idEtape))}/decision`,
    {
      method: 'POST',
      body: JSON.stringify(payload),
    },
  )
}
