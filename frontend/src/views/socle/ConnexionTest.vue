<template>
  <div style="padding: 2rem; font-family: sans-serif;">
    <h2>Page de connexion (Test)</h2>
    <p>Cette page sera remplacée par le vrai écran de connexion.</p>
    <button @click="simulerConnexion">Se connecter en tant que DG (Test)</button>
  </div>
</template>

<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

function simulerConnexion() {
  auth.token = 'faux-jeton-test'
  auth.utilisateur = { 
    id_utilisateur: 1, 
    nom: 'Olivier Test', 
    email: 'olivier@test.mg', 
    role: 'DG', 
    id_departement: 1 
  }
  router.push('/')
}
</script>