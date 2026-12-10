<template>
  <div class="conteneur-erp">
    <!-- Barre supérieure avec Titre, Cloche et Actions -->
    <div class="entete-page">
      <h2 class="titre-page">📂 Journal des Factures Fournisseurs</h2>
      <div class="actions-entete">
        <!-- Insertion de la cloche de notification de votre module -->
        <div class="zone-cloche">
          <ListeNotifications />
        </div>
        
        <label class="interrupteur-demo">
          <input v-model="store.modeDemo" type="checkbox" @change="appliquerFiltres" />
          Mode démo
        </label>
        <router-link :to="{ name: 'FactureFormulaire' }" class="bouton-principal">
          Saisir une Facture
        </router-link>
      </div>
    </div>

    <!-- Filtres -->
    <div class="bloc-filtre">
      <div class="grille-filtres">
        <div class="colonne-filtre">
          <label class="label-filtre">Filtrer par Statut</label>
          <select v-model="filtres.statut" @change="appliquerFiltres" class="select-erp">
            <option value="">Tous les statuts</option>
            <option value="SAISIE">SAISIE</option>
            <option value="BLOQUEE">BLOQUEE</option>
            <option value="VALIDEE">VALIDEE</option>
            <option value="PARTIELLEMENT_PAYEE">PARTIELLEMENT PAYEE</option>
            <option value="PAYEE">PAYEE</option>
            <option value="ANNULEE">ANNULEE</option>
          </select>
        </div>
        <div class="colonne-filtre">
          <label class="label-filtre">ID Bon de Commande (BC)</label>
          <input type="number" v-model.number="filtres.id_bc" @input="appliquerFiltres" class="input-erp" placeholder="Ex: 100" />
        </div>
        <div class="colonne-action">
          <button @click="reinitialiserFiltres" class="bouton-secondaire">Réinitialiser</button>
        </div>
      </div>
    </div>

    <!-- Alertes et chargement -->
    <div v-if="store.chargement" class="bloc-statut">Chargement des données en cours…</div>
    <div v-if="store.erreur" class="alerte-blocage">⚠️ {{ store.erreur }}</div>

    <!-- Tableau de données -->
    <div v-if="!store.chargement" class="panneau-carte">
      <table class="table-erp">
        <thead>
          <tr>
            <th>ID</th>
            <th>Fournisseur</th>
            <th>Référence Papier</th>
            <th>Date Facture</th>
            <th>Échéance</th>
            <th class="align-droite">Montant Total</th>
            <th class="align-centre">Statut</th>
            <th class="align-centre">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="facture in store.factures" :key="facture.id_facture">
            <td class="fw-bold text-muted">#{{ facture.id_facture }}</td>
            <td class="fw-semibold">{{ facture.fournisseur_nom }}</td>
            <td><code>{{ facture.reference_fournisseur }}</code></td>
            <td>{{ facture.date_facture }}</td>
            <td>{{ facture.date_echeance }}</td>
            <td class="align-droite font-mono">
              {{ (parseFloat(facture.montant_total) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
            </td>
            <td class="align-centre">
              <span :class="['statut-badge', 'badge-' + facture.statut.toLowerCase()]">
                {{ facture.statut }}
              </span>
            </td>
            <td class="align-centre">
              <router-link :to="{ name: 'FactureDetail', params: { id: facture.id_facture } }" class="lien-gestion">
                Voir / gérer
              </router-link>
            </td>
          </tr>
          <tr v-if="store.factures.length === 0">
            <td colspan="8" class="text-centre-vide">Aucune facture enregistrée dans ce journal.</td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div class="barre-pagination">
        <span class="pagination-info">
          Factures {{ premiereFacture }}–{{ derniereFacture }} sur <strong>{{ store.totalFactures }}</strong>
        </span>
        <div class="pagination-boutons">
          <button class="bouton-pagination" :disabled="page === 1 || store.chargement" @click="changerPage(page - 1)">Précédent</button>
          <span class="pagination-courante">Page {{ page }} / {{ nombrePages }}</span>
          <button class="bouton-pagination" :disabled="page >= nombrePages || store.chargement" @click="changerPage(page + 1)">Suivant</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useFacturationStore } from '@/stores/facturation';
// Importation de votre composant de la cloche
import ListeNotifications from '@/components/facturation/ListeNotifications.vue';

const store = useFacturationStore();
const filtres = ref({ statut: '', id_bc: '' });
const taillePage = 20;
const page = ref(1);
const nombrePages = computed(() => Math.max(1, Math.ceil(store.totalFactures / taillePage)));
const premiereFacture = computed(() => store.totalFactures === 0 ? 0 : (page.value - 1) * taillePage + 1);
const derniereFacture = computed(() => Math.min(page.value * taillePage, store.totalFactures));

const appliquerFiltres = () => {
  page.value = 1;
  chargerPage();
};

const chargerPage = () => {
  store.chargerFactures({
    ...filtres.value,
    limite: taillePage,
    decalage: (page.value - 1) * taillePage
  });
};

const changerPage = (nouvellePage) => {
  page.value = nouvellePage;
  chargerPage();
};

const reinitialiserFiltres = () => {
  filtres.value = { statut: '', id_bc: '' };
  appliquerFiltres();
};

onMounted(() => {
  chargerPage();
});
</script>

<style scoped>
.conteneur-erp { font-family: Arial, sans-serif; padding: 20px; background: #f4f6f9; min-height: 100vh; }
.entete-page { display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 15px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; }
.titre-page { margin: 0; font-size: 20px; color: #333; }
.actions-entete { display: flex; align-items: center; gap: 15px; }
.zone-cloche { display: flex; align-items: center; padding-right: 5px; }
.interrupteur-demo { background: #e9ecef; padding: 6px 12px; border-radius: 20px; border: 1px solid #ccc; font-size: 13px; font-weight: bold; cursor: pointer; }
.bouton-principal { background: #0d6efd; color: #fff; border: none; padding: 8px 16px; border-radius: 4px; font-weight: bold; text-decoration: none; font-size: 13px; }
.bloc-filtre { background: #fff; padding: 15px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; border-left: 4px solid #0d6efd; }
.grille-filtres { display: flex; gap: 15px; align-items: flex-end; }
.colonne-filtre { flex: 1; }
.label-filtre { display: block; font-weight: bold; font-size: 12px; color: #666; margin-bottom: 5px; }
.select-erp, .input-erp { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
.bouton-secondaire { background: transparent; border: 1px solid #6c757d; color: #6c757d; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold; }
.panneau-carte { background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); overflow: hidden; }
.table-erp { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
.table-erp th { background: #212529; color: #fff; padding: 12px; text-transform: uppercase; font-size: 11px; letter-spacing: 0.5px; }
.table-erp td { padding: 12px; border-bottom: 1px solid #eee; }
.align-droite { text-align: right; }
.align-centre { text-align: center; }
.font-mono { font-family: monospace; font-weight: bold; }
.statut-badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; font-family: monospace; display: inline-block; }
.badge-bloquee { background: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }
.badge-validee { background: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
.badge-payee { background: #cff4fc; color: #055160; border: 1px solid #b6effb; }
.badge-partiellement_payee { background: #fff3cd; color: #664d03; border: 1px solid #ffecb5; }
.lien-gestion { color: #0d6efd; text-decoration: none; border: 1px solid #0d6efd; padding: 4px 12px; border-radius: 20px; font-weight: bold; font-size: 12px; transition: all 0.2s; }
.lien-gestion:hover { background: #0d6efd; color: #fff; }
.barre-pagination { display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #fafafa; border-top: 1px solid #eee; font-size: 13px; }
.pagination-boutons { display: flex; align-items: center; gap: 10px; }
.bouton-pagination { background: #fff; border: 1px solid #ccc; padding: 4px 12px; border-radius: 4px; cursor: pointer; font-weight: bold; }
.bouton-pagination:disabled { opacity: 0.5; cursor: not-allowed; }
.pagination-courante { font-family: monospace; font-weight: bold; background: #fff; padding: 4px 10px; border: 1px solid #ccc; border-radius: 4px; }
.alerte-blocage { background: #fff3cd; color: #664d03; padding: 12px; border-radius: 6px; border-left: 4px solid #ffc107; margin-bottom: 15px; font-size: 14px; }
.text-centre-vide { text-align: center; padding: 30px; color: #777; font-weight: bold; }
.bloc-statut { text-align: center; padding: 20px; font-weight: bold; color: #555; }
</style>
