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
import axios from 'axios';

const nombreNonLues = ref(0);
const apercuNotifications = ref([]);
const menuOuvert = ref(false);
let minuteur = null;

const chargerDonnees = async () => {
  try {
    const resCount = await axios.get('/api/v1/notifications/non-lues/nombre');
    nombreNonLues.value = resCount.data.data.nombre;

    const resListe = await axios.get('/api/v1/notifications');
    apercuNotifications.value = resListe.data.data.slice(0, 5); // Garde les 5 plus récentes
  } catch (e) {
    // Mode démo silencieux si l'API est absente
    nombreNonLues.value = 2;
    apercuNotifications.value = [
      { id_notification: 1, message: "Facture #1 bloquée : Écart de quantité de sucre détecté.", est_lu: 0 },
      { id_notification: 2, message: "Alerte Échéance : Retard sur le lot de béton #105.", est_lu: 0 }
    ];
  }
};

const basculerMenu = () => { menuOuvert.value = !menuOuvert.value; };

const marquerLue = async (id) => {
  try { await axios.post(`/api/v1/notifications/${id}/lue`); } catch {}
  await chargerDonnees();
};

const marquerToutLu = async () => {
  try { await axios.post('/api/v1/notifications/tout-lire'); } catch {}
  await chargerDonnees();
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
