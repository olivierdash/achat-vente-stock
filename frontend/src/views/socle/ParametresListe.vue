<template>
  <div class="p-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Paramètres</h1>

    <p v-if="erreurChargement" class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm">
      {{ erreurChargement }}
    </p>

    <p v-if="messageSucces" class="mb-4 p-3 rounded bg-green-50 text-green-700 text-sm">
      {{ messageSucces }}
    </p>

    <div class="bg-white shadow rounded-lg overflow-hidden">
      <TableauDonnees
        :colonnes="colonnes"
        :lignes="parametres"
        :chargement="chargement"
        cle-ligne="cle"
        vide-message="Aucun paramètre."
      >
        <template #cellule-valeur="{ ligne, valeur }">
          <div class="cellule-valeur">
            <code class="valeur">{{ valeur }}</code>
            <button
              v-if="estDG"
              type="button"
              class="btn-modifier"
              @click="ouvrirModification(ligne as Parametre)"
            >
              Modifier
            </button>
          </div>
        </template>
      </TableauDonnees>
    </div>

    <ModifierParametreModal
      v-if="parametreEnModification"
      :parametre="parametreEnModification"
      @fermer="parametreEnModification = null"
      @modifie="surModification"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import TableauDonnees from '@/components/common/TableauDonnees.vue'
import ModifierParametreModal from './ModifierParametreModal.vue'
import { getParametres } from '@/api/socle'
import { useAuthStore } from '@/stores/auth'

type Parametre = { cle: string; description: string; valeur: string }

const auth = useAuthStore()
const estDG = computed(() => auth.role === 'DG')

const colonnes = [
  { cle: 'cle', libelle: 'Paramètre', triable: true },
  { cle: 'description', libelle: 'Description' },
  { cle: 'valeur', libelle: 'Valeur' }
]

const parametres = ref<Parametre[]>([])
const chargement = ref(false)
const erreurChargement = ref('')
const messageSucces = ref('')
const parametreEnModification = ref<Parametre | null>(null)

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

const ouvrirModification = (p: Parametre) => {
  messageSucces.value = ''
  parametreEnModification.value = p
}

const surModification = async () => {
  const cle = parametreEnModification.value?.cle
  parametreEnModification.value = null
  messageSucces.value = `Paramètre « ${cle} » modifié.`
  await charger()
  setTimeout(() => { messageSucces.value = '' }, 4000)
}

onMounted(() => charger())
</script>

<style scoped>
.cellule-valeur {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}
.valeur {
  background: #f3f4f6;
  padding: 0.15rem 0.4rem;
  border-radius: 3px;
  font-size: 0.85rem;
}
.btn-modifier {
  padding: 0.15rem 0.55rem;
  font-size: 0.75rem;
  border: 1px solid #2563eb;
  color: #2563eb;
  background: #fff;
  border-radius: 4px;
  cursor: pointer;
}
.btn-modifier:hover { background: #eff6ff; }
</style>