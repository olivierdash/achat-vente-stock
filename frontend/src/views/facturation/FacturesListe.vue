<template>
  <div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="h4 mb-0">Journal des Factures Fournisseurs</h2>
      <div class="d-flex align-items-center gap-3">
        <label class="form-check-label">
          <input
            v-model="store.modeDemo"
            class="form-check-input me-2"
            type="checkbox"
            @change="appliquerFiltres"
          />
          Mode démo
        </label>
        <router-link :to="{ name: 'FactureFormulaire' }" class="btn btn-primary">
          Saisir une Facture
        </router-link>
      </div>
    </div>

    <div class="card shadow-sm mb-4 border-0">
      <div class="card-body bg-light rounded">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label fw-bold small text-secondary">Filtrer par Statut</label>
            <select v-model="filtres.statut" @change="appliquerFiltres" class="form-select">
              <option value="">Tous les statuts</option>
              <option value="SAISIE">SAISIE</option>
              <option value="BLOQUEE">BLOQUEE</option>
              <option value="VALIDEE">VALIDEE</option>
              <option value="PARTIELLEMENT_PAYEE">PARTIELLEMENT PAYEE</option>
              <option value="PAYEE">PAYEE</option>
              <option value="ANNULEE">ANNULEE</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-bold small text-secondary">ID Bon de Commande (BC)</label>
            <input type="number" v-model.number="filtres.id_bc" @input="appliquerFiltres" class="form-control" placeholder="Ex: 100" />
          </div>
          <div class="col-md-4 text-end">
            <button @click="reinitialiserFiltres" class="btn btn-outline-secondary btn-sm">Réinitialiser</button>
          </div>
        </div>
      </div>
    </div>

    <div v-if="store.chargement" class="text-center py-5">
      Chargement…
    </div>

    <div v-if="store.erreur" class="alert alert-warning" role="alert">
      ⚠️ {{ store.erreur }}
    </div>

    <div v-if="!store.chargement" class="card shadow-sm border-0">
      <div class="table-responsive rounded">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th>ID</th>
              <th>Fournisseur</th>
              <th>Référence Papier</th>
              <th>Date Facture</th>
              <th>Échéance</th>
              <th class="text-end">Montant Total</th>
              <th class="text-center">Statut</th>
              <th class="text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="facture in store.factures" :key="facture.id_facture">
              <td class="fw-bold">#{{ facture.id_facture }}</td>
              <td>{{ facture.fournisseur_nom }}</td>
              <td><code>{{ facture.reference_fournisseur }}</code></td>
              <td>{{ facture.date_facture }}</td>
              <td>{{ facture.date_echeance }}</td>

              <!--<td class="text-end text-nowrap">
                <MontantAr :valeur="facture.montant_total" class="fw-bold text-dark" />
              </td>
              <td class="text-center">
                  <StatutBadge :statut="facture.statut" />
                </td>-->

                <td class="text-end text-nowrap fw-bold text-dark">
                {{ (parseFloat(facture.montant_total) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
              </td>
              <td class="text-center">
                <span :class="['badge', facture.statut === 'BLOQUEE' ? 'bg-danger' : 'bg-success']">
                  {{ facture.statut }}
                </span>
              </td>
              <td class="text-center">
                <router-link 
                  :to="{ name: 'FactureDetail', params: { id: facture.id_facture } }" 
                  class="btn btn-sm btn-outline-primary"
                >
                 Voir / gérer
                </router-link>
              </td>
            </tr>
            <tr v-if="store.factures.length === 0">
              <td colspan="8" class="text-center py-4 text-muted small">Aucune facture enregistrée.</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="d-flex justify-content-between align-items-center gap-3 p-3">
        <span class="small text-muted">
          Factures {{ premiereFacture }}–{{ derniereFacture }} sur {{ store.totalFactures }}
        </span>
        <div class="d-flex align-items-center gap-2">
          <button
            type="button"
            class="btn btn-sm btn-outline-secondary"
            :disabled="page === 1 || store.chargement"
            @click="changerPage(page - 1)"
          >
            Précédent
          </button>
          <span class="small">Page {{ page }} / {{ nombrePages }}</span>
          <button
            type="button"
            class="btn btn-sm btn-outline-secondary"
            :disabled="page >= nombrePages || store.chargement"
            @click="changerPage(page + 1)"
          >
            Suivant
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useFacturationStore } from '@/stores/facturation';
//import MontantAr from '@/components/common/MontantAr.vue';
//import StatutBadge from '@/components/common/StatutBadge.vue';
const store = useFacturationStore();
const filtres = ref({ statut: '', id_bc: '' });
const taillePage = 20;
const page = ref(1);
const nombrePages = computed(() => Math.max(1, Math.ceil(store.totalFactures / taillePage)));
const premiereFacture = computed(() => store.totalFactures === 0 ? 0 : (page.value - 1) * taillePage + 1);
const derniereFacture = computed(() => Math.min(page.value * taillePage, store.totalFactures));

const appliquerFiltres = () => {
  page.value = 1;
  chargerPage();
};

const chargerPage = () => {
  store.chargerFactures({
    ...filtres.value,
    limite: taillePage,
    decalage: (page.value - 1) * taillePage
  });
};

const changerPage = (nouvellePage) => {
  page.value = nouvellePage;
  chargerPage();
};

const reinitialiserFiltres = () => {
  filtres.value = { statut: '', id_bc: '' };
  appliquerFiltres();
};

onMounted(() => {
  chargerPage();
});
</script>
