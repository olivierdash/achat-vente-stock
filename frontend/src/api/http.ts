const BASE_URL = (import.meta.env.VITE_API_URL as string | undefined) ?? '/api/v1'

export interface ErreurApiPayload {
  code: string
  message: string
}

interface EnveloppeSucces<T> {
  ok: true
  data: T
}

export class ErreurApi extends Error {
  readonly code: string
  readonly statut: number

  constructor(code: string, message: string, statut: number) {
    super(message)
    this.name = 'ErreurApi'
    this.code = code
    this.statut = statut
  }
}

/**
 * Appelle l'API et renvoie directement `data`.
 *
 * Les erreurs sont normalisées en ErreurApi avec le code métier renvoyé
 * par le backend (ex. STOCK_INSUFFISANT, DEPARTEMENT_NON_AUTORISE).
 */
export async function requete<T>(chemin: string, options: RequestInit = {}): Promise<T> {
  const entetes = new Headers(options.headers)
  entetes.set('Accept', 'application/json')

  if (options.body !== undefined && !entetes.has('Content-Type')) {
    entetes.set('Content-Type', 'application/json')
  }

  let reponse: Response

  try {
    reponse = await fetch(`${BASE_URL}${chemin}`, { ...options, headers: entetes })
  } catch {
    throw new ErreurApi(
      'RESEAU_INDISPONIBLE',
      'Le serveur est injoignable. Vérifiez que le backend est lancé sur le port 8080.',
      0,
    )
  }

  let corps: unknown = null

  try {
    corps = await reponse.json()
  } catch {
    corps = null
  }

  if (!reponse.ok) {
    const erreur = extraireErreur(corps)
    throw new ErreurApi(erreur.code, erreur.message, reponse.status)
  }

  if (!estSucces<T>(corps)) {
    throw new ErreurApi(
      'REPONSE_INVALIDE',
      'La réponse du serveur ne respecte pas le format attendu.',
      reponse.status,
    )
  }

  return corps.data
}

function estSucces<T>(corps: unknown): corps is EnveloppeSucces<T> {
  return (
    typeof corps === 'object' &&
    corps !== null &&
    (corps as { ok?: unknown }).ok === true &&
    'data' in corps
  )
}

function extraireErreur(corps: unknown): ErreurApiPayload {
  if (typeof corps === 'object' && corps !== null && 'erreur' in corps) {
    const erreur = (corps as { erreur?: unknown }).erreur

    if (typeof erreur === 'object' && erreur !== null) {
      const code = (erreur as { code?: unknown }).code
      const message = (erreur as { message?: unknown }).message

      return {
        code: typeof code === 'string' ? code : 'ERREUR_API',
        message:
          typeof message === 'string'
            ? message
            : 'Le serveur a refusé la requête.',
      }
    }
  }

  return {
    code: 'ERREUR_API',
    message: 'Le serveur a refusé la requête.',
  }
}
