<template>
  <div class="page-notifs">
    <div class="cadre-entete">
      <div class="titre-bloc">
        <a href="/facturation" class="btn-retour-manuel">🔀 Retour au Journal</a>
        <h2>📯 Centre Général des Notifications</h2>
      </div>
      <button v-if="alertes.length > 0" @click="toutLire" class="btn-action-principal">Tout marquer comme lu</button>
    </div>

    <div class="liste-globale">
      <div v-for="notif in alertes" :key="notif.id_notification" :class="['carte-alerte', { 'alerte-fraiche': !notif.est_lu }]">
        <div class="corps-alerte">
          <span class="puce-statut">●</span>
          <p class="txt-message">{{ notif.message }}</p>
        </div>
        <div class="actions-alerte">
          <button v-if="!notif.est_lu" @click="marquerLue(notif.id_notification)" class="btn-lu-rond">Marquer lue</button>
        </div>
      </div>
      <div v-if="erreur" class="bloc-vide">⚠️ {{ erreur }}</div>
      <div v-else-if="alertes.length === 0" class="bloc-vide">Aucune notification archivée pour votre compte.</div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { factureApi } from '@/api/facturation';

const alertes = ref([]);
const erreur = ref('');

const charger = async () => {
  erreur.value = '';
  try {
    alertes.value = await factureApi.listerNotifications();
  } catch (err) {
    alertes.value = [];
    erreur.value = err?.message || 'Impossible de charger les notifications.';
  }
};

const marquerLue = async (id) => {
  try {
    await factureApi.marquerNotificationLue(id);
    await charger();
  } catch (err) {
    erreur.value = err?.message || 'Impossible de marquer la notification comme lue.';
  }
};

const toutLire = async () => {
  try {
    await factureApi.marquerToutLu();
    await charger();
  } catch (err) {
    erreur.value = err?.message || 'Impossible de tout marquer comme lu.';
  }
};

onMounted(charger);
</script>

<style scoped>
.page-notifs { font-family: Arial, sans-serif; padding: 20px; background: #f4f6f9; min-height: 100vh; }
.cadre-entete { display: flex; justify-content: space-between; align-items: center; background: white; padding: 15px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; }
.cadre-entete h2 { margin: 0; font-size: 18px; color: #333; }
.titre-bloc { display: flex; flex-direction: column; gap: 5px; }
.btn-retour-manuel { display: inline-block; color: #0d6efd; text-decoration: none; font-weight: bold; font-size: 12px; background: #e9ecef; padding: 4px 10px; border-radius: 4px; width: max-content; }
.btn-retour-manuel:hover { background: #0d6efd; color: white; }
.btn-action-principal { background: #198754; color: white; border: none; padding: 8px 16px; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 13px; }
.liste-globale { display: flex; flex-direction: column; gap: 12px; }
.carte-alerte { display: flex; justify-content: space-between; align-items: center; background: white; padding: 15px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); border-left: 4px solid #6c757d; }
.carte-alerte.alerte-fraiche { border-left-color: #0d6efd; background: #f4f7fe; }
.corps-alerte { display: flex; align-items: center; gap: 15px; flex: 1; }
.puce-statut { color: #6c757d; font-size: 12px; }
.alerte-fraiche .puce-statut { color: #0d6efd; }
.txt-message { margin: 0; font-size: 14px; color: #333; font-weight: 500; }
.btn-lu-rond { background: white; border: 1px solid #ccc; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; cursor: pointer; color: #555; }
.btn-lu-rond:hover { background: #0d6efd; color: white; border-color: #0d6efd; }
.bloc-vide { text-align: center; background: white; padding: 30px; border-radius: 6px; color: #777; font-weight: bold; }
</style>