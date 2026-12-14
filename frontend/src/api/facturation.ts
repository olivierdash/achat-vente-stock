import http from "./http";

// http (api/http.ts) :
//  - ajoute le jeton 'auth_token' tout seul
//  - renvoie directement response.data.data (donc PAS de .data ici)
//  - rejette { code, message } en cas d'erreur

export const factureApi = {
  bonsCommande(): Promise<any[]> {
    return http.get('/bons-commande') as unknown as Promise<any[]>
  },

  receptions(idBc: number): Promise<any[]> {
    return http.get('/bons-reception', { params: { id_bc: idBc } }) as unknown as Promise<any[]>
  },

  liste(filtres: Record<string, any> = {}): Promise<any[]> {
    return http.get('/factures', { params: filtres }) as unknown as Promise<any[]>
  },

  getById(id: number): Promise<any> {
    return http.get(`/factures/${id}`) as unknown as Promise<any>
  },

  saisir(donneesFacture: Record<string, any>): Promise<any> {
    return http.post('/factures', donneesFacture) as unknown as Promise<any>
  },

  annuler(id: number): Promise<any> {
    return http.post(`/factures/${id}/annuler`, {}) as unknown as Promise<any>
  },

  enregistrerPaiement(idFacture: number, donneesPaiement: Record<string, any>): Promise<any> {
    return http.post(`/factures/${idFacture}/paiements`, donneesPaiement) as unknown as Promise<any>
  },

  getHistoriquePaiements(idFacture: number): Promise<any[]> {
    return http.get(`/factures/${idFacture}/paiements`) as unknown as Promise<any[]>
  },

  listerNotifications(): Promise<any[]> {
    return http.get('/notifications') as unknown as Promise<any[]>
  },

  getNombreNonLues(): Promise<any> {
    return http.get('/notifications/non-lues/nombre') as unknown as Promise<any>
  },

  marquerNotificationLue(id: number): Promise<any> {
    return http.post(`/notifications/${id}/lue`, {}) as unknown as Promise<any>
  },

  marquerToutLu(): Promise<any> {
    return http.post('/notifications/tout-lire', {}) as unknown as Promise<any>
  },

  listerLogsAudit(params: Record<string, any> = {}): Promise<any[]> {
    return http.get('/audit', { params }) as unknown as Promise<any[]>
  }
};
