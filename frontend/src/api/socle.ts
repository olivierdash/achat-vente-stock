import http from "./http";

export interface Utilisateur {
  id_utilisateur: number;
  nom: string;
  email: string;
  role: string;
  id_departement: number;
  actif?: boolean;
}

export interface AuthResponse {
  jeton: string;
  utilisateur: Utilisateur;
}

// --- AUTH ---
/*export const connecter = (
  email: string,
  mot_de_passe: string,
): Promise<AuthResponse> =>
  http.post("/auth/connexion", {
    email,
    mot_de_passe,
  }) as unknown as Promise<AuthResponse>;*/

export const connecter = async (
  email: string,
  mot_de_passe: string,
): Promise<any> => {
  // 1. On effectue l'appel réseau
  const reponse = await http.post("/auth/connexion", {
    email,
    mot_de_passe,
  });

  // 2. Si l'intercepteur a extrait l'objet et qu'on a le jeton en direct
  if (reponse && (reponse as any).jeton) {
    // On encapsule dans un faux objet 'data' pour nourrir le store d'Olivier
    return {
      data: {
        data: reponse
      }
    };
  }

  return reponse;
};

export const moi = (): Promise<Utilisateur> =>
  http.get("/auth/moi") as unknown as Promise<Utilisateur>; // --- DEPARTEMENTS ---
export const getDepartements = () => http.get("/departements");
export const creerDepartement = (data: any) => http.post("/departements", data);
export const modifierDepartement = (id: number, data: any) =>
  http.put(`/departements/${id}`, data);
export const definirManager = (id: number, id_manager: number | null) =>
  http.put(`/departements/${id}/manager`, { id_manager });

// --- UTILISATEURS ---
export const getUtilisateurs = () => http.get("/utilisateurs");
export const creerUtilisateur = (data: any) => http.post("/utilisateurs", data);
export const modifierUtilisateur = (id: number, data: any) =>
  http.put(`/utilisateurs/${id}`, data);
export const desactiverUtilisateur = (id: number) =>
  http.post(`/utilisateurs/${id}/desactiver`);

// --- PARAMETRES ---
export const getParametres = () => http.get("/parametres");
export const modifierParametre = (cle: string, valeur: string) =>
  http.put(`/parametres/${cle}`, { valeur });

// --- CATALOGUE : CATEGORIES ---
export const getCategories = () => http.get("/categories");
export const creerCategorie = (data: any) => http.post("/categories", data);
export const modifierCategorie = (id: number, data: any) =>
  http.put(`/categories/${id}`, data);
export const definirCategoriesDepartement = (
  id: number,
  departements: number[],
) => http.put(`/categories/${id}/departements`, { departements });

// --- CATALOGUE : PRODUITS ---
export const getProduits = () => http.get("/produits");
export const creerProduit = (data: any) => http.post("/produits", data);
export const modifierProduit = (id: number, data: any) =>
  http.put(`/produits/${id}`, data);
export const desactiverProduit = (id: number) =>
  http.post(`/produits/${id}/desactiver`);

// --- CATALOGUE : FOURNISSEURS ---
export const getFournisseurs = () => http.get("/fournisseurs");
export const creerFournisseur = (data: any) => http.post("/fournisseurs", data);
export const modifierFournisseur = (id: number, data: any) =>
  http.put(`/fournisseurs/${id}`, data);
export const desactiverFournisseur = (id: number) =>
  http.post(`/fournisseurs/${id}/desactiver`);
