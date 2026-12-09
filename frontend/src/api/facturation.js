import axios from 'axios';

// Configuration de la base URL pointant vers le conteneur backend
const BASE_URL = '/api/v1';

function obtenirConfiguration() {
  return {
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json'
    }
  };
}

export const factureApi = {
  bonsCommande() {
    return axios.get('/api/v1/bons-commande', obtenirConfiguration());
  },

  receptions(idBc) {
    return axios.get('/api/v1/bons-reception', {
      ...obtenirConfiguration(),
      params: { id_bc: idBc }
    });
  },

  /**
   * GET /api/v1/factures
   */
  liste(filtres = {}) {
    return axios.get(`${BASE_URL}/factures`, {
      ...obtenirConfiguration(),
      params: filtres
    });
  },

  /**
   * GET /api/v1/factures/{id}
   */
  getById(id) {
    return axios.get(`${BASE_URL}/factures/${id}`, obtenirConfiguration());
  },

  /**
   * POST /api/v1/factures
   */
  saisir(donneesFacture) {
    return axios.post(`${BASE_URL}/factures`, donneesFacture, obtenirConfiguration());
  },

  /**
   * POST /api/v1/factures/{id}/annuler
   */
  annuler(id) {
    return axios.post(`${BASE_URL}/factures/${id}/annuler`, {}, obtenirConfiguration());
  },

   /**
   * POST /api/v1/factures/{id}/paiements
   */
  enregistrerPaiement(idFacture, donneesPaiement) {
    return axios.post(`${BASE_URL}/factures/${idFacture}/paiements`, donneesPaiement, obtenirConfiguration());
  },

  /**
   * GET /api/v1/factures/{id}/paiements
   */
  getHistoriquePaiements(idFacture) {
    return axios.get(`${BASE_URL}/factures/${idFacture}/paiements`, obtenirConfiguration());
  },


  /**
   * GET /api/v1/notifications
   */
  listerNotifications() {
    return axios.get(`${BASE_URL}/notifications`, obtenirConfiguration());
  },

  /**
   * GET /api/v1/notifications/non-lues/nombre
   */
  getNombreNonLues() {
    return axios.get(`${BASE_URL}/notifications/non-lues/nombre`, obtenirConfiguration());
  },

  /**
   * POST /api/v1/notifications/{id}/lue
   */
  marquerNotificationLue(id) {
    return axios.post(`${BASE_URL}/notifications/${id}/lue`, {}, obtenirConfiguration());
  },

  /**
   * POST /api/v1/notifications/tout-lire
   */
  marquerToutLu() {
    return axios.post(`${BASE_URL}/notifications/tout-lire`, {}, obtenirConfiguration());
  },

  /**
   * GET /api/v1/audit?type_cible=&id_cible= (Réservé au rôle DG)
   */
  listerLogsAudit(params = {}) {
    return axios.get(`${BASE_URL}/audit`, {
      ...obtenirConfiguration(),
      params: params
    });
  },

  
};
