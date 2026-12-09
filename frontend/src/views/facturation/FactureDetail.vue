<template>
  <div class="container py-4">
    <div v-if="store.erreur" class="alert alert-warning" role="alert">
      ⚠️ {{ store.erreur }}
    </div>

    <template v-if="store.factureCourante">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <router-link :to="{ name: 'FacturesListe' }" class="text-decoration-none">← Retour au journal</router-link>
      <button 
        v-if="!['PAYEE', 'PARTIELLEMENT_PAYEE', 'ANNULEE'].includes(store.factureCourante.statut)"
        @click="demanderAnnulation" 
        class="btn btn-sm btn-danger"
      >
        🗑️ Annuler cette Facture
      </button>
    </div>

    <!-- Alerte Blocage Écart Rapprochement (Section 10.2) -->
    <div v-if="store.factureCourante.statut === 'BLOQUEE'" class="alert alert-danger d-flex align-items-start border-0 mb-4 shadow-sm">
      <span class="fs-4 me-3">🚨</span>
      <div>
        <h5 class="alert-heading fw-bold small mb-1">Facture bloquée en écart de rapprochement automatique</h5>
        <p class="mb-0 small text-secondary"><strong>Motifs :</strong> {{ store.factureCourante.motif_blocage }}</p>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-md-7">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-header bg-dark text-white fw-bold small">📋 En-tête et Liaisons</div>
          <div class="card-body">
            <table class="table table-sm table-borderless mb-0 small">
              <tbody>
                <tr><td class="text-muted" style="width: 180px;">N° Enregistrement :</td><td class="fw-bold">#{{ store.factureCourante.id_facture }}</td></tr>
                <tr><td class="text-muted">Fournisseur :</td><td class="fw-bold">{{ store.factureCourante.fournisseur_nom }}</td></tr>
                <tr><td class="text-muted">Référence Papier :</td><td><code>{{ store.factureCourante.reference_fournisseur }}</code></td></tr>
                <tr><td class="text-muted">Bon de Commande lié :</td><td><code>{{ store.factureCourante.bc_reference }}</code></td></tr>
                <tr><td class="text-muted">Date Facture :</td><td>{{ store.factureCourante.date_facture }}</td></tr>
                <tr><td class="text-muted">Date Échéance :</td><td class="text-primary fw-bold">{{ store.factureCourante.date_echeance }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-md-5">
        <div class="card shadow-sm border-primary h-100">
          <div class="card-header bg-primary text-white fw-bold small">Situation du Solde Financier</div>
          <div class="card-body d-flex flex-column justify-content-between">
            <div class="small">

              <div class="d-flex justify-content-between mb-2">
                <span>Montant Net Facturé :</span>
                <!--<MontantAr :valeur="store.factureCourante.montant_total" class="fw-bold text-dark" />-->
                <span class="fw-bold text-dark">{{ (parseFloat(store.factureCourante.montant_total) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar</span>
              </div>
              <div class="d-flex justify-content-between text-success mb-2">
                <span>Total Encaissé/Payé :</span>
                <!--<span>+ <MontantAr :valeur="store.factureCourante.montant_paye" /></span>-->
                <span>+ {{ (parseFloat(store.factureCourante.montant_paye) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar</span>
              </div>
              
            </div>
            <div class="border-top pt-3 text-end">
              <span class="text-muted small d-block">Reste à payer :</span>
              <!--<MontantAr :valeur="store.factureCourante.reste_a_payer" class="fs-4 fw-bold text-danger" />-->
              <span class="fs-4 fw-bold text-danger">{{ (parseFloat(store.factureCourante.reste_a_payer) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm border-0 mt-4">
      <div class="card-header bg-light fw-bold small">Lignes de facture et rapprochement</div>
      <div v-if="store.factureCourante.lignes?.length" class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>Produit</th>
              <th>Réception</th>
              <th class="text-end">Quantité</th>
              <th class="text-end">Prix unitaire</th>
              <th class="text-end">Total</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="ligne in store.factureCourante.lignes" :key="ligne.id_facture_ligne">
              <td>{{ ligne.produit_nom }}</td>
              <td>#{{ ligne.id_br_ligne }}</td>
              <td class="text-end">{{ ligne.quantite_facturee }}</td>
              <td class="text-end">{{ Number(ligne.prix_unitaire).toLocaleString('fr-FR') }} Ar</td>
              <td class="text-end">
                {{ (Number(ligne.quantite_facturee) * Number(ligne.prix_unitaire)).toLocaleString('fr-FR') }} Ar
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-else class="text-muted small p-3 mb-0">Aucune ligne détaillée disponible pour cette facture.</p>
    </div>
  </template>
    <div v-else-if="!store.chargement" class="alert alert-danger" role="alert">
      Facture introuvable.
    </div>

    <div v-if="store.chargement" class="text-center py-5">
      Chargement…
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
