<template>
  <div class="conteneur-cloche">
    <div class="cloche-declencheur" @click="basculerMenu">
      <span class="icone-cloche">🔔</span>
      <span v-if="nombreNonLues > 0" class="pastille-nombre">{{ nombreNonLues }}</span>
    </div>

    <!-- Mini menu déroulant sous la cloche -->
    <div v-if="menuOuvert" class="menu-notifications-deroulant">
      <div class="entete-deroulant">
        <span>Notifications récentes</span>
        <button v-if="nombreNonLues > 0" @click="marquerToutLu" class="btn-tout-lire">Tout lire</button>
      </div>
      <div v-if="erreur" class="erreur-notifications" role="alert">{{ erreur }}</div>
      <div class="liste-alertes-mini">
        <div v-for="notif in apercuNotifications" :key="notif.id_notification" :class="['item-notif-mini', { 'non-lue': !notif.est_lu }]">
          <p class="txt-notif-mini">{{ notif.message }}</p>
          <button v-if="!notif.est_lu" @click="marquerLue(notif.id_notification)" class="btn-check-lu">✓</button>
        </div>
        <div v-if="apercuNotifications.length === 0" class="txt-vide-mini">Aucune notification</div>
      </div>
      <router-link :to="{ name: 'NotificationsListe' }" class="voir-tout-lien" @click="menuOuvert = false">Voir toutes les alertes</router-link>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { factureApi } from '@/api/facturation';

const nombreNonLues = ref(0);
const apercuNotifications = ref([]);
const menuOuvert = ref(false);
const erreur = ref('');
let minuteur = null;

const chargerDonnees = async () => {
  erreur.value = '';
  try {
    const [compteur, notifications] = await Promise.all([
      factureApi.getNombreNonLues(),
      factureApi.listerNotifications()
    ]);

    if (!Array.isArray(notifications) || !Number.isFinite(Number(compteur?.nombre))) {
      throw new Error('Format inattendu lors du chargement des notifications.');
    }

    nombreNonLues.value = Number(compteur.nombre);
    apercuNotifications.value = notifications.slice(0, 5);
  } catch (e) {
    nombreNonLues.value = 0;
    apercuNotifications.value = [];
    erreur.value = e?.message || 'Impossible de charger les notifications.';
  }
};

const basculerMenu = () => { menuOuvert.value = !menuOuvert.value; };

const marquerLue = async (id) => {
  try {
    await factureApi.marquerNotificationLue(id);
    await chargerDonnees();
  } catch (e) {
    erreur.value = e?.message || 'Impossible de marquer la notification comme lue.';
  }
};

const marquerToutLu = async () => {
  try {
    await factureApi.marquerToutLu();
    await chargerDonnees();
  } catch (e) {
    erreur.value = e?.message || 'Impossible de tout marquer comme lu.';
  }
};

onMounted(() => {
  chargerDonnees();
  // Règle d'architecture : rafraîchissement réseau automatique toutes les minutes
  minuteur = setInterval(chargerDonnees, 60000);
});

onUnmounted(() => { clearInterval(minuteur); });
</script>

<style scoped>
.conteneur-cloche { position: relative; display: inline-block; cursor: pointer; }
.cloche-declencheur { position: relative; padding: 8px; font-size: 20px; }
.pastille-nombre { position: absolute; top: 0; right: 0; background: #dc3545; color: white; font-size: 10px; font-weight: bold; border-radius: 10px; padding: 2px 6px; font-family: monospace; }
.menu-notifications-deroulant { position: absolute; top: 40px; right: 0; width: 300px; background: white; border: 1px solid #ccc; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); z-index: 1000; font-family: Arial, sans-serif; cursor: default; }
.erreur-notifications { padding: 10px; color: #842029; background: #f8d7da; border-bottom: 1px solid #f5c2c7; font-size: 12px; }
.entete-deroulant { display: flex; justify-content: space-between; align-items: center; padding: 10px; background: #f8f9fa; border-bottom: 1px solid #eee; font-size: 12px; font-weight: bold; }
.btn-tout-lire { background: transparent; border: none; color: #0d6efd; font-weight: bold; cursor: pointer; font-size: 11px; }
.liste-alertes-mini { max-height: 250px; overflow-y: auto; }
.item-notif-mini { display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid #f1f1f1; font-size: 12px; }
.item-notif-mini.non-lue { background: #f4f7fe; border-left: 3px solid #0d6efd; }
.txt-notif-mini { margin: 0; flex: 1; color: #333; line-height: 1.4; }
.btn-check-lu { background: #e2e3e5; border: none; border-radius: 50%; width: 20px; height: 20px; font-size: 10px; cursor: pointer; margin-left: 8px; }
.voir-tout-lien { display: block; text-align: center; padding: 10px; font-size: 12px; color: #0d6efd; font-weight: bold; border-top: 1px solid #eee; text-decoration: none; background: #fafafa; border-radius: 0 0 6px 6px; }
.txt-vide-mini { text-align: center; padding: 20px; color: #777; font-style: italic; }
</style>
