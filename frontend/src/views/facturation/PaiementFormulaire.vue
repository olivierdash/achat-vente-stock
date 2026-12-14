<template>
  <div class="conteneur-erp">
    <div class="lien-retour">
      <router-link :to="{ name: 'FacturesListe' }" class="retour-txt">← Retour au journal</router-link>
    </div>

    <div class="panneau-formulaire-court">
      <div class="entete-formulaire-bleu">
        <h3 class="titre-formulaire">💰 Enregistrer un Règlement (Rôle FINANCE)</h3>
      </div>
      
      <div class="corps-formulaire">
        <div v-if="store.erreur" class="alerte-bancale" role="alert">
          ⚠️ {{ store.erreur }}
        </div>

        <!-- Récapitulatif -->
        <div v-if="store.factureCourante" class="recap-facture-zone">
          <div class="grille-recap-ligne"><strong>N° Facture :</strong> #{{ store.factureCourante.id_facture }}</div>
          <div class="grille-recap-ligne"><strong>Fournisseur :</strong> {{ store.factureCourante.fournisseur_nom }}</div>
          <div class="grille-recap-ligne"><strong>Référence Papier :</strong> <code>{{ store.factureCourante.reference_fournisseur }}</code></div>
          <div class="grille-recap-ligne"><strong>Statut Actuel :</strong> <span class="badge-statut-brute">{{ store.factureCourante.statut }}</span></div>
          <div class="reste-a-payer-brut font-mono">
            Reste à décaisser : {{ (parseFloat(store.factureCourante.reste_a_payer) || 0).toLocaleString('fr-FR') }} Ar
          </div>
        </div>

        <!-- Saisie -->
        <form @submit.prevent="soumettrePaiement">
          <div class="bloc-saisie-champ">
            <label class="label-formulaire">Montant du versement (Ar)</label>
            <div class="input-devise-groupe">
              <input type="text" v-model="form.montant" class="input-erp-champ align-droite font-mono" placeholder="Ex: 6000000.00" required />
              <span class="suffixe-devise-brut">Ar</span>
            </div>
          </div>

          <div class="bloc-saisie-champ">
            <label class="label-formulaire">Mode de règlement</label>
            <select v-model="form.mode" class="select-erp-champ" required>
              <option value="" disabled>-- Choisir un mode --</option>
              <option value="VIREMENT">🏦 VIREMENT</option>
              <option value="CHEQUE">🪪 CHEQUE</option>
              <option value="ESPECES">💵 ESPECES</option>
              <option value="MOBILE_MONEY">📱 MOBILE MONEY</option>
            </select>
          </div>

          <div class="bloc-saisie-champ">
            <label class="label-formulaire">Référence de la transaction (Optionnel)</label>
            <input type="text" v-model="form.reference" class="input-erp-champ" placeholder="Ex: VIR-N°992842" maxlength="50" />
            <div class="aide-saisie-txt">Numéro de chèque, bordereau de virement ou ID de transaction mobile.</div>
          </div>

          <div class="pied-actions-boutons">
            <button type="button" @click="abandonner" class="bouton-abandonner">Annuler</button>
            <button type="submit" class="bouton-payer-soumettre" :disabled="enCours || !form.montant || !form.mode">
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
    await store.chargerFactureUnique(idFacture);
    if (store.factureCourante) {
      form.value.montant = store.factureCourante.reste_a_payer;
    }
  }
});

const soumettrePaiement = async () => {
  enCours.value = true;
  try {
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

<style scoped>
.conteneur-erp { font-family: Arial, sans-serif; padding: 20px; background: #f4f6f9; min-height: 100vh; }
.retour-txt { color: #0d6efd; text-decoration: none; font-weight: bold; font-size: 14px; }
.panneau-formulaire-court { background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); max-width: 600px; margin: 15px auto 0 auto; overflow: hidden; }
.entete-formulaire-bleu { background: #0d6efd; padding: 15px 20px; color: #fff; }
.titre-formulaire { margin: 0; font-size: 15px; font-weight: bold; }
.corps-formulaire { padding: 20px; }
.recap-facture-zone { background: #f8f9fa; border: 1px solid #e0e0e0; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 13px; color: #444; }
.grille-recap-ligne { margin-bottom: 6px; }
.badge-statut-brute { background: #6c757d; color: #fff; padding: 2px 6px; border-radius: 4px; font-weight: bold; font-size: 11px; }
.reste_a_payer-brut { border-top: 1px solid #ddd; padding-top: 8px; margin-top: 8px; font-weight: bold; color: #dc3545; font-size: 15px; }
.bloc-saisie-champ { margin-bottom: 15px; }
.label-formulaire { display: block; font-weight: bold; font-size: 12px; color: #555; margin-bottom: 6px; }
.input-devise-groupe { display: flex; border: 1px solid #ccc; border-radius: 4px; overflow: hidden; }
.input-erp-champ { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
.input-devise-groupe .input-erp-champ { border: none; flex: 1; }
.suffixe-devise-brut { background: #f0f0f0; padding: 8px 15px; border-left: 1px solid #ccc; font-weight: bold; color: #555; }
.select-erp-champ { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
.aide-saisie-txt { font-size: 11px; color: #777; margin-top: 4px; }
.pied-actions-boutons { display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #eee; padding-top: 15px; margin-top: 20px; }
.bouton-abandonner { background: #fff; border: 1px solid #ccc; padding: 8px 16px; border-radius: 4px; font-weight: bold; cursor: pointer; }
.bouton-payer-soumettre { background: #198754; color: #fff; border: none; padding: 8px 20px; border-radius: 4px; font-weight: bold; cursor: pointer; }
.align-droite { text-align: right; }
.font-mono { font-family: monospace; }
.alerte-bancale { background: #fff3cd; color: #664d03; padding: 12px; border-radius: 6px; border-left: 4px solid #ffc107; margin-bottom: 15px; font-size: 13px; }
</style>