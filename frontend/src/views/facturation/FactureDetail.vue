<template>
  <div class="conteneur-erp">
    <div v-if="store.erreur" class="alerte-bancale" role="alert">
      ⚠️ {{ store.erreur }}
    </div>

    <template v-if="store.factureCourante">
      <!-- Barre d'actions -->
      <div class="entete-actions">
        <router-link :to="{ name: 'FacturesListe' }" class="retour-txt">← Retour au journal</router-link>
        <button 
          v-if="!['PAYEE', 'PARTIELLEMENT_PAYEE', 'ANNULEE'].includes(store.factureCourante.statut)"
          @click="demanderAnnulation" 
          class="bouton-annuler"
        >
          Annuler cette Facture
        </button>
      </div>

      <!-- Alerte de blocage -->
      <div v-if="store.factureCourante.statut === 'BLOQUEE'" class="panneau-erreur-litige">
        <span class="icone-alerte">🚨</span>
        <div class="corps-alerte">
          <h5 class="titre-alerte">Facture bloquée en écart de rapprochement automatique</h5>
          <p class="motif-erreur-zone font-mono">
            {{ store.factureCourante.motif_blocage }}
          </p>
        </div>
      </div>

      <!-- Grille d'affichage -->
      <div class="grille-detail">
        <!-- Carte gauche -->
        <div class="carte-gauche">
          <div class="titre-carte">📋 En-tête et Liaisons Dossier</div>
          <div class="corps-carte">
            <table class="table-fiche">
              <tbody>
                <tr class="ligne-fiche"><td class="cle-fiche">N° Enregistrement :</td><td class="valeur-fiche fw-bold">#{{ store.factureCourante.id_facture }}</td></tr>
                <tr class="ligne-fiche"><td class="cle-fiche">Fournisseur :</td><td class="valeur-fiche fw-bold text-dark">{{ store.factureCourante.fournisseur_nom }}</td></tr>
                <tr class="ligne-fiche"><td class="cle-fiche">Référence Papier :</td><td><code class="code-txt">{{ store.factureCourante.reference_fournisseur }}</code></td></tr>
                <tr class="ligne-fiche"><td class="cle-fiche">Bon de Commande lié :</td><td><span class="badge-reception font-mono">{{ store.factureCourante.bc_reference }}</span></td></tr>
                <tr class="ligne-fiche"><td class="cle-fiche">Date Facture :</td><td>{{ store.factureCourante.date_facture }}</td></tr>
                <tr><td class="cle-fiche">Date Échéance :</td><td class="text-primary font-mono fw-bold">{{ store.factureCourante.date_echeance }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Carte droite financière -->
        <div class="carte-droite">
          <div class="titre-carte-bleue">💰 Situation du Solde Financier</div>
          <div class="corps-carte-financier">
            <div class="ligne-comptable">
              <span class="cle-comptable">Montant Net Facturé :</span>
              <span class="valeur-comptable font-mono text-dark">
                {{ (parseFloat(store.factureCourante.montant_total) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
              </span>
            </div>
            <div class="ligne-comptable versement-positif">
              <span class="cle-comptable">Total Encaissé/Payé :</span>
              <span class="font-mono">
                + {{ (parseFloat(store.factureCourante.montant_paye) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
              </span>
            </div>
            <div class="zone-reste-a-payer">
              <span class="label-reste">Reste à décaisser :</span>
              <span class="montant-reste font-mono">
                {{ (parseFloat(store.factureCourante.reste_a_payer) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Tableau des lignes -->
      <div class="panneau-carte-lignes">
        <div class="titre-carte-gris">🔍 Lignes de facture de rapprochement d'usine</div>
        <div v-if="store.factureCourante.lignes?.length" class="table-responsive">
          <table class="table-lignes-detail">
            <thead>
              <tr class="entete-lignes-gris">
                <th>Produit</th>
                <th class="align-centre">Réception (BR)</th>
                <th class="align-droite">Quantité</th>
                <th class="align-droite">Prix unitaire</th>
                <th class="align-droite">Total Ligne</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="ligne in store.factureCourante.lignes" :key="ligne.id_facture_ligne">
                <td class="fw-semibold text-dark">{{ ligne.produit_nom }}</td>
                <td class="align-centre"><span class="badge-br font-mono">#{{ ligne.id_br_ligne }}</span></td>
                <td class="align-droite font-mono text-secondary">{{ ligne.quantite_facturee }}</td>
                <td class="align-droite font-mono text-muted">{{ Number(ligne.prix_unitaire).toLocaleString('fr-FR') }} Ar</td>
                <td class="align-droite fw-bold font-mono text-dark">
                  {{ (Number(ligne.quantite_facturee) * Number(ligne.prix_unitaire)).toLocaleString('fr-FR') }} Ar
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="vide-txt">Aucune ligne de rapprochement d'achat rattachée.</p>
      </div>
    </template>

    <div v-else-if="!store.chargement" class="alerte-fatale">
      ❌ Facture introuvable.
    </div>

    <div v-if="store.chargement" class="chargement-bloc">
      Récupération des lignes détaillées en cours…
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

<style scoped>
.conteneur-erp { font-family: Arial, sans-serif; padding: 20px; background: #f4f6f9; min-height: 100vh; }
.retour-txt { color: #0d6efd; text-decoration: none; font-weight: bold; font-size: 14px; }
.entete-actions { display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 15px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; }
.bouton-annuler { background: #dc3545; color: #fff; border: none; padding: 6px 16px; border-radius: 20px; font-weight: bold; cursor: pointer; font-size: 12px; }
.panneau-erreur-litige { display: flex; align-items: flex-start; background: #fff; padding: 15px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); border-left: 5px solid #dc3545; margin-bottom: 20px; }
.icone-alerte { font-size: 22px; margin-right: 15px; }
.titre-alerte { margin: 0; font-size: 13px; font-weight: bold; color: #dc3545; text-transform: uppercase; }
.motif-erreur-zone { background: #f8d7da; color: #842029; padding: 8px; border-radius: 4px; border: 1px solid #f5c2c7; margin: 8px 0 0 0; font-size: 13px; font-weight: 500; }
.grille-detail { display: flex; gap: 20px; margin-bottom: 20px; }
.carte-gauche { flex: 7; background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); overflow: hidden; }
.carte-droite { flex: 5; background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); overflow: hidden; border-left: 4px solid #0d6efd; }
.titre-carte { background: #212529; color: #fff; padding: 12px 15px; font-weight: bold; font-size: 12px; }
.titre-carte-bleue { background: #0d6efd; color: #fff; padding: 12px 15px; font-weight: bold; font-size: 12px; }
.corps-carte { padding: 15px; }
.table-fiche { width: 100%; border-collapse: collapse; font-size: 13px; }
.ligne-fiche { border-bottom: 1px solid #f1f1f1; }
.cle-fiche { color: #666; py-2: 8px; padding: 8px 0; }
.valeur-fiche { color: #111; font-weight: bold; }
.code-txt { font-family: monospace; font-size: 14px; background: #f8f9fa; padding: 2px 6px; border-radius: 3px; }
.badge-reception { background: #f8f9fa; border: 1px solid #ddd; padding: 2px 6px; border-radius: 4px; }
.corps-carte-financier { padding: 20px; display: flex; flex-column: column; justify-content: space-between; height: calc(100% - 41px); box-sizing: border-box; }
.ligne-comptable { display: flex; justify-content: space-between; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 10px; font-size: 14px; }
.versement-positif { color: #198754; font-weight: bold; }
.valeur-comptable { font-size: 16px; }
.zone-reste-a-payer { background: #f8f9fa; border: 1px solid #eee; padding: 12px; border-radius: 6px; text-align: right; margin-top: 15px; }
.label-reste { display: block; font-size: 11px; font-weight: bold; color: #666; text-transform: uppercase; margin-bottom: 3px; }
.montant-reste { font-size: 20px; color: #dc3545; font-weight: bold; }
.panneau-carte-lignes { background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); overflow: hidden; }
.titre-carte-gris { background: #6c757d; color: #fff; padding: 12px 15px; font-weight: bold; font-size: 12px; }
.table-lignes-detail { width: 100%; border-collapse: collapse; font-size: 13px; }
.entete-lignes-gris th { background: #f8f9fa; color: #555; border-bottom: 1px solid #ddd; padding: 10px 15px; text-transform: uppercase; font-size: 11px; }
.table-lignes-detail td { padding: 12px 15px; border-bottom: 1px solid #eee; }
.badge-br { background: #e9ecef; color: #495057; padding: 2px 6px; border-radius: 4px; }
.align-centre { text-align: center; }
.align-droite { text-align: right; }
.font-mono { font-family: monospace; }
