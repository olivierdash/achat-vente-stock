import axios from 'axios'

const http = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api/v1',
  headers: { Accept: 'application/json' }
})

let onUnauthorized = null
export function setOnUnauthorized(fn) { onUnauthorized = fn }

http.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

http.interceptors.response.use(
  (response) => response.data.data,
  (error) => {
    const status = error.response?.status
    if (status === 401) onUnauthorized?.()
    
    const erreur = error.response?.data?.erreur ?? {
      code: 'ERREUR_RESEAU',
      message: 'Impossible de contacter le serveur.'
    }
    return Promise.reject(erreur)
  }
)

export default http