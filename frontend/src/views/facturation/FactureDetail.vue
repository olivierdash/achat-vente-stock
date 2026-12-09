<template>
  <div class="container py-4 app-bg-container">
    <!-- Erreur globale -->
    <div v-if="store.erreur" class="alert alert-warning border-custom-warn shadow-card mb-3" role="alert">
      ⚠️ {{ store.erreur }}
    </div>

    <template v-if="store.factureCourante">
      <!-- Top actions -->
      <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-white shadow-card rounded-3">
        <router-link :to="{ name: 'FacturesListe' }" class="text-decoration-none fw-semibold">🔙 Retour au journal</router-link>
        <button 
          v-if="!['PAYEE', 'PARTIELLEMENT_PAYEE', 'ANNULEE'].includes(store.factureCourante.statut)"
          @click="demanderAnnulation" 
          class="btn btn-sm btn-danger px-4 fw-bold shadow-sm rounded-pill"
        >
          🗑️ Annuler cette Facture
        </button>
      </div>

      <!-- Alerte Blocage Écart Rapprochement (Section 10.2) -->
      <div v-if="store.factureCourante.statut === 'BLOQUEE'" class="alert-danger-custom mb-4 shadow-sm bg-white p-3 rounded-3">
        <span class="fs-3 me-3">🚨</span>
        <div>
          <h5 class="fw-bold text-danger small mb-1 text-uppercase">Facture bloquée en écart de rapprochement automatique</h5>
          <p class="mb-0 small text-dark fw-medium font-mono error-box mt-2">
            {{ store.factureCourante.motif_blocage }}
          </p>
        </div>
      </div>

      <!-- Fiche d'identité et soldes -->
      <div class="row g-4 mb-4">
        <!-- Informations d'entête -->
        <div class="col-md-7">
          <div class="card shadow-card border-0 rounded-3 h-100 overflow-hidden">
            <div class="card-header bg-dark text-white fw-bold small py-3">📋 En-tête et Liaisons Dossier</div>
            <div class="card-body bg-white p-3">
              <table class="table table-sm table-hover table-borderless mb-0 small align-middle">
                <tbody>
                  <tr class="border-bottom"><td class="text-muted py-2" style="width: 180px;">N° Enregistrement :</td><td class="fw-bold text-secondary">#{{ store.factureCourante.id_facture }}</td></tr>
                  <tr class="border-bottom"><td class="text-muted py-2">Fournisseur :</td><td class="fw-bold text-dark fs-6">{{ store.factureCourante.fournisseur_nom }}</td></tr>
                  <tr class="border-bottom"><td class="text-muted py-2">Référence Papier :</td><td><code class="fs-6">{{ store.factureCourante.reference_fournisseur }}</code></td></tr>
                  <tr class="border-bottom"><td class="text-muted py-2">Bon de Commande lié :</td><td><span class="badge-bc font-mono">{{ store.factureCourante.bc_reference }}</span></td></tr>
                  <tr class="border-bottom"><td class="text-muted py-2">Date Facture :</td><td class="text-muted">{{ store.factureCourante.date_facture }}</td></tr>
                  <tr><td class="text-muted py-2">Date Échéance :</td><td class="text-primary fw-bold font-mono fs-6">{{ store.factureCourante.date_echeance }}</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Solde Comptable -->
        <div class="col-md-5">
          <div class="card shadow-card border-0 border-accent-blue rounded-3 h-100 overflow-hidden">
            <div class="card-header bg-primary text-white fw-bold small py-3">💰 Situation du Solde Financier</div>
            <div class="card-body bg-white d-flex flex-column justify-content-between p-4">
              <div class="small">
                <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                  <span class="text-secondary fw-semibold">Montant Net Facturé :</span>
                  <span class="fw-bold text-dark font-mono fs-5">
                    {{ (parseFloat(store.factureCourante.montant_total) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
                  </span>
                </div>
                <div class="d-flex justify-content-between text-success mb-2 pb-2 border-bottom">
                  <span class="fw-semibold">Total Encaissé/Payé :</span>
                  <span class="font-mono fw-bold">
                    + {{ (parseFloat(store.factureCourante.montant_paye) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
                  </span>
                </div>
              </div>
              <div class="pt-3 text-end bg-light p-3 rounded-3 border">
                <span class="text-muted small d-block fw-bold text-uppercase tracking-wider mb-1">Reste à décaisser :</span>
                <span class="fs-3 fw-bold text-danger font-mono">
                  {{ (parseFloat(store.factureCourante.reste_a_payer) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Liste des lignes détaillées -->
      <div class="card shadow-card border-0 rounded-3 overflow-hidden">
        <div class="card-header bg-secondary text-white fw-bold small py-3">🔍 Lignes de facture de rapprochement d'usine</div>
        <div v-if="store.factureCourante.lignes?.length" class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary border-bottom">
              <tr>
                <th class="p-3">Produit</th>
                <th class="p-3 text-center">Réception (BR)</th>
                <th class="p-3 text-end">Quantité</th>
                <th class="p-3 text-end">Prix unitaire</th>
                <th class="p-3 text-end">Total Ligne</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="ligne in store.factureCourante.lignes" :key="ligne.id_facture_ligne">
                <td class="p-3 fw-semibold text-dark">{{ ligne.produit_nom }}</td>
                <td class="p-3 text-center"><span class="badge-br font-mono">#{{ ligne.id_br_ligne }}</span></td>
                <td class="p-3 text-end fw-semibold text-secondary font-mono">{{ ligne.quantite_facturee }}</td>
                <td class="p-3 text-end text-muted font-mono">{{ Number(ligne.prix_unitaire).toLocaleString('fr-FR') }} Ar</td>
                <td class="p-3 text-end fw-bold text-dark font-mono fs-6">
                  {{ (Number(ligne.quantite_facturee) * Number(ligne.prix_unitaire)).toLocaleString('fr-FR') }} Ar
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="text-muted small p-4 mb-0 text-center fw-semibold bg-white">Aucune ligne de rapprochement d'achat rattachée.</p>
      </div>
    </template>

    <div v-else-if="!store.chargement" class="alert alert-danger border-0 shadow-card text-center fw-semibold py-4" role="alert">
      ❌ Facture introuvable.
    </div>

    <!-- Loader -->
    <div v-if="store.chargement" class="text-center py-5 bg-white rounded shadow-card">
      <div class="spinner-border text-secondary" role="status"></div>
      <p class="mt-2 text-muted small fw-semibold">Récupération des lignes détaillées…</p>
    </div>
  </div>
</template>

<script setup>
import { watch } from 'vue';
import { useFacturationStore } from '@/stores/facturation';

const props = defineProps({
  id: { type: [String, Number], required: true }
});

const store = useFacturationStore();

const demanderAnnulation = async () => {
  if (confirm("Confirmer l'annulation définitive de cette pièce ?")) {
    try {
      await store.annulerFacture(Number(props.id));
      alert("Facture annulée avec succès.");
    } catch (err) {
      alert(err.message);
    }
  }
};

watch(() => props.id, (id) => store.chargerFactureUnique(Number(id)), { immediate: true });
</script>

<style scoped>
@import url('https://jsdelivr.net');

.app-bg-container {
  background-color: #f4f6f9;
  min-height: 100vh;
}
.shadow-card {
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
.border-custom-warn {
  border-left: 4px solid #ffc107;
}
.border-accent-blue {
  border-left: 4px solid #0d6efd !important;
}
.alert-danger-custom {
  display: flex;
  align-items: start;
  border-left: 5px solid #dc3545;
  background: #fff;
  padding: 1rem;
}
.error-box {
  background-color: #f8d7da;
  color: #842029;
  padding: 0.5rem;
  border-radius: 4px;
  border: 1px solid #f5c2c7;
}
.font-mono {
  font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}
.badge-bc {
  background: #f8f9fa;
  border: 1px solid #dee2e6;
  padding: 2px 6px;
  border-radius: 4px;
}
.badge-br {
  background: #e9ecef;
  color: #495057;
  padding: 2px 6px;
  border-radius: 4px;
}
</style>
