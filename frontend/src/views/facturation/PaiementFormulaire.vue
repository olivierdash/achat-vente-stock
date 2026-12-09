<template>
  <div class="container py-4">
    <div class="mb-3">
      <router-link :to="{ name: 'FacturesListe' }" class="text-decoration-none">← Retour au journal</router-link>
    </div>

    <div class="card shadow-sm border-0 max-w-2xl mx-auto">
      <div class="card-header bg-primary text-white py-3">
        <h3 class="card-title h6 mb-0">💰 Enregistrer un Règlement (Rôle FINANCE)</h3>
      </div>
      
      <div class="card-body p-4">
        <!-- Message d'erreur global du store -->
        <div v-if="store.erreur" class="alert alert-warning small mb-3 border-0 shadow-sm" role="alert">
          ⚠️ {{ store.erreur }}
        </div>

        <!-- Bloc récapitulatif de la facture chargée -->
        <div v-if="store.factureCourante" class="bg-light p-3 rounded mb-4 small">
          <div class="row g-2">
            <div class="col-6"><strong>N° Facture :</strong> #{{ store.factureCourante.id_facture }}</div>
            <div class="col-6"><strong>Fournisseur :</strong> {{ store.factureCourante.fournisseur_nom }}</div>
            <div class="col-6"><strong>Référence Papier :</strong> <code>{{ store.factureCourante.reference_fournisseur }}</code></div>
            <div class="col-6"><strong>Statut Actuel :</strong> <span class="badge bg-secondary">{{ store.factureCourante.statut }}</span></div>
            <div class="col-10 border-top pt-2 mt-2 text-danger fw-bold fs-6">
              Reste à décaisser : {{ (parseFloat(store.factureCourante.reste_a_payer) || 0).toLocaleString('fr-FR') }} Ar
            </div>
          </div>
        </div>

        <!-- Formulaire de saisie financière -->
        <form @submit.prevent="soumettrePaiement">
          <div class="mb-3">
            <label class="form-label fw-bold small text-secondary">Montant du versement (Ar)</label>
            <div class="input-group">
              <input 
                type="text" 
                v-model="form.montant" 
                class="form-control" 
                placeholder="Ex: 6000000.00" 
                required 
              />
              <span class="input-group-text bg-white fw-bold">Ar</span>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-bold small text-secondary">Mode de règlement</label>
            <select v-model="form.mode" class="form-select" required>
              <option value="" disabled>-- Choisir un mode --</option>
              <option value="VIREMENT">🏦 VIREMENT</option>
              <option value="CHEQUE">🪪 CHEQUE</option>
              <option value="ESPECES">💵 ESPECES</option>
              <option value="MOBILE_MONEY">📱 MOBILE MONEY</option>
            </select>
          </div>

          <div class="mb-4">
            <label class="form-label fw-bold small text-secondary">Référence de la transaction (Optionnel)</label>
            <input 
              type="text" 
              v-model="form.reference" 
              class="form-control" 
              placeholder="Ex: VIR-N°992842" 
              maxlength="50"
            />
            <div class="form-text xx-small">Numéro de chèque, bordereau de virement ou ID de transaction mobile.</div>
          </div>

          <div class="d-flex justify-content-end gap-2 border-top pt-3">
            <button type="button" @click="abandonner" class="btn btn-light btn-sm">Annuler</button>
            <button 
              type="submit" 
              class="btn btn-success btn-sm" 
              :disabled="enCours || !form.montant || !form.mode"
            >
              {{ enCours ? 'Enregistrement...' : '✅ Décaisser et Solder' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useFacturationStore } from '@/stores/facturation';

const store = useFacturationStore();
const route = useRoute();
const router = useRouter();

const enCours = ref(false);
const idFacture = Number(route.params.id);

const form = ref({
  montant: '',
  mode: '',
  reference: ''
});

onMounted(async () => {
  if (idFacture) {
    // Charge la facture ciblée pour afficher le reste à payer en temps réel
    await store.chargerFactureUnique(idFacture);
    if (store.factureCourante) {
      // Pré-remplissage automatique avec le reste à payer exact pour aider le comptable
      form.value.montant = store.factureCourante.reste_a_payer;
    }
  }
});

const soumettrePaiement = async () => {
  enCours.value = true;
  try {
    // Appel de l'action synchrone du store actualisé
    await store.enregistrerPaiement(idFacture, form.value);
    alert("Le paiement a été enregistré avec succès. Les statuts et les soldes ont été mis à jour.");
    router.push({ name: 'FacturesListe' });
  } catch (err) {
    alert(`Erreur de décaissement : ${err.message}`);
  } finally {
    enCours.value = false;
  }
};

const abandonner = () => {
  router.push({ name: 'FacturesListe' });
};
</script>
