<template>
  <div class="container py-4" v-if="store.factureCourante">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <router-link :to="{ name: 'FacturesListe' }" class="text-decoration-none">← Retour au journal</router-link>
      
      <!-- Bouton d'annulation (Bloqué si payée ou déjà annulée) -->
      <button 
        v-if="peutAnnuler"
        @click="executerAnnulation" 
        class="btn btn-danger"
      >
        🗑️ Annuler cette Facture
      </button>
    </div>

    <!-- Alerte si Facture Bloquée (Section 10.2) -->
    <div v-if="store.factureCourante.statut === 'BLOQUEE'" class="alert alert-danger shadow-sm d-flex align-items-start mb-4">
      <span class="fs-4 me-3">🚨</span>
      <div>
        <h5 class="alert-heading fw-bold">Facture bloquée par le système de rapprochement</h5>
        <p class="mb-0"><strong>Motif(s) détecté(s) :</strong> {{ store.factureCourante.motif_blocage }}</p>
        <small class="text-dark d-block mt-2">Le rôle <strong>ACHAT</strong> a reçu une notification pour résoudre ce litige de quantité ou de tarif.</small>
      </div>
    </div>

    <!-- Fiche d'identité de la Facture -->
    <div class="row g-4">
      <div class="col-md-7">
        <div class="card shadow-sm h-100">
          <div class="card-header bg-dark text-white fw-bold">📄 Informations En-tête</div>
          <div class="card-body">
            <table class="table table-sm table-borderless mb-0">
              <tbody>
                <tr><td class="text-muted" style="width: 200px;">N° interne Facture :</td><td class="fw-bold">#{{ store.factureCourante.id_facture }}</td></tr>
                <tr><td class="text-muted">Fournisseur :</td><td><strong>{{ store.factureCourante.fournisseur_nom }}</strong></td></tr>
                <tr><td class="text-muted">Référence Papier :</td><td><code>{{ store.factureCourante.reference_fournisseur }}</code></td></tr>
                <tr><td class="text-muted">Bon de Commande lié :</td><td><code>{{ store.factureCourante.bc_reference }}</code> (ID: {{ store.factureCourante.id_bc }})</td></tr>
                <tr><td class="text-muted">Enregistrée par :</td><td>Utilisateur #{{ store.factureCourante.id_saisi_par }}</td></tr>
                <tr><td class="text-muted">Date Émission :</td><td>{{ store.factureCourante.date_facture }}</td></tr>
                <tr><td class="text-muted">Date Réception :</td><td>{{ store.factureCourante.date_reception }}</td></tr>
                <tr><td class="text-muted">Date Échéance :</td><td class="fw-bold text-secondary">{{ store.factureCourante.date_echeance }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- États du Solde Comptable (v_facture_solde) -->
      <div class="col-md-5">
        <div class="card shadow-sm h-100 border-primary">
          <div class="card-header bg-primary text-white fw-bold">💰 État du Solde Financier</div>
          <div class="card-body d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex justify-content-between mb-2">
                <span>Montant Facturé :</span>
                <span class="fw-bold">{{ formatMontant(store.factureCourante.montant_total) }}</span>
              </div>
              <div class="d-flex justify-content-between text-success mb-2">
                <span>Montant Déjà Payé :</span>
                <span>+ {{ formatMontant(store.factureCourante.montant_paye) }}</span>
              </div>
            </div>
            <div class="border-top pt-3 text-end">
              <span class="text-muted small d-block">Reste à décaisser :</span>
              <span class="fs-3 fw-bold text-danger">{{ formatMontant(store.factureCourante.reste_a_payer) }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div v-else-if="store.chargement" class="text-center py-5">
    <div class="spinner-border text-secondary"></div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { useFacturationStore } from '@/stores/facturation';

const props = defineProps({
  id: { type: [String, Number], required: true }
});

const store = useFacturationStore();

const peutAnnuler = computed(() => {
  const statut = store.factureCourante?.statut;
  return statut !== 'PAYEE' && statut !== 'PARTIELLEMENT_PAYEE' && statut !== 'ANNULEE';
});

const executerAnnulation = async () => {
  if (confirm("Êtes-vous certain de vouloir annuler cette facture ? Cette action modifiera son statut de manière définitive.")) {
    try {
      await store.annulerFacture(Number(props.id));
      alert("La facture a été passée sous le statut ANNULEE.");
    } catch (err) {
      alert(`Erreur d'annulation : ${err.message}`);
    }
  }
};

const formatMontant = (valeur) => {
  return `${Number(valeur || 0).toLocaleString()} Ar`;
};

onMounted(() => {
  store.chargerFactureUnique(Number(props.id));
});
</script>
