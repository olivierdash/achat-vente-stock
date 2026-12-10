<template>
  <div class="page-audit">
    <div class="cadre-entete-audit">
      <h2>🕵️ Registre d'Audit Réglementaire (Réservé Direction)</h2>
    </div>

    <div class="panneau-filtres">
      <div class="ligne-filtres">
        <input type="text" v-model="filtres.type_cible" @input="chargerLogs" class="input-brut" placeholder="Filtrer par type de pièce (ex: FACTURE)" />
        <input type="number" v-model.number="filtres.id_cible" @input="chargerLogs" class="input-brut" placeholder="ID de la pièce" />
      </div>
    </div>

    <div class="panneau-tableau">
      <table class="table-audit">
        <thead>
          <tr>
            <th>Date & Heure</th>
            <th>Utilisateur</th>
            <th>Action Émise</th>
            <th>Cible</th>
            <th>ID Pièce</th>
            <th>Métadonnées Détails</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="log in logs" :key="log.id_audit_log">
            <td class="font-mono text-muted">{{ log.date_action }}</td>
            <td class="fw-bold">{{ log.utilisateur_nom }}</td>
            <td><span class="badge-action">{{ log.action }}</span></td>
            <td><code>{{ log.type_cible }}</code></td>
            <td class="font-mono fw-bold">#{{ log.id_cible }}</td>
            <td><code class="json-box">{{ log.details }}</code></td>
          </tr>
          <tr v-if="logs.length === 0">
            <td colspan="6" class="txt-vide">Aucun enregistrement d'audit ne correspond à vos filtres.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';

const logs = ref([]);
const filtres = ref({ type_cible: '', id_cible: '' });

const chargerLogs = async () => {
  try {
    const res = await axios.get('/api/v1/audit', { params: filtres.value });
    logs.value = res.data.data;
  } catch {
    // Jeu de démo si non connecté en DG ou API éteinte
    logs.value = [
      { id_audit_log: 1, date_action: "2026-12-09 20:44:55", utilisateur_nom: "Toky Achat", action: "SAISIE", type_cible: "FACTURE", id_cible: 1, details: '{"reference_fournisseur":"FAC-A-ANNULER"}' },
      { id_audit_log: 2, date_action: "2026-12-09 21:10:12", utilisateur_nom: "Mino Stock", action: "PAIEMENT", type_cible: "FACTURE", id_cible: 1, details: '{"montant":"6000000.00"}' }
    ];
  }
};

onMounted(chargerLogs);
</script>

<style scoped>
.page-audit { font-family: Arial, sans-serif; padding: 20px; background: #f4f6f9; min-height: 100vh; }
.cadre-entete-audit { background: #212529; color: white; padding: 15px; border-radius: 6px; margin-bottom: 25px; }
.cadre-entete-audit h2 { margin: 0; font-size: 16px; font-weight: bold; }
.panneau-filtres { background: white; padding: 15px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; }
.ligne-filtres { display: flex; gap: 15px; }
.input-brut { flex: 1; padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
.panneau-tableau { background: white; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); overflow: hidden; }
.table-audit { width: 100%; border-collapse: collapse; font-size: 13px; text-align: left; }
.table-audit th { background: #6c757d; color: white; padding: 10px 15px; font-size: 11px; text-transform: uppercase; }
.table-audit td { padding: 12px 15px; border-bottom: 1px solid #eee; }
.font-mono { font-family: monospace; }
.fw-bold { font-weight: bold; }
.text-muted { color: #666; }
.badge-action { background: #e2e3e5; color: #41464b; padding: 2px 8px; border-radius: 4px; font-weight: bold; font-size: 11px; }
.json-box { background: #fafafa; padding: 2px 6px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px; color: #d63384; display: block; max-width: 400px; overflow-x: auto; white-space: nowrap; }
.txt-vide { text-align: center; padding: 30px; font-weight: bold; color: #777; }
</style>
