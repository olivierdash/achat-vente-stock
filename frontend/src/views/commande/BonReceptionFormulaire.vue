<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useCommandeStore } from '@/stores/commande'
import type { SaisieReception } from '@/api/commande'
import LigneReception from '@/components/commande/LigneReception.vue'

const route = useRoute()
const store = useCommandeStore()

const idBl = ref<number | null>(null)
const saisies = ref<Record<number, SaisieReception>>({})
const message = ref<string | null>(null)

const livraisonsARecevoir = computed(() => store.livraisons.filter((b) => !b.id_br))
const lignes = computed(() => store.livraisonCourante?.lignes ?? [])
const reception = computed(() => store.receptionCourante)

onMounted(async () => {
  await store.chargerLivraisons()
  const depuis = Number(route.query.bl ?? 0)
  if (depuis > 0) {
    idBl.value = depuis
    await choisirLivraison()
  }
})

async function choisirLivraison() {
  message.value = null
  saisies.value = {}
  store.receptionCourante = null
  if (!idBl.value) return

  await store.chargerLivraison(idBl.value)
  // Pré-remplissage : tout ce qui est annoncé est supposé accepté ; le magasinier corrige.
  for (const l of lignes.value) {
    saisies.value[l.id_bc_ligne] = {
      quantite_recue: l.quantite_annoncee,
      quantite_acceptee: l.quantite_annoncee,
      quantite_quarantaine: '0',
      quantite_refusee_qualite: '0',
      quantite_refusee_surplus: '0',
      date_peremption: '',
    }
  }
}

async function enregistrer() {
  message.value = null
  if (!idBl.value) return

  const id = await store.creerReception({
    id_bl: idBl.value,
    lignes: lignes.value.map((l) => ({ id_bc_ligne: l.id_bc_ligne, ...(saisies.value[l.id_bc_ligne] as SaisieReception) })),
  })
  if (id !== null) {
    message.value = `Bon de réception enregistré en brouillon. Vérifiez puis validez.`
  }
}

async function valider() {
  message.value = null
  if (reception.value && (await store.validerReception(reception.value.id_br))) {
    message.value = 'Réception validée : le stock est à jour.'
  }
}
</script>

<template>
  <div class="p-4 max-w-4xl">
    <h1 class="text-xl font-semibold mb-4">Réceptionner une livraison</h1>

    <label class="block mb-3">
      <span class="block text-sm mb-1">Bon de livraison à réceptionner</span>
      <select v-model.number="idBl" class="border p-2 w-full" :disabled="!!reception" @change="choisirLivraison">
        <option :value="null" disabled>Choisir un bon de livraison…</option>
        <option v-for="b in livraisonsARecevoir" :key="b.id_bl" :value="b.id_bl">
          {{ b.reference_fournisseur }} : {{ b.reference_bc }} ({{ b.fournisseur_nom }})
        </option>
      </select>
    </label>

    <!-- Phase 1 : saisie du constat -->
    <template v-if="idBl && !reception">
      <LigneReception
        v-for="l in lignes"
        :key="l.id_bc_ligne"
        :ligne="l"
        :model-value="saisies[l.id_bc_ligne] as SaisieReception"
        @update:model-value="saisies[l.id_bc_ligne] = $event"
      />
      <button class="bg-blue-600 text-white px-4 py-2 rounded" :disabled="lignes.length === 0" @click="enregistrer">
        Enregistrer le brouillon
      </button>
    </template>

    <!-- Phase 2 : relecture et validation -->
    <template v-if="reception">
      <h2 class="font-semibold mb-2">{{ reception.reference }} : {{ reception.statut }}</h2>
      <table class="w-full text-sm border mb-3">
        <thead class="bg-gray-100 text-left">
          <tr>
            <th class="p-2">Produit</th>
            <th class="p-2 text-right">Reçu</th>
            <th class="p-2 text-right">Accepté</th>
            <th class="p-2 text-right">Quarantaine</th>
            <th class="p-2 text-right">Refus qualité</th>
            <th class="p-2 text-right">Refus surplus</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="l in reception.lignes" :key="l.id_br_ligne" class="border-t">
            <td class="p-2">{{ l.produit_nom }}</td>
            <td class="p-2 text-right">{{ l.quantite_recue }} {{ l.unite }}</td>
            <td class="p-2 text-right">{{ l.quantite_acceptee }}</td>
            <td class="p-2 text-right">{{ l.quantite_quarantaine }}</td>
            <td class="p-2 text-right">{{ l.quantite_refusee_qualite }}</td>
            <td class="p-2 text-right">{{ l.quantite_refusee_surplus }}</td>
          </tr>
        </tbody>
      </table>

      <button
        v-if="reception.statut === 'BROUILLON'"
        class="bg-green-600 text-white px-4 py-2 rounded"
        @click="valider"
      >
        Valider la réception
      </button>
    </template>

    <p v-if="message" class="text-green-700 mt-3">{{ message }}</p>
    <p v-if="store.erreur" class="text-red-600 mt-3">{{ store.erreur }}</p>
  </div>
</template>