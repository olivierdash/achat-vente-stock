import axios from 'axios'
import type { AxiosError, InternalAxiosRequestConfig } from 'axios'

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
    return Promise.reject(erreur)
  }
)

export default http
