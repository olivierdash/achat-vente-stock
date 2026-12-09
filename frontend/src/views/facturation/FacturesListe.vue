<template>
  <div class="container-fluid py-4 app-bg-container">
    <!-- Header principal -->
    <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-white shadow-card rounded-3">
      <h2 class="h4 mb-0 fw-bold text-dark d-flex align-items-center gap-2">
        📂 Journal des Factures Fournisseurs
      </h2>
      <div class="d-flex align-items-center gap-3">
        <label class="form-check-label form-switch demo-badge cursor-pointer">
          <input
            v-model="store.modeDemo"
            class="form-check-input me-2"
            type="checkbox"
            @change="appliquerFiltres"
          />
          Mode démo
        </label>
        <router-link :to="{ name: 'FactureFormulaire' }" class="btn btn-primary btn-sm px-4 py-2 fw-bold shadow-action">
          🚀 Saisir une Facture
        </router-link>
      </div>
    </div>

    <!-- Barre de filtrage -->
    <div class="card shadow-card mb-4 border-0 rounded-3 overflow-hidden">
      <div class="card-body bg-white border-accent p-3">
        <div class="row g-3 align-items-end">
          <div class="col-md-5">
            <label class="form-label fw-bold small text-secondary">Filtrer par Statut</label>
            <select v-model="filtres.statut" @change="appliquerFiltres" class="form-select border-subtle">
              <option value="">Tous les statuts</option>
              <option value="SAISIE">📝 SAISIE</option>
              <option value="BLOQUEE">🚨 BLOQUEE</option>
              <option value="VALIDEE">✅ VALIDEE</option>
              <option value="PARTIELLEMENT_PAYEE">⏳ PARTIELLEMENT PAYEE</option>
              <option value="PAYEE">💰 PAYEE</option>
              <option value="ANNULEE">⚫ ANNULEE</option>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label fw-bold small text-secondary">ID Bon de Commande (BC)</label>
            <div class="input-group">
              <span class="input-group-text bg-light text-muted border-subtle">#</span>
              <input type="number" v-model.number="filtres.id_bc" @input="appliquerFiltres" class="form-control border-subtle" placeholder="Ex: 100" />
            </div>
          </div>
          <div class="col-md-2 text-end">
            <button @click="reinitialiserFiltres" class="btn btn-outline-secondary w-100 btn-sm fw-semibold">
              🔄 Réinitialiser
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Feedback de chargement -->
    <div v-if="store.chargement" class="text-center py-5 bg-white rounded shadow-card">
      <div class="spinner-border text-primary" role="status"></div>
      <p class="mt-2 text-muted fw-semibold small">Chargement des données en cours…</p>
    </div>

    <!-- Alerte erreur -->
    <div v-if="store.erreur" class="alert alert-warning border-0 shadow-card border-start border-warning border-4 mb-4" role="alert">
      ⚠️ {{ store.erreur }}
    </div>

    <!-- Tableau -->
    <div v-if="!store.chargement" class="card shadow-card border-0 rounded-3 overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr class="small text-uppercase tracking-wider">
              <th class="p-3">ID</th>
              <th class="p-3">Fournisseur</th>
              <th class="p-3">Référence Papier</th>
              <th class="p-3">Date Facture</th>
              <th class="p-3">Échéance</th>
              <th class="p-3 text-end">Montant Total</th>
              <th class="p-3 text-center">Statut</th>
              <th class="p-3 text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="facture in store.factures" :key="facture.id_facture">
              <td class="p-3 fw-bold text-secondary">#{{ facture.id_facture }}</td>
              <td class="p-3 fw-semibold text-dark">{{ facture.fournisseur_nom }}</td>
              <td class="p-3"><code>{{ facture.reference_fournisseur }}</code></td>
              <td class="p-3 text-muted">{{ facture.date_facture }}</td>
              <td class="p-3 text-muted">{{ facture.date_echeance }}</td>
              <td class="p-3 text-end text-nowrap fw-bold text-dark font-mono fs-6">
                {{ (parseFloat(facture.montant_total) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
              </td>
              <td class="p-3 text-center">
                <span :class="['custom-badge', 
                  facture.statut === 'BLOQUEE' ? 'badge-danger' : 
                  facture.statut === 'VALIDEE' ? 'badge-success' :
                  facture.statut === 'PAYEE' ? 'badge-info' :
                  facture.statut === 'PARTIELLEMENT_PAYEE' ? 'badge-warning' :
                  'badge-secondary'
                ]">
                  {{ facture.statut }}
                </span>
              </td>
              <td class="p-3 text-center">
                <router-link 
                  :to="{ name: 'FactureDetail', params: { id: facture.id_facture } }" 
                  class="btn-action"
                >
                  🔍 Gérer
                </router-link>
              </td>
            </tr>
            <tr v-if="store.factures.length === 0">
              <td colspan="8" class="text-center py-5 text-muted fw-semibold">Aucune facture enregistrée dans ce journal.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="d-flex justify-content-between align-items-center gap-3 p-3 bg-light border-top">
        <span class="small text-muted fw-semibold ps-2">
          Factures {{ premiereFacture }}–{{ derniereFacture }} sur <span class="text-dark fw-bold">{{ store.totalFactures }}</span>
        </span>
        <div class="d-flex align-items-center gap-2 pe-2">
          <button
            type="button"
            class="btn btn-sm btn-light border shadow-sm fw-semibold"
            :disabled="page === 1 || store.chargement"
            @click="changerPage(page - 1)"
          >
            ◀️ Précédent
          </button>
          <span class="small badge bg-white border text-dark px-3 py-2 fw-bold font-mono">Page {{ page }} / {{ nombrePages }}</span>
          <button
            type="button"
            class="btn btn-sm btn-light border shadow-sm fw-semibold"
            :disabled="page >= nombrePages || store.chargement"
            @click="changerPage(page + 1)"
          >
            Suivant ▶️
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useFacturationStore } from '@/stores/facturation';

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

<style scoped>
@import url('https://jsdelivr.net');

.app-bg-container {
  background-color: #f4f6f9;
  min-vh-100: 100vh;
}
.shadow-card {
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
.shadow-action {
  box-shadow: 0 4px 8px rgba(13, 110, 253, 0.3);
}
.border-accent {
  border-left: 4px solid #0d6efd !important;
}
.border-subtle {
  border: 1px solid #dee2e6;
}
.demo-badge {
  background-color: #e9ecef;
  padding: 0.5rem 1rem;
  border-radius: 50px;
  border: 1px solid #ced4da;
}
.font-mono {
  font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}
.custom-badge {
  padding: 0.35em 0.65em;
  font-size: .75em;
  font-weight: 700;
  border-radius: 50px;
  display: inline-block;
  font-family: monospace;
}
.badge-danger { background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }
.badge-success { background-color: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
.badge-info { background-color: #cff4fc; color: #055160; border: 1px solid #b6effb; }
.badge-warning { background-color: #fff3cd; color: #664d03; border: 1px solid #ffecb5; }
.badge-secondary { background-color: #e2e3e5; color: #41464b; border: 1px solid #d3d6d8; }

.btn-action {
  color: #0d6efd;
  background-color: transparent;
  border: 1px solid #0d6efd;
  padding: 0.25rem 0.75rem;
  font-weight: 600;
  border-radius: 50px;
  text-decoration: none;
  transition: all 0.2s ease;
}
.btn-action:hover {
  color: #fff;
  background-color: #0d6efd;
  box-shadow: 0 2px 6px rgba(13,110,253,0.2);
}
</style>
