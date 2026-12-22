<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import {
  creerProforma,
  listerFournisseurs,
  listerProduits,
  listerProformas,
  obtenirDemande,
  type DemandeAchat,
  type Fournisseur,
  type Produit,
  type Proforma,
} from '@/api/demande'
import { ErreurApi } from '@/api/http'
import { formatMontant, formatQuantite } from '@/utils/format'

const route = useRoute()
const idDemande = Number(route.params.id)

const demande = ref<DemandeAchat | null>(null)
const proformas = ref<Proforma[]>([])
const fournisseurs = ref<Fournisseur[]>([])
const produits = ref<Produit[]>([])
const chargement = ref(true)
const envoi = ref(false)
const erreur = ref('')
const message = ref('')

const idFournisseur = ref<number | null>(null)
const delaiLivraison = ref('')
const delaiPaiement = ref('')
const prixSaisis = ref<Record<string, string>>({})

const lignesDemande = computed(() => demande.value?.lignes ?? [])

const fournisseursDisponibles = computed(() =>
  fournisseurs.value.filter(
    (fournisseur) =>
      (fournisseur.actif === undefined || fournisseur.actif) &&
      !proformas.value.some((proforma) => proforma.id_fournisseur === fournisseur.id_fournisseur),
  ),
)

const nbProformasComplets = computed(() =>
  proformas.value.filter(
    (proforma) =>
      lignesDemande.value.length > 0 && proforma.lignes.length === lignesDemande.value.length,
  ).length,
)

const peutSaisir = computed(
  () =>
    demande.value?.statut === 'EN_COMPARAISON' &&
    demande.value?.id_proforma_choisi === null,
)

onMounted(async () => {
  await charger()
})

async function charger(): Promise<void> {
  chargement.value = true
  erreur.value = ''

  if (!Number.isInteger(idDemande) || idDemande <= 0) {
    erreur.value = 'Identifiant de demande invalide.'
    chargement.value = false
    return
  }

  try {
    const [detail, offres, catalogue, catalogueProduits] = await Promise.all([
      obtenirDemande(idDemande),
      listerProformas(idDemande),
      listerFournisseurs(),
      listerProduits(),
    ])

    demande.value = detail
    proformas.value = offres
    fournisseurs.value = catalogue
    produits.value = catalogueProduits
  } catch (e) {
    erreur.value = messageErreur(e)
  } finally {
    chargement.value = false
  }
}

function messageErreur(e: unknown): string {
  if (e instanceof ErreurApi) {
    return e.message
  }

  return e instanceof Error ? e.message : 'Une erreur inattendue est survenue.'
}

function normaliserDelai(valeur: string): number | null {
  const propre = valeur.trim()

  if (!/^\d+$/.test(propre)) {
    return null
  }

  return Number(propre)
}

function normaliserPrix(valeur: string): string | null {
  const propre = valeur.trim().replace(',', '.')

  if (!/^\d+(\.\d{1,2})?$/.test(propre) || Number(propre) <= 0) {
    return null
  }

  return propre
}

function validerFormulaire(): string | null {
  if (idFournisseur.value === null) {
    return 'Sélectionnez un fournisseur.'
  }

  if (normaliserDelai(delaiLivraison.value) === null) {
    return 'Le délai de livraison doit être un entier positif ou nul (jours).'
  }

  if (normaliserDelai(delaiPaiement.value) === null) {
    return 'Le délai de paiement doit être un entier positif ou nul (jours).'
  }

  for (const ligne of lignesDemande.value) {
    if (normaliserPrix(prixSaisis.value[String(ligne.id_ligne)] ?? '') === null) {
      return 'Indiquez un prix unitaire strictement positif (2 décimales maximum) pour chaque ligne.'
    }
  }

  return null
}

async function enregistrer(): Promise<void> {
  if (envoi.value) {
    return
  }

  erreur.value = ''
  message.value = ''

  const probleme = validerFormulaire()

  if (probleme !== null) {
    erreur.value = probleme
    return
  }

  const fournisseur = idFournisseur.value
  const delaiLivraisonJours = normaliserDelai(delaiLivraison.value)
  const delaiPaiementJours = normaliserDelai(delaiPaiement.value)

  if (fournisseur === null || delaiLivraisonJours === null || delaiPaiementJours === null) {
    return
  }

  const prixParLigne: Record<string, string> = {}
  for (const ligne of lignesDemande.value) {
    prixParLigne[String(ligne.id_ligne)] =
      normaliserPrix(prixSaisis.value[String(ligne.id_ligne)] ?? '') ?? '0'
  }

  envoi.value = true

  try {
    const proforma = await creerProforma(idDemande, {
      id_fournisseur: fournisseur,
      delai_livraison_jours: delaiLivraisonJours,
      delai_paiement_jours: delaiPaiementJours,
      prix_par_ligne: prixParLigne,
    })

    proformas.value = [...proformas.value, proforma]
    reinitialiserFormulaire()
    message.value = `Proforma de ${proforma.fournisseur_nom} enregistré.`
  } catch (e) {
    erreur.value = messageErreur(e)
  } finally {
    envoi.value = false
  }
}

