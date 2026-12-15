<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Produits</h1>
      <button
        @click="ouvrirFormulaire()"
        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow"
      >
        + Nouveau produit
      </button>
    </div>

    <p v-if="erreurChargement" class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm">
      {{ erreurChargement }}
    </p>

    <p v-if="messageSucces" class="mb-4 p-3 rounded bg-green-50 text-green-700 text-sm">
      {{ messageSucces }}
    </p>

    <div class="bg-white shadow rounded-lg overflow-hidden">
      <TableauDonnees
        :colonnes="colonnes"
        :lignes="produits"
        :chargement="chargementListe"
        cle-ligne="id_produit"
        vide-message="Aucun produit trouvé."
      >
        <template #cellule-code="{ valeur }">
          <span class="font-bold">{{ valeur }}</span>
        </template>
        <template #cellule-actions="{ ligne }">
          <button
            @click="ouvrirFormulaire(ligne as Produit)"
            class="text-indigo-600 hover:text-indigo-900"
          >
            Modifier
          </button>
        </template>
      </TableauDonnees>
    </div>

    <!-- Modal Formulaire -->
    <div
      v-if="modalOuverte"
      class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
      @click.self="fermerFormulaire"
    >
      <div class="bg-white rounded-lg p-6 w-full max-w-lg">
        <h2 class="text-xl font-bold mb-4">
          {{ form.id ? 'Modifier' : 'Créer' }} un produit
        </h2>

        <p v-if="erreurSauvegarde" class="mb-4 p-3 rounded bg-red-50 text-red-700 text-sm">
          {{ erreurSauvegarde }}
        </p>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm mb-1">Code</label>
            <input
              v-model="form.code"
              type="text"
              class="w-full border p-2 rounded"
              :disabled="enregistrement"
            />
          </div>
          <div>
            <label class="block text-sm mb-1">Nom</label>
            <input
              v-model="form.nom"
              type="text"
              class="w-full border p-2 rounded"
              :disabled="enregistrement"
            />
          </div>
          <div>
            <label class="block text-sm mb-1">Unité (kg, t, pièce...)</label>
            <input
              v-model="form.unite"
              type="text"
              class="w-full border p-2 rounded"
              :disabled="enregistrement"
            />
          </div>
          <div>
            <label class="block text-sm mb-1">ID Catégorie</label>
            <input
              v-model.number="form.id_categorie"
              type="number"
              min="1"
              class="w-full border p-2 rounded"
              :disabled="enregistrement"
            />
          </div>
          <div>
            <label class="block text-sm mb-1">Tolérance (%)</label>
            <input
              v-model.number="form.tolerance_pct"
              type="number"
              min="0"
              class="w-full border p-2 rounded"
              :disabled="enregistrement"
            />
          </div>
          <div>
            <label class="block text-sm mb-1">Quarantaine max (j)</label>
            <input
              v-model.number="form.duree_max_quarantaine_jours"
              type="number"
              min="1"
              class="w-full border p-2 rounded"
              :disabled="enregistrement"
            />
          </div>
        </div>

        <div class="flex justify-end gap-2 mt-6">
          <button
            type="button"
            @click="fermerFormulaire"
            class="px-4 py-2 border rounded"
            :disabled="enregistrement"
          >
            Annuler
          </button>
          <button
            type="button"
            @click="sauvegarder"
            class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700"
            :disabled="enregistrement"
          >
            {{ enregistrement ? 'Enregistrement...' : 'Enregistrer' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import TableauDonnees from '@/components/common/TableauDonnees.vue'
import { getProduits, creerProduit, modifierProduit } from '@/api/socle'

type Produit = {
  id_produit: number
  code: string
  nom: string
  unite: string
  id_categorie: number
  tolerance_pct: number
  duree_max_quarantaine_jours: number
}

type ProduitForm = {
  id: number | null
  code: string
  nom: string
  unite: string
  id_categorie: number
  tolerance_pct: number
  duree_max_quarantaine_jours: number
}

const produits = ref<Produit[]>([])
const chargementListe = ref(false)
const erreurChargement = ref('')
const messageSucces = ref('')

const modalOuverte = ref(false)
const enregistrement = ref(false)
const erreurSauvegarde = ref('')

const form = ref<ProduitForm>({
  id: null,
  code: '',
  nom: '',
  unite: '',
  id_categorie: 1,
  tolerance_pct: 0,
  duree_max_quarantaine_jours: 7
})

const colonnes = [
  { cle: 'code', libelle: 'Code', triable: true },
  { cle: 'nom', libelle: 'Nom', triable: true },
  { cle: 'id_categorie', libelle: 'Catégorie (ID)', triable: true },
  { cle: 'actions', libelle: 'Actions' }
]

const charger = async () => {
  chargementListe.value = true
  erreurChargement.value = ''
  try {
    const res: any = await getProduits()
    produits.value = res
  } catch (e: any) {
    erreurChargement.value = e?.message ?? 'Erreur lors du chargement des produits.'
  } finally {
    chargementListe.value = false
  }
}

const ouvrirFormulaire = (p: Produit | null = null) => {
  erreurSauvegarde.value = ''
  messageSucces.value = ''
  if (p) {
    form.value = {
      id: p.id_produit,
      code: p.code,
      nom: p.nom,
      unite: p.unite,
      id_categorie: p.id_categorie,
      tolerance_pct: p.tolerance_pct,
      duree_max_quarantaine_jours: p.duree_max_quarantaine_jours
    }
  } else {
    form.value = {
      id: null,
      code: '',
      nom: '',
      unite: '',
      id_categorie: 1,
      tolerance_pct: 0,
      duree_max_quarantaine_jours: 7
    }
  }
  modalOuverte.value = true
}

const fermerFormulaire = () => {
  if (enregistrement.value) return
  modalOuverte.value = false
}

const sauvegarder = async () => {
  if (!form.value.code.trim() || !form.value.nom.trim() || !form.value.unite.trim()) {
    erreurSauvegarde.value = 'Code, nom et unité sont obligatoires.'
    return
  }
  if (!form.value.id_categorie || form.value.id_categorie <= 0) {
    erreurSauvegarde.value = 'La catégorie est obligatoire.'
    return
  }
  if (form.value.tolerance_pct < 0) {
    erreurSauvegarde.value = 'La tolérance doit être supérieure ou égale à 0.'
    return
  }
  if (!form.value.duree_max_quarantaine_jours || form.value.duree_max_quarantaine_jours <= 0) {
    erreurSauvegarde.value = 'La durée de quarantaine doit être supérieure à 0.'
    return
  }

  enregistrement.value = true
  erreurSauvegarde.value = ''
  messageSucces.value = ''

  try {
    const payload = {
      code: form.value.code.trim(),
      nom: form.value.nom.trim(),
      unite: form.value.unite.trim(),
      id_categorie: form.value.id_categorie,
      tolerance_pct: form.value.tolerance_pct,
      duree_max_quarantaine_jours: form.value.duree_max_quarantaine_jours
    }

    if (form.value.id) {
      await modifierProduit(form.value.id, payload)
      messageSucces.value = `Produit « ${payload.nom} » modifié.`
    } else {
      await creerProduit(payload)
      messageSucces.value = `Produit « ${payload.nom} » créé.`
    }

    modalOuverte.value = false
    await charger()
    setTimeout(() => {
      messageSucces.value = ''
    }, 4000)
  } catch (e: any) {
    erreurSauvegarde.value = e?.message ?? 'Erreur lors de la sauvegarde.'
  } finally {
    enregistrement.value = false
  }
}

onMounted(() => charger())
</script>