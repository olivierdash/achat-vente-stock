<template>
  <div class="container py-4 app-bg-container">
    <div class="mb-3">
      <router-link :to="{ name: 'FacturesListe' }" class="text-decoration-none fw-semibold">🔙 Retour au journal</router-link>
    </div>

    <div v-if="erreurChargement" class="alert alert-warning-custom shadow-card mb-4" role="alert">
      ⚠️ {{ erreurChargement }}
    </div>

    <div class="card shadow-card border-0 rounded-3 overflow-hidden">
      <div class="card-header bg-dark text-white py-3">
        <h3 class="card-title h6 mb-0 fw-bold">
          ✍️ Enregistrement d'une Facture Fournisseur
        </h3>
      </div>
      <div class="card-body p-4 bg-white">
        <form @submit.prevent="soumettreFormulaire">
          <!-- Entête de formulaire -->
          <div class="row g-3 mb-4 p-3 bg-light rounded-3 border">
            <div class="col-md-4">
              <label class="form-label fw-bold small text-secondary">Bon de Commande lié (BC)</label>
              <select v-model="form.id_bc" @change="chargerReceptions" class="form-select border-subtle" required>
                <option value="">-- Choisir un BC --</option>
                <option v-for="bc in bcsOuverts" :key="bc.id_bc" :value="bc.id_bc">
                  BC #{{ bc.id_bc }} - {{ bc.reference }} ({{ bc.fournisseur_nom }})
                </option>
              </select>
            </div>

            <div class="col-md-4">
              <label class="form-label fw-bold small text-secondary">N° Référence Facture Fournisseur</label>
              <input type="text" v-model="form.reference_fournisseur" class="form-control border-subtle" placeholder="Ex: FAC-2026-0092" required />
            </div>

            <div class="col-md-4">
              <label class="form-label fw-bold small text-secondary">Date d'émission de la facture</label>
              <input type="date" v-model="form.date_facture" class="form-control border-subtle" required />
            </div>
          </div>

          <!-- Partie lignes de rapprochement -->
          <div class="mb-4" v-if="form.id_bc">
            <h5 class="h6 mb-3 text-dark fw-bold border-bottom pb-2">
              📦 Rapprochement aux lignes de Bons de Réception
            </h5>
            <div class="table-responsive rounded-3 mb-3">
              <table class="table table-borderless align-middle mb-0">
                <thead class="table-light border-bottom">
                  <tr class="small text-uppercase text-secondary fw-bold">
                    <th class="p-2">Ligne de Réception (BR) & Produit</th>
                    <th class="p-2" style="width: 240px;">P.U Facturé (Ar)</th>
                    <th class="p-2" style="width: 180px;">Quantité Facturée</th>
                    <th class="p-2 text-end" style="width: 220px;">Sous-total</th>
                    <th class="p-2" style="width: 50px;"></th>
                  </tr>
                </thead>
                <tbody class="bg-table-body">
                  <LigneRapprochement 
                    v-for="(ligne, index) in form.lignes" 
                    :key="index"
                    v-model="form.lignes[index]"
                    :receptions-disponibles="receptionsDisponiblesPourLigne(index)"
                    @supprimer="supprimerLigne(index)"
                  />
                </tbody>
                <tfoot>
                  <tr class="table-light border-top fw-bold align-middle">
                    <td colspan="3" class="text-end p-3 text-secondary text-uppercase small">Montant Global Calculé :</td>
                    <td class="text-end p-3 text-primary font-mono fs-5 fw-bold">
                      {{ (parseFloat(totalFacture) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
                    </td>
                    <td></td>
                  </tr>
                </tfoot>
              </table>
            </div>

            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold px-3 rounded-pill shadow-sm" @click="ajouterLigne">
              ➕ Ajouter une ligne de facture
            </button>
          </div>

          <!-- Pied de formulaire -->
          <div class="d-flex justify-content-end gap-2 border-top pt-3 mt-4">
            <button type="button" @click="annulerSaisie" class="btn btn-light btn-sm px-4 fw-semibold border">Abandonner</button>
            <button type="submit" class="btn btn-success btn-sm px-4 fw-bold shadow" :disabled="form.lignes.length === 0 || enCours">
              🚀 Enregistrer & Rapprocher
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

<style scoped>
@import url('https://jsdelivr.net');

.app-bg-container {
  background-color: #f4f6f9;
  min-height: 100vh;
}
.shadow-card {
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
.border-subtle {
  border: 1px solid #dee2e6;
}
.bg-table-body {
  background-color: #fafafa;
}
.font-mono {
  font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}
.alert-warning-custom {
  background-color: #fff3cd;
  color: #664d03;
  padding: 1rem;
  border-radius: 8px;
  border-left: 4px solid #ffc107;
}
</style>