function reinitialiserFormulaire(): void {
  idFournisseur.value = null
  delaiLivraison.value = ''
  delaiPaiement.value = ''
  prixSaisis.value = {}
}

function nomProduit(idProduit: number): string {
  const produit = produits.value.find((candidat) => candidat.id_produit === idProduit)

  return produit ? `${produit.code} — ${produit.nom}` : `Produit #${idProduit}`
}
</script>

<template>
  <main class="page">
    <header class="entete">
      <RouterLink to="/demandes-achat" class="retour">← Nouvelle demande d’achat</RouterLink>
      <p class="surtitre">Module Demande</p>
      <h1>Proformas</h1>
      <p v-if="demande" class="intro">
        Demande <strong>{{ demande.reference }}</strong> — statut
        <strong>{{ demande.statut ?? '—' }}</strong>. Saisissez au moins 3 offres de
        fournisseurs différents : un prix unitaire par ligne, un délai de livraison
        et un délai de paiement.
      </p>
    </header>

    <div v-if="erreur" class="alerte" role="alert">
      <strong>Action impossible</strong>
      <span>{{ erreur }}</span>
    </div>

    <div v-if="message" class="succes-bande" role="status">
      {{ message }}
    </div>

    <div v-if="chargement" class="carte chargement">Chargement…</div>

    <template v-else-if="demande">
      <section class="carte">
        <div class="section-titre">
          <h2>Lignes à acheter</h2>
          <span>{{ lignesDemande.length }} ligne{{ lignesDemande.length > 1 ? 's' : '' }}</span>
        </div>

        <table class="tableau">
          <thead>
            <tr>
              <th>Produit</th>
              <th>Quantité à acheter</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="ligne in lignesDemande" :key="ligne.id_ligne">
              <td>{{ nomProduit(ligne.id_produit) }}</td>
              <td>{{ formatQuantite(ligne.quantite_a_acheter) }}</td>
            </tr>
          </tbody>
        </table>
      </section>

      <section class="carte">
        <div class="section-titre">
          <h2>Offres reçues</h2>
          <span :class="['compteur', { pret: nbProformasComplets >= 3 }]">
            {{ nbProformasComplets }} / 3 proformas complets
          </span>
        </div>

        <p v-if="nbProformasComplets < 3" class="aide">
          Au moins 3 proformas complets sont nécessaires avant de pouvoir comparer
          les fournisseurs et choisir une offre.
        </p>
        <p v-else class="aide pret-texte">
          Les offres sont complètes : la demande est prête pour la comparaison.
        </p>

        <RouterLink
          v-if="nbProformasComplets >= 3"
          :to="{ name: 'ComparaisonFournisseurs', params: { id: idDemande } }"
          class="bouton lien-comparaison"
        >
          Comparer les offres →
        </RouterLink>

        <p v-if="proformas.length === 0" class="vide">
          Aucun proforma saisi pour le moment.
        </p>

        <article v-for="proforma in proformas" :key="proforma.id_proforma" class="offre">
          <div class="offre-entete">
            <div>
              <h3>{{ proforma.fournisseur_nom }}</h3>
              <p class="meta">
                Livraison : {{ proforma.delai_livraison_jours }} j · Paiement :
                {{ proforma.delai_paiement_jours }} j
              </p>
            </div>
            <strong class="total">{{ formatMontant(proforma.montant_total) }}</strong>
          </div>

          <table class="tableau">
            <thead>
              <tr>
                <th>Ligne</th>
                <th>Quantité</th>
                <th>Prix unitaire</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="ligne in proforma.lignes" :key="ligne.id_proforma_ligne">
                <td>{{ nomProduit(ligne.id_produit) }}</td>
                <td>{{ formatQuantite(ligne.quantite_a_acheter) }}</td>
                <td>{{ formatMontant(ligne.prix_unitaire) }}</td>
              </tr>
            </tbody>
          </table>
        </article>
      </section>

      <section v-if="peutSaisir" class="carte">
        <div class="section-titre">
          <h2>Ajouter un proforma</h2>
        </div>

        <p v-if="fournisseursDisponibles.length === 0" class="vide">
          Tous les fournisseurs actifs ont déjà déposé une offre pour cette demande.
        </p>

        <form v-else class="formulaire" @submit.prevent="enregistrer">
          <div class="grille">
            <label class="champ">
              <span>Fournisseur</span>
              <select v-model.number="idFournisseur" :disabled="envoi">
                <option :value="null" disabled>Sélectionner un fournisseur…</option>
                <option
                  v-for="fournisseur in fournisseursDisponibles"
                  :key="fournisseur.id_fournisseur"
                  :value="fournisseur.id_fournisseur"
                >
                  {{ fournisseur.nom }}
                </option>
              </select>
            </label>

            <label class="champ">
              <span>Délai de livraison (jours)</span>
              <input
                v-model="delaiLivraison"
                type="text"
                inputmode="numeric"
                placeholder="0"
                :disabled="envoi"
              />
            </label>

            <label class="champ">
              <span>Délai de paiement (jours)</span>
              <input
                v-model="delaiPaiement"
                type="text"
                inputmode="numeric"
                placeholder="0"
                :disabled="envoi"
              />
            </label>
          </div>

          <div class="section-titre">
            <h3>Prix unitaires</h3>
          </div>

          <div class="grille">
            <label
              v-for="ligne in lignesDemande"
              :key="ligne.id_ligne"
              class="champ"
            >
              <span>{{ nomProduit(ligne.id_produit) }} ({{ formatQuantite(ligne.quantite_a_acheter) }})</span>
              <input
                v-model="prixSaisis[String(ligne.id_ligne)]"
                type="text"
                inputmode="decimal"
                placeholder="0.00"
                :disabled="envoi"
              />
            </label>
          </div>

          <footer class="actions">
            <p class="note">Les montants sont saisis en Ar, sans virgule pour les milliers.</p>
            <button type="submit" class="bouton" :disabled="envoi">
              {{ envoi ? 'Enregistrement…' : 'Enregistrer le proforma' }}
            </button>
          </footer>
        </form>
      </section>

      <p v-else class="aide">
        La saisie des proformas est clôturée pour cette demande (statut
        {{ demande.statut }}).
      </p>
    </template>
  </main>
