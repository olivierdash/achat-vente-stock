<template>
  <div class="conteneur-erp">
    <div class="lien-retour">
      <router-link :to="{ name: 'FacturesListe' }" class="retour-txt">← Retour au journal</router-link>
    </div>

    <div v-if="erreurChargement" class="alerte-bancale" role="alert">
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
            <p v-if="chargementReceptions">Chargement des lignes de réception...</p>
            <p v-else-if="receptionsChargees && receptionsFacturables.length === 0">
              Aucune ligne de réception facturable pour ce bon de commande.
            </p>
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

            <button type="button" class="bouton-ajouter-ligne" @click="ajouterLigne" :disabled="receptionsFacturables.length === 0">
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

const store = useFacturationStore();
const router = useRouter();
const enCours = ref(false);

const bcsOuverts = ref([]);
const receptionsFacturables = ref([]);
const receptionsChargees = ref(false);
const chargementReceptions = ref(false);
const erreurChargement = ref('');

const aujourdHui = new Date();
const dateLocale = new Date(aujourdHui.getTime() - aujourdHui.getTimezoneOffset() * 60000)
  .toISOString()
  .slice(0, 10);
let requeteReceptions = 0;

const form = ref({
  id_bc: '',
  reference_fournisseur: '',
  date_facture: dateLocale,
  lignes: []
});

const totalFacture = computed(() => {
  const total = form.value.lignes.reduce((sum, item) => sum + ((parseFloat(item.quantite_facturee) || 0) * (parseFloat(item.prix_unitaire) || 0)), 0);
  return total.toString();
});

onMounted(async () => {
  try {
    const response = await factureApi.bonsCommande();
    if (!Array.isArray(response.data?.data)) {
      throw new Error('Format inattendu lors du chargement des bons de commande.');
    }
    bcsOuverts.value = response.data.data;
  } catch (err) {
    bcsOuverts.value = [];
    erreurChargement.value = err?.response?.data?.erreur?.message || err?.message || "Impossible de récupérer les bons de commande ouverts depuis le serveur.";
  }
});

const chargerReceptions = async () => {
  const numeroRequete = ++requeteReceptions;
  form.value.lignes = [];
  receptionsFacturables.value = [];
  receptionsChargees.value = false;
  chargementReceptions.value = false;
  erreurChargement.value = '';
  if (!form.value.id_bc) return;

  chargementReceptions.value = true;
  try {
    const response = await factureApi.receptions(form.value.id_bc);
    if (!Array.isArray(response.data?.data)) {
      throw new Error('Format inattendu lors du chargement des lignes de réception.');
    }
    if (numeroRequete !== requeteReceptions) return;
    receptionsFacturables.value = response.data.data;
    receptionsChargees.value = true;
    if (receptionsFacturables.value.length > 0) ajouterLigne();
  } catch (err) {
    if (numeroRequete !== requeteReceptions) return;
    erreurChargement.value = err?.response?.data?.erreur?.message || err?.message || "Impossible de charger les lignes de réception liées depuis le serveur.";
  } finally {
    if (numeroRequete === requeteReceptions) chargementReceptions.value = false;
  }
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
  erreurChargement.value = '';
  enCours.value = true;
  try {
    await store.creerFacture(form.value);
    alert("Facture traitée. Le rapprochement a été exécuté sur le serveur.");
    router.push({ name: 'FacturesListe' });
  } catch (err) {
    alert(err?.message || "Impossible d'enregistrer la facture.");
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
.pied-formulaire-actions { display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #eee; margin-top: 25px; padding-top: 15px; }
.bouton-abandonner { background: #fff; border: 1px solid #ccc; padding: 8px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; }
.bouton-soumettre { background: #198754; color: #fff; border: none; padding: 8px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; box-shadow: 0 2px 4px rgba(25,135,84,0.3); }
.bouton-soumettre:disabled { opacity: 0.6; cursor: not-allowed; }
.alerte-bancale { background: #fff3cd; color: #664d03; padding: 12px; border-radius: 6px; border-left: 4px solid #ffc107; margin-bottom: 15px; font-size: 14px; }
</style>
