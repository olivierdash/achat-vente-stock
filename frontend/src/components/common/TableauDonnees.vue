<script setup>
import { computed, ref } from 'vue'
import Chargement from './Chargement.vue'
import EtatVide from './EtatVide.vue'

const props = defineProps({
  colonnes: {
    type: Array,
    required: true
    // [{ cle: 'reference', libelle: 'Référence', triable: true, format: (val, ligne) => string }]
  },
  lignes:          { type: Array, default: () => [] },
  chargement:      { type: Boolean, default: false },
  videMessage:     { type: String, default: 'Aucun résultat.' },
  cleLigne:        { type: String, default: 'id' },
  parPage:         { type: Number, default: 20 }
})

const tri = ref({ cle: null, sens: 'asc' }) // 'asc' | 'desc'
const page = ref(1)

const lignesTriees = computed(() => {
  if (!tri.value.cle) return props.lignes
  const cle = tri.value.cle
  const signe = tri.value.sens === 'asc' ? 1 : -1
  return [...props.lignes].sort((a, b) => {
    const va = a?.[cle]
    const vb = b?.[cle]
    if (va === vb) return 0
    if (va === null || va === undefined) return 1
    if (vb === null || vb === undefined) return -1
    return va > vb ? signe : -signe
  })
})

const nbPages = computed(() =>
  Math.max(1, Math.ceil(lignesTriees.value.length / props.parPage))
)

const lignesPage = computed(() => {
  const debut = (page.value - 1) * props.parPage
  return lignesTriees.value.slice(debut, debut + props.parPage)
})

function trier(cle) {
  if (!cle) return
  if (tri.value.cle === cle) {
    tri.value.sens = tri.value.sens === 'asc' ? 'desc' : 'asc'
  } else {
    tri.value = { cle, sens: 'asc' }
  }
  page.value = 1
}

function valeurAffichee(colonne, ligne) {
  const brute = ligne?.[colonne.cle]
  return colonne.format ? colonne.format(brute, ligne) : brute
}
</script>

<template>
  <div class="tableau">
    <Chargement v-if="chargement" />

    <EtatVide v-else-if="!lignes.length" :message="videMessage" />

    <template v-else>
      <table>
        <thead>
          <tr>
            <th
              v-for="colonne in colonnes"
              :key="colonne.cle"
              :class="{ triable: colonne.triable }"
              @click="colonne.triable && trier(colonne.cle)"
            >
              {{ colonne.libelle }}
              <span v-if="tri.cle === colonne.cle" class="fleche" aria-hidden="true">
                {{ tri.sens === 'asc' ? '▲' : '▼' }}
              </span>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="ligne in lignesPage" :key="ligne[cleLigne]">
            <td v-for="colonne in colonnes" :key="colonne.cle">
              <slot :name="`cellule-${colonne.cle}`" :ligne="ligne" :valeur="ligne?.[colonne.cle]">
                {{ valeurAffichee(colonne, ligne) }}
              </slot>
            </td>
          </tr>
        </tbody>
      </table>

      <nav v-if="nbPages > 1" class="pagination" aria-label="Pagination">
        <button :disabled="page === 1" @click="page--">‹</button>
        <span>Page {{ page }} / {{ nbPages }}</span>
        <button :disabled="page === nbPages" @click="page++">›</button>
      </nav>
    </template>
  </div>
</template>

<style scoped>
.tableau {
  width: 100%;
}
table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.9rem;
}
th, td {
  text-align: left;
  padding: 0.55rem 0.7rem;
  border-bottom: 1px solid #e5e5e5;
}
th {
  background: #f7f7f7;
  font-weight: 600;
  color: #333;
  user-select: none;
}
th.triable { cursor: pointer; }
th.triable:hover { background: #efefef; }
.fleche { margin-left: 0.3rem; font-size: 0.7rem; color: #888; }
tbody tr:hover { background: #fafafa; }
.pagination {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.6rem;
  padding: 0.6rem 0.2rem;
  font-size: 0.85rem;
  color: #555;
}
.pagination button {
  border: 1px solid #ccc;
  background: #fff;
  border-radius: 4px;
  padding: 0.2rem 0.6rem;
  cursor: pointer;
}
.pagination button:disabled { opacity: 0.4; cursor: not-allowed; }
</style>