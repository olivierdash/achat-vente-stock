<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useCommandeStore } from '@/stores/commande'

const store = useCommandeStore()

const idBc = ref<number | null>(null)
const reference = ref('')
const dateLivraison = ref(new Date().toISOString().slice(0, 10))
const quantites = ref<Record<number, string>>({})
const message = ref<string | null>(null)
const enCours = ref(false)

onMounted(() => store.charger())

const commandesReceptionnables = computed(() =>
  store.bonsCommande.filter((b) => b.statut === 'EMIS' || b.statut === 'PARTIELLEMENT_RECU'),
)

const lignesOuvertes = computed(() =>
  (store.bonCourant?.lignes ?? []).filter((l) => l.statut_ligne === 'OUVERTE'),
)

const auMoinsUneQuantite = computed(() =>
  Object.values(quantites.value).some((q) => q !== '' && q != null),
)

async function choisirCommande() {
  message.value = null
  store.erreur = null
  quantites.value = {}
  if (idBc.value) {
    await store.chargerDetail(idBc.value)
  }
}

async function soumettre() {
  if (enCours.value || !idBc.value) return
  message.value = null
  store.erreur = null
  enCours.value = true

  try {
    const lignes = lignesOuvertes.value
      .filter((l) => (quantites.value[l.id_bc_ligne] ?? '') !== '')
      .map((l) => ({
        id_bc_ligne: l.id_bc_ligne,
        quantite_annoncee: String(quantites.value[l.id_bc_ligne] ?? '0'),
      }))

    const id = await store.creerLivraison({
      id_bc: idBc.value,
      reference_fournisseur: reference.value,
      date_livraison: dateLivraison.value,
      lignes,
    })

    if (id !== null) {
      message.value = `Bon de livraison n° ${id} enregistré.`
      reference.value = ''
      quantites.value = {}
    }
  } finally {
    enCours.value = false
  }
}
</script>

<template>
  <div class="p-4 max-w-3xl">
    <h1 class="text-xl font-semibold mb-4">Saisir un bon de livraison</h1>

    <label class="block mb-3">
      <span class="block text-sm mb-1">Commande</span>
      <select v-model.number="idBc" class="border p-2 w-full" @change="choisirCommande">
        <option :value="null" disabled>Choisir un bon de commande…</option>
        <option v-for="bc in commandesReceptionnables" :key="bc.id_bc" :value="bc.id_bc">
          {{ bc.reference }} : {{ bc.fournisseur_nom }}
        </option>
      </select>
    </label>

    <template v-if="idBc && store.bonCourant">
      <div class="grid grid-cols-2 gap-3 mb-3">
        <label>
          <span class="block text-sm mb-1">N° du BL du fournisseur</span>
          <input v-model="reference" class="border p-2 w-full" maxlength="50" />
        </label>
        <label>
          <span class="block text-sm mb-1">Date de livraison</span>
          <input v-model="dateLivraison" type="date" class="border p-2 w-full" />
        </label>
      </div>

      <p v-if="lignesOuvertes.length === 0" class="text-gray-600">Aucune ligne ouverte sur cette commande.</p>

      <table v-else class="w-full text-sm border mb-3">
        <thead class="bg-gray-100 text-left">
          <tr>
            <th class="p-2">Produit</th>
            <th class="p-2 text-right">Commandé</th>
            <th class="p-2 text-right">Reliquat</th>
            <th class="p-2 text-right">Quantité annoncée</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="l in lignesOuvertes" :key="l.id_bc_ligne" class="border-t">
            <td class="p-2">{{ l.produit_nom }}</td>
            <td class="p-2 text-right">{{ l.quantite_commandee }} {{ l.unite }}</td>
            <td class="p-2 text-right">{{ l.reliquat }} {{ l.unite }}</td>
            <td class="p-2 text-right">
              <input
                v-model="quantites[l.id_bc_ligne]"
                type="number"
                min="0"
                step="0.001"
                class="border p-1 w-32 text-right"
              />
            </td>
          </tr>
        </tbody>
      </table>

      <button
        class="bg-blue-600 text-white px-4 py-2 rounded disabled:opacity-50"
        :disabled="enCours || !reference || lignesOuvertes.length === 0 || !auMoinsUneQuantite"
        @click="soumettre"
      >
        {{ enCours ? 'Enregistrement…' : 'Enregistrer le BL' }}
      </button>
    </template>

    <p v-if="message" class="text-green-700 mt-3">{{ message }}</p>
    <p v-if="store.erreur" class="text-red-600 mt-3">{{ store.erreur }}</p>
  </div>
</template>