</template>

<style scoped>
.page {
  width: min(960px, calc(100% - 2rem));
  margin: 0 auto;
  padding: 3rem 0 5rem;
}

.entete {
  margin-bottom: 1.5rem;
}

.retour {
  display: inline-block;
  margin-bottom: 1rem;
  color: #2f6f5e;
  font-size: 0.9rem;
  text-decoration: none;
}

.surtitre {
  margin: 0 0 0.35rem;
  color: #2f6f5e;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

h1,
h2,
h3 {
  color: #132b25;
  margin: 0;
}

h1 {
  font-size: clamp(1.8rem, 4vw, 2.6rem);
  letter-spacing: -0.03em;
}

h2 {
  font-size: 1.15rem;
}

h3 {
  font-size: 1rem;
}

.intro,
.aide,
.note,
.meta {
  color: #536862;
  line-height: 1.6;
}

.intro {
  max-width: 65ch;
  margin: 0.65rem 0 0;
}

.carte {
  background: #ffffff;
  border: 1px solid #dfe9e5;
  border-radius: 18px;
  box-shadow: 0 18px 45px rgb(19 43 37 / 7%);
  padding: clamp(1.25rem, 3vw, 2rem);
  margin-bottom: 1.25rem;
}

.section-titre {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1rem;
}

.compteur {
  font-size: 0.85rem;
  font-weight: 700;
  color: #8a5a00;
}

.compteur.pret,
.pret-texte {
  color: #2f6f5e;
}

.alerte {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  background: #fff1f0;
  border: 1px solid #f5c2c0;
  border-radius: 12px;
  padding: 1rem 1.25rem;
  margin-bottom: 1.25rem;
  color: #8b1f1a;
}

.succes-bande {
  background: #eef8f3;
  border: 1px solid #c4e5d4;
  border-radius: 12px;
  padding: 0.9rem 1.25rem;
  margin-bottom: 1.25rem;
  color: #225a47;
}

.tableau {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.95rem;
}

.tableau th,
.tableau td {
  text-align: left;
  padding: 0.65rem 0.5rem;
  border-bottom: 1px solid #e8efec;
}

.tableau th {
  color: #536862;
  font-size: 0.8rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.offre {
  border: 1px solid #e8efec;
  border-radius: 12px;
  padding: 1rem 1.25rem;
  margin-top: 1rem;
}

.offre-entete {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.5rem;
}

.meta {
  margin: 0.25rem 0 0;
  font-size: 0.85rem;
}

.total {
  color: #132b25;
  white-space: nowrap;
}

.formulaire {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.grille {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
}

.champ {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  font-size: 0.9rem;
  color: #132b25;
}

.champ input,
.champ select {
  border: 1px solid #c9d8d2;
  border-radius: 10px;
  padding: 0.6rem 0.75rem;
  font: inherit;
  color: #132b25;
  background: #ffffff;
}

.actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-top: 0.5rem;
}

.note {
  font-size: 0.85rem;
  margin: 0;
}

.bouton {
  display: inline-block;
  border: 0;
  border-radius: 10px;
  padding: 0.7rem 1.25rem;
  background: #2f6f5e;
  color: #ffffff;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}

.bouton:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.lien-comparaison {
  margin-top: 0.5rem;
}

.chargement,
.vide {
  color: #536862;
}
</style>
