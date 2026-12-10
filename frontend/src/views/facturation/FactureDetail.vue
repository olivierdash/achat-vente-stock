<template>
  <div class="page-detail-conteneur">
    <!-- Erreur globale du store -->
    <div v-if="store.erreur" class="panneau-alerte-erreur" role="alert">
      ⚠️ {{ store.erreur }}
    </div>

    <template v-if="store.factureCourante">
      <!-- Barre d'actions supérieure -->
      <div class="barre-actions-top">
        <router-link :to="{ name: 'FacturesListe' }" class="lien-retour-journal">
          ← Retour au journal
        </router-link>
        <button 
          v-if="!['PAYEE', 'PARTIELLEMENT_PAYEE', 'ANNULEE'].includes(store.factureCourante.statut)"
          @click="demanderAnnulation" 
          class="bouton-rouge-annulation"
        >
          🗑️ Annuler cette Facture
        </button>
      </div>

      <!-- Alerte de blocage Écart Rapprochement (Section 10.2) -->
      <div v-if="store.factureCourante.statut === 'BLOQUEE'" class="panneau-blocage-litige shadow-bloc">
        <span class="icone-alerte-rouge">🚨</span>
        <div class="contenu-alerte-bloc">
          <h5 class="titre-alerte-rouge">Facture bloquée en écart de rapprochement automatique</h5>
          <p class="zone-texte-motif font-monospaced">
            {{ store.factureCourante.motif_blocage }}
          </p>
        </div>
      </div>

      <!-- Grille d'affichage principale -->
      <div class="grille-informations-solde">
        <!-- Fiche d'identité (Gauche) -->
        <div class="carte-erp-box shadow-bloc">
          <div class="entete-carte-sombre">
            📋 En-tête et Liaisons Dossier
          </div>
          <div class="corps-carte-interne">
            <table class="table-fiche-technique">
              <tbody>
                <tr class="ligne-separateur"><td class="intitule-cle">N° Enregistrement :</td><td class="valeur-txt text-secondaire">#{{ store.factureCourante.id_facture }}</td></tr>
                <tr class="ligne-separateur"><td class="intitule-cle">Fournisseur :</td><td class="valeur-txt text-sombre text-important">{{ store.factureCourante.fournisseur_nom }}</td></tr>
                <tr class="ligne-separateur"><td class="intitule-cle">Référence Papier :</td><td><code class="code-papier-box font-monospaced">{{ store.factureCourante.reference_fournisseur }}</code></td></tr>
                <tr class="ligne-separateur"><td class="intitule-cle">Bon de Commande lié :</td><td><span class="badge-bc-liaison font-monospaced">{{ store.factureCourante.bc_reference }}</span></td></tr>
                <tr class="ligne-separateur"><td class="intitule-cle">Date Facture :</td><td class="text-secondaire">{{ store.factureCourante.date_facture }}</td></tr>
                <tr><td class="intitule-cle">Date Échéance :</td><td class="text-bleu font-monospaced text-important">{{ store.factureCourante.date_echeance }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Situation du Solde Financier (Droite) -->
        <div class="carte-erp-box border-gauche-bleu shadow-bloc">
          <div class="entete-carte-bleue">
            💰 Situation du Solde Financier
          </div>
          <div class="corps-carte-financier">
            <div class="bloc-comptable-donnees">
              <div class="ligne-comptable-row sous-ligne">
                <span class="cle-intitule">Montant Net Facturé :</span>
                <span class="valeur-montant font-monospaced text-sombre text-grand">
                  {{ (parseFloat(store.factureCourante.montant_total) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
                </span>
              </div>
              <div class="ligne-comptable-row text-vert sous-ligne">
                <span class="cle-intitule text-secondaire">Total Encaissé/Payé :</span>
                <span class="font-monospaced text-important">
                  + {{ (parseFloat(store.factureCourante.montant_paye) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
                </span>
              </div>
            </div>
            <div class="zone-encadre-reste">
              <span class="intitule-reste-label">Reste à décaisser :</span>
              <span class="montant-reste-valeur font-monospaced">
                {{ (parseFloat(store.factureCourante.reste_a_payer) || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) }} Ar
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Liste des lignes détaillées de rapprochement -->
      <div class="carte-erp-box shadow-bloc mt-large">
        <div class="entete-carte-grise">
          🔍 Lignes de facture de rapprochement d'usine
        </div>
        <div v-if="store.factureCourante.lignes?.length" class="defilement-horizontal">
          <table class="table-lignes-comptables">
            <thead>
              <tr class="entete-table-grise">
                <th class="p-colonne">Produit</th>
                <th class="p-colonne alignement-centre">Réception (BR)</th>
                <th class="p-colonne alignement-droite">Quantité</th>
                <th class="p-colonne alignement-droite">Prix unitaire</th>
                <th class="p-colonne alignement-droite">Total Ligne</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="ligne in store.factureCourante.lignes" :key="ligne.id_facture_ligne" class="ligne-survol">
                <td class="p-colonne text-important text-sombre">{{ ligne.produit_nom }}</td>
                <td class="p-colonne alignement-centre">
                  <span class="badge-br-tag font-monospaced">#{{ ligne.id_br_ligne }}</span>
                </td>
                <td class="p-colonne alignement-droite font-monospaced text-secondaire">{{ ligne.quantite_facturee }}</td>
                <td class="p-colonne alignement-droite text-secondaire font-monospaced">{{ Number(ligne.prix_unitaire).toLocaleString('fr-FR') }} Ar</td>
                <td class="p-colonne alignement-droite font-monospaced text-sombre text-important text-moyen">
                  {{ (Number(ligne.quantite_facturee) * Number(ligne.prix_unitaire)).toLocaleString('fr-FR') }} Ar
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="texte-liste-vide">
          Aucune ligne de rapprochement d'achat rattachée.
        </p>
      </div>
    </template>

    <div v-else-if="!store.chargement" class="panneau-erreur-fatale" role="alert">
      ❌ Facture introuvable.
    </div>

    <!-- Loader de chargement -->
    <div v-if="store.chargement" class="bloc-attente-chargement shadow-bloc">
      <div class="cercle-animation-spinner"></div>
      <p class="texte-attente-chargement">Récupération des lignes détaillées en cours…</p>
    </div>
  </div>
</template>

<script setup lang="ts">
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
    } catch (err: any) {
      alert(err.message);
    }
  }
};

watch(() => props.id, (id) => store.chargerFactureUnique(Number(id)), { immediate: true });
</script>

<style scoped>
/* 🎨 Feuille de style CSS pure et en dur pour l'interface de facturation */
.page-detail-conteneur {
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
  padding: 24px;
  background-color: #f4f6f9;
  min-height: 100vh;
  box-sizing: border-box;
}

.panneau-alerte-erreur {
  margin-bottom: 16px;
  padding: 12px;
  background-color: #fff3cd;
  color: #664d03;
  border-left: 4px solid #ffc107;
  border-radius: 4px;
  font-size: 14px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.barre-actions-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  padding: 16px;
  background-color: #ffffff;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.lien-retour-journal {
  color: #0d6efd;
  text-decoration: none;
  font-weight: 600;
  font-size: 14px;
  transition: color 0.15s ease-in-out;
}

.lien-retour-journal:hover {
  color: #0a58ca;
  text-decoration: underline;
}

.bouton-rouge-annulation {
  background-color: #dc3545;
  color: #ffffff;
  padding: 8px 18px;
  border: none;
  border-radius: 50px;
  font-weight: 700;
  font-size: 12px;
  cursor: pointer;
  box-shadow: 0 2px 4px rgba(220, 53, 69, 0.2);
  transition: background-color 0.15s ease-in-out;
}

.bouton-rouge-annulation:hover {
  background-color: #bb2d3b;
}

.panneau-blocage-litige {
  display: flex;
  align-items: flex-start;
  background-color: #ffffff;
  padding: 16px;
  border: 1px solid #f5c2c7;
  border-left: 5px solid #dc3545;
  border-radius: 8px;
  margin-bottom: 24px;
}

.icone-alerte-rouge {
  font-size: 24px;
  margin-right: 16px;
}

.contenu-alerte-bloc {
  flex: 1;
}

.titre-alerte-rouge {
  margin: 0;
  font-size: 14px;
  font-weight: 700;
  color: #dc3545;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.zone-texte-motif {
  margin-top: 8px;
  padding: 10px;
  background-color: #f8d7da;
  color: #842029;
  font-size: 13px;
  border-radius: 4px;
  border: 1px solid #f5c2c7;
  font-weight: 500;
}

.grille-informations-solde {
  display: flex;
  flex-direction: row;
  gap: 24px;
}

@media (max-width: 768px) {
  .grille-informations-solde {
    flex-direction: column;
  }
}

.carte-erp-box {
  flex: 1;
  background-color: #ffffff;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid #dee2e6;
  box-sizing: border-box;
}

.border-gauche-bleu {
  border-left: 4px solid #0d6efd !important;
}

.shadow-bloc {
  box-shadow: 0 4px 12px rgba(0,0,0,0.04);
}

.entete-carte-sombre {
background-color: #212529;
color: #ffffff;
font-weight: 700;
font-size: 12px;
text-transform: uppercase;
tracking-wider: 0.5px;
padding: 12px 16px;
}
.entete-carte-bleue {
background-color: #0d6efd;
color: #ffffff;
font-weight: 700;
font-size: 12px;
text-transform: uppercase;
padding: 12px 16px;
}
.entete-carte-grise {
background-color: #6c757d;
color: #ffffff;
font-weight: 700;
font-size: 12px;
text-transform: uppercase;
padding: 12px 16px;
}
.corps-carte-interne {
padding: 16px;
}
.table-fiche-technique {
width: 100%;
border-collapse: collapse;
font-size: 14px;
}
.table-fiche-technique td {
padding: 10px 0;
}
.ligne-separateur {
border-bottom: 1px solid #f1f1f1;
}
.intitule-cle {
color: #6c757d;
width: 200px;
}
.valeur-txt {
font-weight: 700;
}
.text-secondaire {
color: #495057;
}
.text-sombre {
color: #212529;
}
.text-important {
font-weight: 700;
}
.text-moyen {
font-size: 15px;
}
.text-grand {
font-size: 18px;
}
.text-bleu {
color: #0d6efd;
}
.code-papier-box {
background-color: #f8f9fa;
padding: 4px 8px;
border-radius: 4px;
color: #212529;
font-size: 13px;
border: 1px solid #dee2e6;
}
.badge-bc-liaison {
background-color: #f8f9fa;
border: 1px solid #dee2e6;
padding: 4px 8px;
border-radius: 4px;
color: #495057;
font-size: 12px;
}
.corps-carte-financier {
padding: 24px;
display: flex;
flex-direction: column;
justify-content: space-between;
height: calc(100% - 41px);
box-sizing: border-box;
}
.ligne-comptable-row {
display: flex;
justify-content: space-between;
align-items: center;
margin-bottom: 16px;
font-size: 14px;
}
.sous-ligne {
border-bottom: 1px solid #f1f1f1;
padding-bottom: 12px;
}
.cle-intitule {
color: #6c757d;
font-weight: 600;
}
.text-vert {
color: #198754;
}
.zone-encadre-reste {
background-color: #f8f9fa;
padding: 16px;
border-radius: 8px;
border: 1px solid #dee2e6;
text-align: right;
margin-top: 12px;
}
.intitule-reste-label {
color: #6c757d;
document-type: uppercase;
font-size: 12px;
font-weight: 700;
letter-spacing: 0.5px;
display: block;
margin-bottom: 4px;
}
.montant-reste-valeur {
font-size: 24px;
font-weight: 700;
color: #dc3545;
}
.mt-large {
margin-top: 24px;
}
.defilement-horizontal {
overflow-x: auto;
}
.table-lignes-comptables {
width: 100%;
border-collapse: collapse;
font-size: 14px;
}
.entete-table-grise th {
background-color: #f8f9fa;
color: #6c757d;
border-bottom: 2px solid #dee2e6;
padding: 12px 16px;
font-size: 11px;
text-transform: uppercase;
letter-spacing: 0.5px;
}
.table-lignes-comptables td {
padding: 12px 16px;
border-bottom: 1px solid #dee2e6;
}
.ligne-survol:hover {
background-color: #f8f9fa;
}
.badge-br-tag {
background-color: #f8f9fa;
color: #6c757d;
padding: 4px 8px;
border-radius: 4px;
font-size: 12px;
border: 1px solid #dee2e6;
}
.alignement-centre {
text-align: center;
}
.alignement-droite {
text-align: right;
}
.font-monospaced {
font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
}
.texte-liste-vide {
text-align: center;
padding: 24px;
color: #6c757d;
font-weight: 600;
margin: 0;
background-color: #ffffff;
font-size: 14px;
}
.panneau-erreur-fatale {
background-color: #f8d7da;
color: #842029;
text-align: center;
font-weight: 700;
padding: 24px;
border-radius: 8px;
border: 1px solid #f5c2c7;
box-shadow: 0 4px 12px rgba(0,0,0,0.04);
}
.bloc-attente-chargement {
text-align: center;
padding: 32px;
background-color: #ffffff;
border-radius: 8px;
border: 1px solid #dee2e6;
}
.cercle-animation-spinner {
display: inline-block;
width: 32px;
height: 32px;
border: 4px solid #dee2e6;
border-top-color: #0d6efd;
border-radius: 50%;
animation: rotation-infinite 1s linear infinite;
}
@keyframes rotation-infinite {
to { transform: rotate(360deg); }
}
.texte-attente-chargement {
margin-top: 8px;
color: #6c757d;
font-size: 14px;
font-weight: 600;
}

</style>