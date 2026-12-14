<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useCommandeStore } from '@/stores/commande'
import { useAuthStore } from '@/stores/auth'
import { formatDate, formatMontant } from '@/utils/format'
import type { DecisionReliquat, Reliquat } from '@/api/commande'

const store = useCommandeStore()
const auth = useAuthStore()

const enRetardSeulement = ref(false)
const ouvert = ref<number | null>(null)
const decision = ref<DecisionReliquat>('RELANCER')
const nouvelleDate = ref('')
const commentaire = ref('')
const message = ref<string | null>(null)
const enCours = ref(false)

const peutDecider = computed(() => auth.role === 'ACHAT')

function charger() {
  store.chargerReliquats(enRetardSeulement.value)
}

onMounted(charger)

function ouvrir(r: Reliquat) {
  message.value = null
  store.erreur = null
  ouvert.value = ouvert.value === r.id_bc_ligne ? null : r.id_bc_ligne
  decision.value = r.relances_restantes > 0 ? 'RELANCER' : 'ANNULER_RESTE'
  nouvelleDate.value = ''
  commentaire.value = ''
}

async function valider(r: Reliquat) {
  if (enCours.value) return

  if (decision.value === 'COMMANDER_AILLEURS' || decision.value === 'ANNULER_RESTE') {
    const ok = window.confirm(
      `Annuler le reste de ${r.reliquat} ${r.unite} (${formatMontant(r.budget_a_liberer)} libérés) ?`,
    )
    if (!ok) return
  }

  enCours.value = true
  message.value = null
  try {
    const reussi = await store.deciderReliquat(
      r.id_bc_ligne,
      decision.value,
      commentaire.value || null,
      decision.value === 'RELANCER' ? nouvelleDate.value || null : null,
      enRetardSeulement.value,
    )
    if (reussi) {
      message.value = 'Décision enregistrée.'
      ouvert.value = null
    }
  } finally {
    enCours.value = false
  }
}
</script>

<template>
  <div class="p-4">
    <h1 class="text-xl font-semibold mb-4">Reliquats (reste à livrer)</h1>

    <label class="block mb-3">
      <input v-model="enRetardSeulement" type="checkbox" class="mr-2" @change="charger" />
      <span class="text-sm">Afficher seulement les livraisons en retard</span>
    </label>

    <p v-if="store.chargement">Chargement…</p>
    <p v-if="message" class="text-green-700 mb-2">{{ message }}</p>
    <p v-if="store.erreur" class="text-red-600 mb-2">{{ store.erreur }}</p>
    <p v-if="!store.chargement && store.reliquats.length === 0">Aucun reliquat.</p>

    <table v-else-if="store.reliquats.length > 0" class="w-full text-sm border">
      <thead class="bg-gray-100 text-left">
        <tr>
          <th class="p-2">Commande</th>
          <th class="p-2">Produit</th>
          <th class="p-2 text-right">Commandé</th>
          <th class="p-2 text-right">Accepté</th>
          <th class="p-2 text-right">Reliquat</th>
          <th class="p-2">Date promise</th>
          <th class="p-2 text-center">Relances</th>
          <th class="p-2"></th>
        </tr>
      </thead>
      <tbody>
        <template v-for="r in store.reliquats" :key="r.id_bc_ligne">
          <tr class="border-t">
            <td class="p-2">
              <router-link :to="{ name: 'bon-commande-detail', params: { id: r.id_bc } }" class="text-blue-600">
                {{ r.reference_bc }}
              </router-link>
              <div class="text-gray-500">{{ r.fournisseur_nom }}</div>
            </td>
            <td class="p-2">{{ r.produit_nom }}</td>
            <td class="p-2 text-right">{{ r.quantite_commandee }} {{ r.unite }}</td>
            <td class="p-2 text-right">{{ r.quantite_acceptee_cumulee }}</td>
            <td class="p-2 text-right font-semibold">{{ r.reliquat }} {{ r.unite }}</td>
            <td class="p-2">
              {{ formatDate(r.date_promise) }}
              <span v-if="r.en_retard" class="ml-1 text-red-600 font-semibold">En retard</span>
            </td>
            <td class="p-2 text-center">{{ r.nb_relances }} / {{ r.max_relances }}</td>
            <td class="p-2 text-right">
              <button v-if="peutDecider" class="text-blue-600" @click="ouvrir(r)">
                {{ ouvert === r.id_bc_ligne ? 'Fermer' : 'Décider' }}
              </button>
            </td>
          </tr>

          <tr v-if="ouvert === r.id_bc_ligne" class="bg-gray-50">
            <td colspan="8" class="p-3">
              <label class="block mb-2">
                <span class="block text-sm">Décision</span>
                <select v-model="decision" class="border p-1">
                  <option value="RELANCER" :disabled="r.relances_restantes <= 0">
                    Relancer le fournisseur (nouvelle date)
                    {{ r.relances_restantes <= 0 ? ' : maximum atteint' : '' }}
                  </option>
                  <option value="ANNULER_RESTE">Annuler le reste</option>
                  <option value="COMMANDER_AILLEURS">Commander ailleurs</option>
                </select>
              </label>

              <label v-if="decision === 'RELANCER'" class="block mb-2">
                <span class="block text-sm">Nouvelle date promise</span>
                <input v-model="nouvelleDate" type="date" class="border p-1" />
              </label>

              <p v-if="decision !== 'RELANCER'" class="text-sm text-gray-700 mb-2">
                Budget libéré : {{ formatMontant(r.budget_a_liberer) }}
              </p>

              <label class="block mb-2">
                <span class="block text-sm">Commentaire (facultatif)</span>
                <textarea v-model="commentaire" class="border p-1 w-full" rows="2" />
              </label>

              <button
                class="bg-blue-600 text-white px-3 py-1 rounded disabled:opacity-50"
                :disabled="enCours || (decision === 'RELANCER' && !nouvelleDate)"
                @click="valider(r)"
              >
                Valider la décision
              </button>
            </td>
          </tr>
        </template>
      </tbody>
    </table>
  </div>
</template>