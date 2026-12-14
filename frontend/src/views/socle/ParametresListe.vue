<template>
  <div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Paramètres</h1>

    <p v-if="erreurChargement" class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm">
      {{ erreurChargement }}
    </p>

    <div class="bg-white shadow rounded-lg overflow-hidden">
      <TableauDonnees
        :colonnes="colonnes"
        :lignes="parametres"
        :chargement="chargement"
        cle-ligne="cle"
        vide-message="Aucun paramètre."
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import TableauDonnees from '@/components/common/TableauDonnees.vue'
import { getParametres } from '@/api/socle'

const colonnes = [
  { cle: 'cle', libelle: 'Paramètre', triable: true },
  { cle: 'description', libelle: 'Description' },
  { cle: 'valeur', libelle: 'Valeur' }
]

const parametres = ref<any[]>([])
const chargement = ref(false)
const erreurChargement = ref('')

const charger = async () => {
  chargement.value = true
  erreurChargement.value = ''
  try {
    const res: any = await getParametres()
    parametres.value = res
  } catch (e: any) {
    erreurChargement.value = e?.message ?? 'Erreur inconnue.'
  } finally {
    chargement.value = false
  }
}

onMounted(() => charger())
</script>