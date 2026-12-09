<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Gestion des Utilisateurs</h1>
      <button @click="ouvrirFormulaire()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow">
        + Nouvel utilisateur
      </button>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rôle</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="u in utilisateurs" :key="u.id_utilisateur">
            <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{{ u.nom }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-gray-500">{{ u.email }}</td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                {{ u.role || u.id_role }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span :class="u.actif ? 'text-green-600' : 'text-red-600'">
                {{ u.actif ? 'Actif' : 'Inactif' }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
              <button @click="ouvrirFormulaire(u)" class="text-indigo-600 hover:text-indigo-900 mr-4">Modifier</button>
              <button v-if="u.actif && u.id_utilisateur !== auth.utilisateur?.id_utilisateur" 
                      @click="desactiver(u.id_utilisateur)" 
                      class="text-red-600 hover:text-red-900">
                Désactiver
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal Formulaire -->
    <div v-if="modalOuverte" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg p-6 w-full max-w-md">
        <h2 class="text-xl font-bold mb-4">{{ form.id ? 'Modifier' : 'Créer' }} un utilisateur</h2>
        
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Nom</label>
          <input v-model="form.nom" type="text" class="w-full border border-gray-300 rounded-md p-2" />
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
          <input v-model="form.email" type="email" class="w-full border border-gray-300 rounded-md p-2" />
        </div>

        <div class="mb-4" v-if="!form.id">
          <label class="block text-sm font-medium text-gray-700 mb-1">Mot de passe</label>
          <input v-model="form.mot_de_passe" type="password" class="w-full border border-gray-300 rounded-md p-2" />
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Rôle</label>
          <select v-model.number="form.id_role" class="w-full border border-gray-300 rounded-md p-2">
            <option :value="1">Employé</option>
            <option :value="2">Achat</option>
            <option :value="3">Finance</option>
            <option :value="4">DG</option>
            <option :value="5">Magasinier</option>
          </select>
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">ID Département</label>
          <input v-model.number="form.id_departement" type="number" class="w-full border border-gray-300 rounded-md p-2" />
        </div>

        <div class="flex justify-end gap-2 mt-6">
          <button @click="modalOuverte = false" class="px-4 py-2 border rounded text-gray-600 hover:bg-gray-50">Annuler</button>
          <button @click="sauvegarder" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700" :disabled="chargement">
            {{ chargement ? 'Enregistrement...' : 'Enregistrer' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { getUtilisateurs, creerUtilisateur, modifierUtilisateur, desactiverUtilisateur } from '@/api/socle'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const utilisateurs = ref<any[]>([])
const modalOuverte = ref(false)
const chargement = ref(false)

const form = ref({
  id: null as number | null,
  nom: '',
  email: '',
  mot_de_passe: '',
  id_role: 1,
  id_departement: 2
})

const charger = async () => {
  try {
    const res: any = await getUtilisateurs()
    utilisateurs.value = res
  } catch (e) {
    console.error('Erreur chargement', e)
  }
}

const ouvrirFormulaire = (u: any = null) => {
  if (u) {
    form.value = { 
      id: u.id_utilisateur, 
      nom: u.nom, 
      email: u.email, 
      mot_de_passe: '',
      id_role: u.id_role, 
      id_departement: u.id_departement 
    }
  } else {
    form.value = { id: null, nom: '', email: '', mot_de_passe: '', id_role: 1, id_departement: 2 }
  }
  modalOuverte.value = true
}

const sauvegarder = async () => {
  chargement.value = true
  try {
    const payload: any = { ...form.value }
    delete payload.id
    if (form.value.id && !payload.mot_de_passe) delete payload.mot_de_passe

    if (form.value.id) {
      await modifierUtilisateur(form.value.id, payload)
    } else {
      await creerUtilisateur(payload)
    }
    
    modalOuverte.value = false
    await charger()
  } catch (e: any) {
    alert(e.message || 'Erreur lors de la sauvegarde')
  } finally {
    chargement.value = false
  }
}

const desactiver = async (id: number) => {
  if (!confirm('Désactiver cet utilisateur ?')) return
  try {
    await desactiverUtilisateur(id)
    await charger()
  } catch (e: any) {
    alert(e.message || 'Erreur')
  }
}

onMounted(() => charger())
</script>