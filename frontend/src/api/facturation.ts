import axios from 'axios';
import type { AxiosResponse } from 'axios';

const BASE_URL = '/api/v1';

function obtenirConfiguration() {
  const token = localStorage.getItem('token_jwt'); // Jeton JWT d'Olivier
  return {
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      ...(token ? { 'Authorization': `Bearer ${token}` } : {})
    }
  };
}

export const factureApi = {
  bonsCommande(): Promise<AxiosResponse> {
    return axios.get('/api/v1/bons-commande', obtenirConfiguration());
  },

  receptions(idBc: number): Promise<AxiosResponse> {
    return axios.get('/api/v1/bons-reception', {
      ...obtenirConfiguration(),
      params: { id_bc: idBc }
    });
  },

  liste(filtres: Record<string, any> = {}): Promise<AxiosResponse> {
    return axios.get(`${BASE_URL}/factures`, {
      ...obtenirConfiguration(),
      params: filtres
    });
  },

  getById(id: number): Promise<AxiosResponse> {
    return axios.get(`${BASE_URL}/factures/${id}`, obtenirConfiguration());
  },

  saisir(donneesFacture: Record<string, any>): Promise<AxiosResponse> {
    return axios.post(`${BASE_URL}/factures`, donneesFacture, obtenirConfiguration());
  },

  annuler(id: number): Promise<AxiosResponse> {
    return axios.post(`${BASE_URL}/factures/${id}/annuler`, {}, obtenirConfiguration());
  },

  enregistrerPaiement(idFacture: number, donneesPaiement: Record<string, any>): Promise<AxiosResponse> {
    return axios.post(`${BASE_URL}/factures/${idFacture}/paiements`, donneesPaiement, obtenirConfiguration());
  },

  getHistoriquePaiements(idFacture: number): Promise<AxiosResponse> {
    return axios.get(`${BASE_URL}/factures/${idFacture}/paiements`, obtenirConfiguration());
  },

  listerNotifications(): Promise<AxiosResponse> {
    return axios.get(`${BASE_URL}/notifications`, obtenirConfiguration());
  },

  getNombreNonLues(): Promise<AxiosResponse> {
    return axios.get(`${BASE_URL}/notifications/non-lues/nombre`, obtenirConfiguration());
  },

  marquerNotificationLue(id: number): Promise<AxiosResponse> {
    return axios.post(`${BASE_URL}/notifications/${id}/lue`, {}, obtenirConfiguration());
  },

  marquerToutLu(): Promise<AxiosResponse> {
    return axios.post(`${BASE_URL}/notifications/tout-lire`, {}, obtenirConfiguration());
  },

  listerLogsAudit(params: Record<string, any> = {}): Promise<AxiosResponse> {
    return axios.get(`${BASE_URL}/audit`, {
      ...obtenirConfiguration(),
      params: params
    });
  }
};
