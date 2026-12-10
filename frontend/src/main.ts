import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import { setOnUnauthorized } from './api/http'
import { useAuthStore } from './stores/auth'
import './assets/main.css'

const app = createApp(App)

app.use(createPinia())
app.use(router)

// Gestion globale du 401 (jeton expiré ou invalide)
setOnUnauthorized(() => {
  const auth = useAuthStore()
  auth.deconnecter()
  router.push({ name: 'connexion' })
})

app.mount('#app')
