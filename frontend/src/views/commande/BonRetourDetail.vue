<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useCommandeStore } from '@/stores/commande'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/format'
import type { DecisionRetard } from '@/api/commande'

const route = useRoute()
const store = useCommandeStore()
const auth = useAuthStore()
const id = Number(route.params.id)

const dateEnlevement = ref('')
const decision = ref<DecisionRetard>('RELANCER')
const commentaire = ref('')
const nouvelleDate = ref('')
const message = ref<string | null>(null)

onMounted(() => store.chargerRetour(id))

const retour = computed(() => store.retourCourant)
const estMagasinier = computed(() => auth.role === 'MAGASINIER')
const peutDecider = computed(() => auth.role === 'MAGASINIER' || auth.role === 'ACHAT')
const actif = computed(() => retour.value?.statut === 'PROPOSE' || retour.value?.statut === 'ACCEPTE')

async function faire(action: () => Promise<boolean>, ok: string) {
  message.value = null
  if (await action()) {
    message.value = ok
  }
}

const accepter = () =>
  faire(() => store.accepterRetour(id, dateEnlevement.value), 'Retour accepté.')
const confirmer = () =>
  faire(() => store.confirmerEnlevement(id), 'Enlèvement confirmé, retour clôturé.')
const garder = () =>
  faire(() => store.garderSurplus(id), 'Demande de régularisation créée.')
const decider = () =>
  faire(
    () => store.deciderRetour(id, decision.value, commentaire.value || null, nouvelleDate.value || null),
    'Décision enregistrée.',
  )
</script>

<template>
  <div class="p-4 max-w-2xl">
    <router-link :to="{ name: 'bons-retour' }" class="text-blue-600">← Retour</router-link>

    <p v-if="store.chargement">Chargement…</p>

    <template v-if="retour">
      <h1 class="text-xl font-semibold my-3">{{ retour.reference }}</h1>
      <p>Produit : {{ retour.produit_nom }} ({{ retour.quantite }} {{ retour.unite }})</p>
      <p>Fournisseur : {{ retour.fournisseur_nom }}</p>
      <p>Motif : {{ retour.motif }}</p>
      <p>
        Date limite : {{ formatDate(retour.date_limite) }}
        <span v-if="retour.en_retard" class="text-red-600 font-semibold">(délai dépassé)</span>
      </p>
      <p v-if="retour.date_enlevement_prevue">
        Enlèvement prévu : {{ formatDate(retour.date_enlevement_prevue) }}
      </p>
      <p class="mb-3">Statut : {{ retour.statut }}</p>
      <p v-if="retour.commentaire" class="mb-3 text-gray-700">{{ retour.commentaire }}</p>
      <p v-if="retour.surplus" class="mb-3">
        Surplus conservé : demande {{ retour.surplus.reference_demande }} ({{ retour.surplus.statut }})
      </p>

      <!-- Actions du magasinier -->
      <section v-if="estMagasinier && actif" class="border p-3 mb-3">
        <h2 class="font-semibold mb-2">Traiter le retour</h2>

        <div v-if="retour.statut === 'PROPOSE'" class="flex items-end gap-2 mb-2">
          <label>
            <span class="block text-sm">Date d'enlèvement</span>
            <input v-model="dateEnlevement" type="date" class="border p-1" />
          </label>
          <button class="bg-blue-600 text-white px-3 py-1 rounded disabled:opacity-50" :disabled="!dateEnlevement" @click="accepter">
            Accepter le retour
          </button>
        </div>

        <button v-if="retour.statut === 'ACCEPTE'" class="bg-green-600 text-white px-3 py-1 rounded mr-2" @click="confirmer">
          Confirmer l'enlèvement
        </button>

        <button v-if="retour.motif === 'SURPLUS'" class="bg-orange-600 text-white px-3 py-1 rounded" @click="garder">
          Garder le surplus
        </button>
      </section>

      <!-- Décision après délai dépassé -->
      <section v-if="peutDecider && actif && retour.en_retard" class="border border-red-300 p-3 mb-3">
        <h2 class="font-semibold mb-2">Délai dépassé : décision à prendre</h2>

        <label class="block mb-2">
          <span class="block text-sm">Décision</span>
          <select v-model="decision" class="border p-1">
            <option value="RELANCER">Relancer (nouvelle date)</option>
            <option value="A_NOS_FRAIS">Renvoyer à nos frais</option>
            <option v-if="retour.motif === 'SURPLUS'" value="GARDER">Garder le surplus</option>
            <option value="REBUT">Mettre au rebut</option>
          </select>
        </label>

        <label v-if="decision === 'RELANCER' || decision === 'A_NOS_FRAIS'" class="block mb-2">
          <span class="block text-sm">Nouvelle date</span>
          <input v-model="nouvelleDate" type="date" class="border p-1" />
        </label>

        <label class="block mb-2">
          <span class="block text-sm">
            Commentaire <span v-if="decision === 'REBUT'">(obligatoire : accord écrit du fournisseur)</span>
          </span>
          <textarea v-model="commentaire" class="border p-1 w-full" rows="2" />
        </label>

        <button class="bg-red-600 text-white px-3 py-1 rounded" @click="decider">Valider la décision</button>
      </section>

      <p v-if="message" class="text-green-700">{{ message }}</p>
    </template>

    <p v-if="store.erreur" class="text-red-600 mt-3">{{ store.erreur }}</p>
  </div>
</template>