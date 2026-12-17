import axios from 'axios'
import type { AxiosError, AxiosRequestConfig, InternalAxiosRequestConfig } from 'axios'

export class ErreurApi extends Error {
  code: string

  constructor(code: string, message: string) {
    super(message)
    this.name = 'ErreurApi'
    this.code = code
  }
}

const http = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api/v1',
  headers: { Accept: 'application/json' }
})

let onUnauthorized: (() => void) | null = null
export function setOnUnauthorized(fn: () => void) { onUnauthorized = fn }

http.interceptors.request.use((config: InternalAxiosRequestConfig) => {
  const token = localStorage.getItem('auth_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

http.interceptors.response.use(
  (response) => response.data.data,
  (error: AxiosError) => {
    const status = error.response?.status
    if (status === 401) onUnauthorized?.()

    const data = error.response?.data as { erreur?: { code: string; message: string } } | undefined
    const erreur = data?.erreur ?? {
      code: 'ERREUR_RESEAU',
      message: 'Impossible de contacter le serveur.'
    }
    return Promise.reject(new ErreurApi(erreur.code, erreur.message))
  }
)

/** Options compatibles fetch() : accepte `body` (string JSON) en plus des options axios. */
export interface RequeteConfig extends Omit<AxiosRequestConfig, 'data'> {
  body?: string
}

export function requete<T = unknown>(url: string, config?: RequeteConfig): Promise<T> {
  const { body, ...reste } = config ?? {}

  let data: unknown = undefined
  if (body !== undefined) {
    try {
      data = JSON.parse(body)
    } catch {
      data = body
    }
  }

  return http.request({ ...reste, url, data }) as unknown as Promise<T>
}

export default http