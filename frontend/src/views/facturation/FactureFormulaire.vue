<template>
  <div class="conteneur-erp">
    <div class="lien-retour">
      <router-link :to="{ name: 'FacturesListe' }" class="retour-txt">← Retour au journal</router-link>
    </div>

    <div v-if="erreurChargement" class="alerte-bancale">
      ⚠️ {{ erreurChargement }}
    </div>

    <div class="panneau-formulaire">
      <div class="entete-formulaire">
        <h3 class="titre-formulaire">Enregistrement d'une Facture Fournisseur</h3>
      </div>
      <div class="corps-formulaire">
        <form @submit.prevent="soumettreFormulaire">
          <div class="grille-formulaire">
            <div class="champ-formulaire">
              <label class="label-formulaire">Bon de Commande lié (BC)</label>
              <select v-model="form.id_bc" @change="chargerReceptions" class="select-erp" required>
                <option value="">-- Choisir un BC --</option>
                <option v-for="bc in bcsOuverts" :key="bc.id_bc" :value="bc.id_bc">
                  BC #{{ bc.id_bc }} - {{ bc.reference }} ({{ bc.fournisseur_nom }})
                </option>
              </select>
            </div>

            <div class="champ-formulaire">
              <label class="label-formulaire">N° Référence Facture Fournisseur</label>
              <input type="text" v-model="form.reference_fournisseur" class="input-erp" placeholder="Ex: FAC-2026-0092" required />
            </div>

            <div class="champ-formulaire">
              <label class="label-formulaire">Date d'émission de la facture</label>
              <input type="date" v-model="form.date_facture" class="input-erp" required />
            </div>
          </div>

          <div class="section-lignes" v-if="form.id_bc">
            <h5 class="titre-section-lignes">📦 Lignes de rapprochement liées aux réceptions</h5>
            <div class="conteneur-tableau">
              <table class="table-saisie-lignes">
                <thead>
                  <tr class="table-light-header">
                    <th>Ligne de Réception (BR) & Produit</th>
                    <th style="width: 240px;">P.U Facturé (Ar)</th>
                    <th style="width: 180px;">Quantité Facturée</th>
                    <th style="width: 200px;" class="align-droite">Sous-total</th>
                    <th style="width: 50px;"></th>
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
                  <tr class="ligne-total-calcul">
                    <td colspan="3" class="align-droite-label">Montant Global Calculé :</td>
                    <td class="align-droite text-primary font-mono total-valeur">
                      {{ (parseFloat(totalFacture) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
                    </td>
                    <td></td>
                  </tr>
                </tfoot>
              </table>
            </div>

            <button type="button" class="bouton-ajouter-ligne" @click="ajouterLigne">
              Ajouter une ligne de facture
            </button>
          </div>

          <div class="pied-formulaire-actions">
            <button type="button" @click="annulerSaisie" class="bouton-abandonner">Abandonner</button>
            <button type="submit" class="bouton-soumettre" :disabled="form.lignes.length === 0 || enCours">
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
.conteneur-erp { font-family: Arial, sans-serif; padding: 20px; background: #f4f6f9; min-height: 100vh; }
.retour-txt { color: #0d6efd; text-decoration: none; font-weight: bold; font-size: 14px; }
.panneau-formulaire { background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); overflow: hidden; margin-top: 15px; }
.entete-formulaire { background: #212529; padding: 15px 20px; color: #fff; }
.titre-formulaire { margin: 0; font-size: 16px; font-weight: bold; }
.corps-formulaire { padding: 20px; }
.grille-formulaire { display: flex; gap: 20px; background: #f8f9fa; padding: 15px; border-radius: 6px; border: 1px solid #e0e0e0; margin-bottom: 25px; }
.champ-formulaire { flex: 1; }
.label-formulaire { display: block; font-weight: bold; font-size: 12px; color: #555; margin-bottom: 6px; }
.select-erp, .input-erp { width: 100%; padding: 8px; border: 1px solid #cccccc; border-radius: 4px; box-sizing: border-box; }
.section-lignes { margin-top: 20px; }
.titre-section-lignes { font-size: 14px; color: #444; font-weight: bold; border-bottom: 2px solid #eee; padding-bottom: 8px; margin-bottom: 15px; }
.conteneur-tableau { border: 1px solid #eee; border-radius: 6px; overflow: hidden; }
.table-saisie-lignes { width: 100%; border-collapse: collapse; }
.table-light-header th { background: #f8f9fa; padding: 10px; text-align: left; font-size: 11px; text-transform: uppercase; color: #666; border-bottom: 1px solid #ddd; }
.ligne-total-calcul { background: #f8f9fa; font-weight: bold; }
.align-droite-label { text-align: right; padding: 15px; font-size: 12px; color: #555; }
.align-droite { text-align: right; padding: 15px; }
.font-mono { font-family: monospace; }
.total-valeur { font-size: 16px; color: #0d6efd; }
.bouton-ajouter-ligne { background: transparent; border: 1px solid #0d6efd; color: #0d6efd; padding: 6px 16px; border-radius: 20px; font-weight: bold; cursor: pointer; font-size: 12px; margin-top: 10px; }
.pied-formulaire-actions { display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #eee; pt-3: 15px; margin-top: 25px; padding-top: 15px; }
.bouton-abandonner { background: #fff; border: 1px solid #ccc; padding: 8px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; }
.bouton-soumettre { background: #198754; color: #fff; border: none; padding: 8px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; box-shadow: 0 2px 4px rgba(25,135,84,0.3); }
.bouton-soumettre:disabled { opacity: 0.6; cursor: not-allowed; }
.alerte-bancale { background: #fff3cd; color: #664d03; padding: 12px; border-radius: 6px; border-left: 4px solid #ffc107; margin-bottom: 15px; font-size: 14px; }
</style>
