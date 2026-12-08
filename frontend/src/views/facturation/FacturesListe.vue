<template>
  <div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="h3 mb-0">📁 Gestion des Factures Fournisseurs</h2>
      <router-link :to="{ name: 'FactureFormulaire' }" class="btn btn-primary">
        ➕ Saisir une Facture
      </router-link>
    </div>

    <!-- Barre de Filtres -->
    <div class="card shadow-sm mb-4">
      <div class="card-body bg-light">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label fw-bold small">Filtrer par Statut</label>
            <select v-model="filtres.statut" @change="appliquerFiltres" class="form-select">
              <option value="">Tous les statuts</option>
              <option value="SAISIE">📝 SAISIE</option>
              <option value="BLOQUEE">❌ BLOQUEE (Erreur rapprochement)</option>
              <option value="VALIDEE">✅ VALIDEE</option>
              <option value="PARTIELLEMENT_PAYEE">⏳ PARTIELLEMENT PAYEE</option>
              <option value="PAYEE">💰 PAYEE</option>
              <option value="ANNULEE">⚫ ANNULEE</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-bold small">ID Fournisseur</label>
            <input type="number" v-model.number="filtres.id_fournisseur" @input="appliquerFiltres" class="form-control" placeholder="Ex: 12" />
          </div>
          <div class="col-md-4 text-end">
            <button @click="reinitialiserFiltres" class="btn btn-outline-secondary btn-sm">Réinitialiser</button>
          </div>
        </div>
      </div>
    </div>

    <!-- États de chargement et erreurs -->
    <div v-if="store.chargement" class="text-center py-5">
      <div class="spinner-border text-primary" role="status"></div>
      <p class="mt-2 text-muted">Chargement du journal des factures...</p>
    </div>

    <div v-else-if="store.erreur" class="alert alert-danger" role="alert">
      ⚠️ Erreur : {{ store.erreur }}
    </div>

    <!-- Tableau principal -->
    <div v-else class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th>ID</th>
              <th>Fournisseur</th>
              <th>Référence</th>
              <th>Date Facture</th>
              <th>Échéance</th>
              <th class="text-end">Montant Total</th>
              <th class="text-center">Statut</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="facture in store.factures" :key="facture.id_facture">
              <td class="fw-bold">#{{ facture.id_facture }}</td>
              <td>{{ facture.fournisseur_nom }}</td>
              <td><code>{{ facture.reference_fournisseur }}</code></td>
              <td>{{ facture.date_facture }}</td>
              <td>
                <span :class="{'text-danger fw-bold': estEnRetard(facture.date_echeance) && facture.reste_a_payer > 0}">
                  {{ facture.date_echeance }}
                </span>
              </td>
              <td class="text-end fw-bold">{{ Number(facture.montant_total).toLocaleString() }} Ar</td>
              <td class="text-center">
                <span :class="badgeStatut(facture.statut)">{{ facture.statut }}</span>
              </td>
              <td class="text-center">
                <router-link :to="{ name: 'FactureDetail', params: { id: facture.id_facture } }" class="btn btn-sm btn-outline-primary">
                  🔍 Consulter / Rapprocher
                </router-link>
              </td>
            </tr>
            <tr v-if="store.factures.length === 0">
              <td colspan="8" class="text-center py-4 text-muted">Aucune facture ne correspond à ces critères.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useFacturationStore } from '@/stores/facturation';

const store = useFacturationStore();
const filtres = ref({ statut: '', id_fournisseur: '', id_bc: '' });

const appliquerFiltres = () => {
  store.chargerFactures(filtres.value);
};

const reinitialiserFiltres = () => {
  filtres.value = { statut: '', id_fournisseur: '', id_bc: '' };
  appliquerFiltres();
};

const badgeStatut = (statut) => {
  const classes = {
    SAISIE: 'badge bg-secondary',
    BLOQUEE: 'badge bg-danger',
    VALIDEE: 'badge bg-success',
    PARTIELLEMENT_PAYEE: 'badge bg-warning text-dark',
    PAYEE: 'badge bg-info text-dark',
    ANNULEE: 'badge bg-dark'
  };
  return classes[statut] || 'badge bg-light text-dark';
};

const estEnRetard = (dateEcheance) => {
  return new Date(dateEcheance) < new Date();
};

onMounted(() => {
  store.chargerFactures();
});
</script>
