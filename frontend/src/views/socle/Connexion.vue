<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-100">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
      <h1 class="text-2xl font-bold text-center text-gray-800 mb-6">Connexion</h1>
      
      <form @submit.prevent="soumettre" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
          <input 
            placeholder="dg@test.com"
            v-model="email" 
            type="email" 
            required 
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" 
          />
        </div>
        
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Mot de passe</label>
          <input 
            placeholder="password123"
            v-model="motDePasse" 
            type="password" 
            required 
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" 
          />
        </div>

        <div v-if="erreur" class="text-red-600 text-sm bg-red-50 p-2 rounded">
          {{ erreur }}
        </div>

        <button 
          type="submit" 
          :disabled="chargement"
          class="w-full bg-blue-600 text-white py-2 rounded-md hover:bg-blue-700 disabled:opacity-50 transition-colors"
        >
          {{ chargement ? 'Connexion...' : 'Se connecter' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const email = ref('')
const motDePasse = ref('')
const chargement = ref(false)
const erreur = ref('')

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

const soumettre = async () => {
  chargement.value = true
  erreur.value = ''
  try {
    await auth.connecter(email.value, motDePasse.value)
    const redirect = route.query.redirect as string || '/departements'
    router.push(redirect)
  } catch (e: any) {
    erreur.value = e.message || 'Identifiants invalides'
  } finally {
    chargement.value = false
  }
}
</script>