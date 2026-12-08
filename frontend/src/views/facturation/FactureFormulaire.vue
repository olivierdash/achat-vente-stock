<template>
  <div class="container py-4">
    <div class="mb-4">
      <router-link :to="{ name: 'FacturesListe' }" class="text-decoration-none">← Retour à la liste</router-link>
    </div>

    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white py-3">
        <h3 class="card-title h5 mb-0">✍️ Saisie et Rapprochement Automatique de Facture</h3>
      </div>
      <div class="card-body p-4">
        <form @submit.prevent="soumettreFormulaire">
          <div class="row g-3 mb-4">
            <!-- Bon de commande initial -->
            <div class="col-md-4">
              <label class="form-label fw-bold">Bon de Commande d'origine (BC)</label>
              <select v-model="form.id_bc" @change="chargerDonneesBc" class="form-select" required>
                <option value="">-- Choisir un BC --</option>
                <option v-for="bc in bcsDisponibles" :key="bc.id_bc" :value="bc.id_bc">
                  BC #{{ bc.id_bc }} - {{ bc.reference }} ({{ bc.fournisseur_nom }})
                </option>
              </select>
            </div>

            <!-- Réf Facture du fournisseur -->
            <div class="col-md-4">
              <label class="form-label fw-bold">N° Facture Fournisseur</label>
              <input type="text" v-model="form.reference_fournisseur" class="form-control" placeholder="Ex: FAC-99482" required />
            </div>

            <!-- Date d'édition -->
            <div class="col-md-4">
              <label class="form-label fw-bold">Date de la Facture</label>
              <input type="date" v-model="form.date_facture" class="form-control" required />
            </div>
          </div>

          <!-- Grille des lignes à insérer -->
          <div class="table-responsive mb-4" v-if="form.id_bc">
            <h5 class="mb-3 text-secondary">📦 Lignes rattachées aux Bons de Réception</h5>
            <table class="table table-bordered align-middle">
              <thead class="table-light">
                <tr>
                  <th>Réception d'origine (BR) & Produit</th>
                  <th style="width: 220px;">P.U Facturé (Ar)</th>
                  <th style="width: 160px;">Quantité Facturée</th>
                  <th style="width: 200px;" class="text-end">Sous-total</th>
                  <th style="width: 50px;" class="text-center"></th>
                </tr>
              </thead>
              <tbody>
                <LigneRapprochement 
                  v-for="(ligne, index) in form.lignes" 
                  :key="index"
                  v-model="form.lignes[index]"
                  :receptions-disponibles="receptionsDisponibles"
                  @supprimer="supprimerLigne(index)"
                />
              </tbody>
              <tfoot>
                <tr class="table-active fw-bold fs-5">
                  <td colspan="3" class="text-end">Montant Total Facturé :</td>
                  <td class="text-end text-primary">{{ totalFacture.toLocaleString() }} Ar</td>
                  <td></td>
                </tr>
              </tfoot>
            </table>

            <button type="button" class="btn btn-sm btn-outline-primary" @click="ajouterLigne">
              ➕ Ajouter une ligne
            </button>
          </div>

          <!-- Actions -->
          <div class="d-flex justify-content-end gap-2 border-top pt-3">
            <button type="button" @click="annulerSaisie" class="btn btn-light">Annuler</button>
            <button type="submit" class="btn btn-success" :disabled="form.lignes.length === 0 || declenche">
              💾 Enregistrer & Lancer le Rapprochement
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useFacturationStore } from '@/stores/facturation';
import LigneRapprochement from '@/components/facturation/LigneRapprochement.vue';

const store = useFacturationStore();
const router = useRouter();
const declenche = ref(false);

const bcsDisponibles = ref([]);
const receptionsDisponibles = ref([]);

const form = ref({
  id_bc: '',
  reference_fournisseur: '',
  date_facture: new Date().toISOString().substring(0, 10),
  lignes: []
});

const totalFacture = computed(() => {
  return form.value.lignes.reduce((sum, item) => sum + ((item.quantite_facturee || 0) * (item.prix_unitaire || 0)), 0);
});

onMounted(async () => {
  // Remplacer par vos appels API réels pour alimenter les listes déroulantes
  const resBc = await fetch('/api/v1/commandes/bons-achats').then(r => r.json());
  bcsDisponibles.value = resBc;
});

const chargerDonneesBc = async () => {
  form.value.lignes = [];
  if (!form.value.id_bc) return;

  const resBr = await fetch(`/api/v1/receptions/facturables?id_bc=${form.value.id_bc}`).then(r => r.json());
  receptionsDisponibles.value = resBr;
  ajouterLigne();
};

const ajouterLigne = () => {
  form.value.lignes.push({ id_br_ligne: '', prix_unitaire: 0, quantite_facturee: 0 });
};

const supprimerLigne = (index) => {
  form.value.lignes.splice(index, 1);
};

const soumettreFormulaire = async () => {
  declenche.value = true;
  try {
    const res = await store.creerFacture(form.value);
    alert(`Facture créée avec succès (ID: ${res.id_facture}). Le rapprochement automatique a été exécuté.`);
    router.push({ name: 'FacturesListe' });
  } catch (err) {
    alert(`Erreur de validation : ${err.message}`);
  } finally {
    declenche.value = false;
  }
};

const annulerSaisie = () => {
  if (confirm("Abandonner la saisie en cours ?")) router.push({ name: 'FacturesListe' });
};
</script>
