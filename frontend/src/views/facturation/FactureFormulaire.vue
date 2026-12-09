<template>
  <div class="container py-4">
    <div class="mb-4">
      <router-link :to="{ name: 'FacturesListe' }" class="text-decoration-none">← Retour au journal</router-link>
    </div>

    <div v-if="erreurChargement" class="alert alert-warning" role="alert">
      ⚠️ {{ erreurChargement }}
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-header bg-dark text-white py-3">
        <h3 class="card-title h6 mb-0">Enregistrement d'une Facture Fournisseur</h3>
      </div>
      <div class="card-body p-4">
        <form @submit.prevent="soumettreFormulaire">
          <div class="row g-3 mb-4">
            <div class="col-md-4">
              <label class="form-label fw-bold small">Bon de Commande lié (BC)</label>
              <select v-model="form.id_bc" @change="chargerReceptions" class="form-select" required>
                <option value="">-- Choisir un BC --</option>
                <option v-for="bc in bcsOuverts" :key="bc.id_bc" :value="bc.id_bc">
                  BC #{{ bc.id_bc }} - {{ bc.reference }} ({{ bc.fournisseur_nom }})
                </option>
              </select>
            </div>

            <div class="col-md-4">
              <label class="form-label fw-bold small">N° Référence Facture Fournisseur</label>
              <input type="text" v-model="form.reference_fournisseur" class="form-control" placeholder="Ex: FAC-2026-0092" required />
            </div>

            <div class="col-md-4">
              <label class="form-label fw-bold small">Date d'émission de la facture</label>
              <input type="date" v-model="form.date_facture" class="form-control" required />
            </div>
          </div>

          <div class="table-responsive mb-4" v-if="form.id_bc">
            <h5 class="h6 mb-3 text-secondary border-bottom pb-2">📦 Rapprochement aux lignes de Bons de Réception</h5>
            <table class="table table-bordered align-middle">
              <thead class="table-light">
                <tr>
                  <th>Ligne de Réception (BR) & Produit</th>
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
                  :receptions-disponibles="receptionsDisponiblesPourLigne(index)"
                  @supprimer="supprimerLigne(index)"
                />
              </tbody>
              <tfoot>
                <tr class="table-light fw-bold fs-6">
                  <td colspan="3" class="text-end">Montant Global Calculé :</td>
                  <td class="text-end text-primary">
                    <!--<MontantAr :valeur="totalFacture" />-->
                    <span>{{ (parseFloat(totalFacture) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar</span>

                  </td>
                  <td></td>
                </tr>
              </tfoot>
            </table>

            <button type="button" class="btn btn-sm btn-outline-primary" @click="ajouterLigne">
              Ajouter une ligne
            </button>
          </div>

          <div class="d-flex justify-content-end gap-2 border-top pt-3">
            <button type="button" @click="annulerSaisie" class="btn btn-light btn-sm">Abandonner</button>
            <button type="submit" class="btn btn-success btn-sm" :disabled="form.lignes.length === 0 || enCours">
              Enregistrer & Lancer le Rapprochement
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
import { factureApi } from '@/api/facturation';
import { useFacturationStore } from '@/stores/facturation';
import LigneRapprochement from '@/components/facturation/LigneRapprochement.vue';
import donneesDemo from '@/mocks/facturation.json';
//import MontantAr from '@/components/common/MontantAr.vue';

const store = useFacturationStore();
const router = useRouter();
const enCours = ref(false);

const bcsOuverts = ref([]);
const receptionsFacturables = ref([]);
const erreurChargement = ref('');

const form = ref({
  id_bc: '',
  reference_fournisseur: '',
  date_facture: new Date().toISOString().substring(0, 10),
  lignes: []
});

const totalFacture = computed(() => {
  const total = form.value.lignes.reduce((sum, item) => sum + ((parseFloat(item.quantite_facturee) || 0) * (parseFloat(item.prix_unitaire) || 0)), 0);
  return total.toString();
});

onMounted(async () => {
  try {
    const response = await factureApi.bonsCommande();
    bcsOuverts.value = Array.isArray(response.data.data) ? response.data.data : [];
    if (bcsOuverts.value.length === 0) {
      bcsOuverts.value = donneesDemo.bons_commande;
      erreurChargement.value = 'Aucun bon de commande ouvert renvoyé par l’API. Données de démonstration affichées.';
    }
  } catch {
    bcsOuverts.value = donneesDemo.bons_commande;
    erreurChargement.value = 'API indisponible. Bons de commande de démonstration affichés.';
  }
});

const chargerReceptions = async () => {
  form.value.lignes = [];
  if (!form.value.id_bc) return;

  try {
    const response = await factureApi.receptions(form.value.id_bc);
    receptionsFacturables.value = Array.isArray(response.data.data) ? response.data.data : [];
    if (receptionsFacturables.value.length === 0) {
      receptionsFacturables.value = donneesDemo.receptions;
      erreurChargement.value = 'Aucune réception facturable renvoyée par l’API. Données de démonstration affichées.';
    }
  } catch {
    receptionsFacturables.value = donneesDemo.receptions;
    erreurChargement.value = 'API indisponible. Lignes de réception de démonstration affichées.';
  }
  ajouterLigne();
};

const ajouterLigne = () => {
  form.value.lignes.push({ id_br_ligne: '', prix_unitaire: '0', quantite_facturee: '0' });
};

const supprimerLigne = (index) => {
  form.value.lignes.splice(index, 1);
};

const receptionsDisponiblesPourLigne = (index) => {
  const utiliseesAilleurs = new Set(
    form.value.lignes
      .filter((_, ligneIndex) => ligneIndex !== index)
      .map((ligne) => Number(ligne.id_br_ligne))
      .filter((id) => id > 0)
  );

  return receptionsFacturables.value.filter(
    (reception) => !utiliseesAilleurs.has(Number(reception.id_br_ligne))
  );
};

const soumettreFormulaire = async () => {
  enCours.value = true;
  try {
    await store.creerFacture(form.value);
    alert("Facture traitée. Le rapprochement a été exécuté sur le serveur.");
    router.push({ name: 'FacturesListe' });
  } catch (err) {
    alert(err.message);
  } finally {
    enCours.value = false;
  }
};

const annulerSaisie = () => {
  if (confirm("Annuler la saisie en cours ?")) router.push({ name: 'FacturesListe' });
};
</script>
