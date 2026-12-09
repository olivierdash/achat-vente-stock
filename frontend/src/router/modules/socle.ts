import type { RouteRecordRaw } from "vue-router";

export const socleRoutes: RouteRecordRaw[] = [
  {
    path: "/departements",
    name: "departements",
    component: () => import("@/views/socle/DepartementsListe.vue"),
    meta: { roles: ["DG"] },
  },
  // Les autres écrans (utilisateurs, paramètres, produits, fournisseurs)
  // viendront s'ajouter ici au fur et à mesure.
];
