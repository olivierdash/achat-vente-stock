export interface ItemMenu {
  libelle: string;
  to: string;
  roles: string[];
}

export interface GroupeMenu {
  titre: string;
  items: ItemMenu[];
}

export const menu: GroupeMenu[] = [
  {
    titre: "Demandes",
    items: [
      {
        libelle: "Demandes d'achat",
        to: "/demandes-achat",
        roles: ["EMPLOYE", "ACHAT", "DG", "FINANCE"],
      },
      {
        libelle: "Mes validations",
        to: "/validations/a-traiter",
        roles: ["EMPLOYE", "ACHAT", "DG", "FINANCE"],
      },
    ],
  },
  {
    titre: "Administration",
    items: [
      { libelle: "Départements", to: "/departements", roles: ["DG"] },
      { libelle: "Utilisateurs", to: "/utilisateurs", roles: ["DG"] },
      { libelle: "Paramètres", to: "/parametres", roles: ["DG"] },
    ],
  },
  {
    titre: "Référentiels",
    items: [
      { libelle: "Catégories", to: "/categories", roles: ["ACHAT"] },
      { libelle: "Produits", to: "/produits", roles: ["ACHAT"] },
      { libelle: "Fournisseurs", to: "/fournisseurs", roles: ["ACHAT"] },
    ],
  },
  {
    titre: "Commandes",
    items: [
      {
        libelle: "Bons de commande",
        to: "/bons-commande",
        roles: ["ACHAT", "DG", "FINANCE", "MAGASINIER"],
      },
      {
        libelle: "Bons de retour",
        to: "/bons-retour",
        roles: ["ACHAT", "DG", "FINANCE", "MAGASINIER"],
      },
      {
        libelle: "Nouveau bon de livraison",
        to: "/bons-livraison/nouveau",
        roles: ["ACHAT", "MAGASINIER"],
      },
      {
        libelle: "Nouveau bon de réception",
        to: "/bons-reception/nouveau",
        roles: ["MAGASINIER"],
      },
    ],
  },
  {
    titre: "Stock",
    items: [
      {
        libelle: "Stock",
        to: "/stock",
        roles: ["ACHAT", "DG", "MAGASINIER"],
      },
      {
        libelle: "Quarantaine",
        to: "/quarantaine",
        roles: ["MAGASINIER", "DG"],
      },
      {
        libelle: "Réclamations",
        to: "/reclamations",
        roles: ["ACHAT", "DG", "FINANCE", "MAGASINIER"],
      },
    ],
  },
  {
    titre: "Facturation",
    items: [
      // À adapter : tes routes facturation n'ont pas encore de rôles
      { libelle: "Factures", to: "/facturation", roles: ["DG", "FINANCE"] },
      {
        libelle: "Notifications",
        to: "/facturation/notifications",
        roles: ["DG", "FINANCE"],
      },
      { libelle: "Audit", to: "/facturation/audit", roles: ["DG", "FINANCE"] },
    ],
  },
];
