const BASE_URL = '/api/v1';

async function traiterReponse(response) {
  if (!response.ok) {
    const errorData = await response.json().catch(() => ({}));
    const message = errorData.messages?.error || `Erreur HTTP: ${response.status}`;
    throw new Error(message);
  }
  return response.json();
}

export const factureApi = {
  // POST /api/v1/factures
  async saisir(donneesFacture) {
    const response = await fetch(`${BASE_URL}/factures`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(donneesFacture)
    });
    return traiterReponse(response);
  },
  
  // GET /api/v1/factures
  async liste(filtres = {}) {
    const params = new URLSearchParams(filtres).toString();
    const query = params ? `?${params}` : '';
    const response = await fetch(`${BASE_URL}/factures${query}`);
    return traiterReponse(response);
  },
  
  // GET /api/v1/factures/{id}
  async getById(id) {
    const response = await fetch(`${BASE_URL}/factures/${id}`);
    return traiterReponse(response);
  },
  
  // POST /api/v1/factures/{id}/annuler
  async annuler(id) {
    const response = await fetch(`${BASE_URL}/factures/${id}/annuler`, {
      method: 'POST'
    });
    return traiterReponse(response);
  }
};
