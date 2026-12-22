<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import {
  creerDemande,
  listerProduits,
  listerUtilisateurs,
  soumettreDemande,
  type DemandeAchat,
  type LigneDemandePayload,
  type Priorite,
  type Produit,
  type Utilisateur,
} from '@/api/demande'
import { ErreurApi } from '@/api/http'

interface LigneFormulaire {
  id_produit: number
  quantite_besoin: string
}

const utilisateurs = ref<Utilisateur[]>([])
const produits = ref<Produit[]>([])
const idDemandeur = ref<number | null>(null)
const dateSouhaitee = ref('')
const priorite = ref<Priorite>('NORMALE')
const motif = ref('')
const lignes = ref<LigneFormulaire[]>([{ id_produit: 0, quantite_besoin: '' }])

const chargementUtilisateurs = ref(true)
const chargementProduits = ref(false)
const envoi = ref(false)
const soumissionEnCours = ref(false)
const erreur = ref('')
const demandeCreee = ref<DemandeAchat | null>(null)

const auth = useAuthStore()

const demandeurSelectionne = computed<Utilisateur | null>(() => {
  const id = idDemandeur.value

  if (id === null) {
    return null
  }

  return utilisateurs.value.find((utilisateur) => utilisateur.id_utilisateur === id) ?? null
})

const peutAjouterLigne = computed(() => lignes.value.length < produits.value.length)

onMounted(async () => {
  try {
    if (auth.role === 'DG') {
      // DG : peut lister tous les utilisateurs pour créer pour autrui
      utilisateurs.value = await listerUtilisateurs()
      const premier = utilisateurs.value[0]
      if (premier !== undefined) {
        idDemandeur.value = premier.id_utilisateur
      }
    } else if (auth.utilisateur) {
      // Non-DG : demandeur = utilisateur courant, pas de liste
      utilisateurs.value = [auth.utilisateur as unknown as Utilisateur]
      idDemandeur.value = auth.utilisateur.id_utilisateur
    }
  } catch (e) {
    erreur.value = messageErreur(e)
  } finally {
    chargementUtilisateurs.value = false
  }
})

watch(idDemandeur, async (id) => {
  erreur.value = ''
  produits.value = []
  lignes.value = [{ id_produit: 0, quantite_besoin: '' }]

  if (id === null) {
    return
  }

  const utilisateur = utilisateurs.value.find((candidat) => candidat.id_utilisateur === id)

  if (utilisateur === undefined) {
    return
  }

  chargementProduits.value = true

  try {
    produits.value = await listerProduits(utilisateur.id_departement)
  } catch (e) {
    erreur.value = messageErreur(e)
  } finally {
    chargementProduits.value = false
  }
})

function messageErreur(e: unknown): string {
  if (e instanceof ErreurApi) {
    return e.message
  }

  if (e instanceof Error) {
    return e.message
  }

  return 'Une erreur inattendue est survenue.'
}

function produitDe(ligne: LigneFormulaire): Produit | undefined {
  return produits.value.find((produit) => produit.id_produit === ligne.id_produit)
}

function produitDejaChoisi(idProduit: number, ligneCourante: LigneFormulaire): boolean {
  if (idProduit === 0) {
    return false
  }

  return lignes.value.some(
    (ligne) => ligne !== ligneCourante && ligne.id_produit === idProduit,
  )
}

function ajouterLigne(): void {
  if (!peutAjouterLigne.value) {
    return
  }

  lignes.value.push({ id_produit: 0, quantite_besoin: '' })
}

function supprimerLigne(ligne: LigneFormulaire): void {
  if (lignes.value.length <= 1) {
    return
  }

  lignes.value = lignes.value.filter((courante) => courante !== ligne)
}

function normaliserQuantite(valeur: string): string | null {
  const propre = valeur.trim().replace(',', '.')

  if (!/^\d+(\.\d{1,3})?$/.test(propre)) {
    return null
  }

  if (/^0+(\.0{1,3})?$/.test(propre)) {
    return null
  }

  return propre
}

function validerFormulaire(): string | null {
  if (idDemandeur.value === null) {
    return 'Sélectionnez un demandeur.'
  }

  if (produits.value.length === 0) {
    return 'Aucun produit n’est autorisé pour le département de ce demandeur.'
  }

  const produitsVus = new Set<number>()

  for (const [index, ligne] of lignes.value.entries()) {
    const numero = index + 1

    if (ligne.id_produit <= 0) {
      return `Ligne ${numero} : sélectionnez un produit.`
    }

    if (produitsVus.has(ligne.id_produit)) {
      return `Ligne ${numero} : ce produit est déjà présent dans la demande.`
    }

    produitsVus.add(ligne.id_produit)

    if (normaliserQuantite(ligne.quantite_besoin) === null) {
      return `Ligne ${numero} : saisissez une quantité strictement positive (3 décimales maximum).`
    }
  }

  return null
}

async function envoyer(): Promise<void> {
  if (envoi.value) {
    return
  }

  erreur.value = ''
  const probleme = validerFormulaire()

  if (probleme !== null) {
    erreur.value = probleme
    return
  }

  const id = idDemandeur.value

  if (id === null) {
    return
  }

  const lignesPayload: LigneDemandePayload[] = lignes.value.map((ligne) => ({
    id_produit: ligne.id_produit,
    quantite_besoin: normaliserQuantite(ligne.quantite_besoin) ?? '0',
  }))

  envoi.value = true

  try {
    demandeCreee.value = await creerDemande({
      id_demandeur: id,
      date_souhaitee: dateSouhaitee.value === '' ? null : dateSouhaitee.value,
      priorite: priorite.value,
      motif: motif.value.trim() === '' ? null : motif.value.trim(),
      lignes: lignesPayload,
    })
  } catch (e) {
    erreur.value = messageErreur(e)
  } finally {
    envoi.value = false
  }
}

async function soumettre(): Promise<void> {
  if (demandeCreee.value === null) {
    return
  }

  erreur.value = ''
  soumissionEnCours.value = true

  try {
    demandeCreee.value = await soumettreDemande(demandeCreee.value.id_demande_achat)
  } catch (e) {
    erreur.value = messageErreur(e)
  } finally {
    soumissionEnCours.value = false
  }
}

function recommencer(): void {
  demandeCreee.value = null
  dateSouhaitee.value = ''
  priorite.value = 'NORMALE'
  motif.value = ''
  lignes.value = [{ id_produit: 0, quantite_besoin: '' }]
}

function nomProduit(idProduit: number): string {
  const produit = produits.value.find((candidat) => candidat.id_produit === idProduit)

  return produit?.nom ?? `Produit #${idProduit}`
}
</script>

<template>
  <main class="page">
    <header class="entete">
      <p class="surtitre">Module Demande</p>
      <h1>Nouvelle demande d’achat</h1>
      <p class="intro">
        Choisissez le demandeur, puis les produits dont il a besoin. Le serveur calcule
        automatiquement la quantité réellement à acheter à partir du stock.
      </p>
    </header>

    <div v-if="erreur" class="alerte" role="alert">
      <strong>Action impossible</strong>
      <span>{{ erreur }}</span>
    </div>

    <section v-if="demandeCreee" class="carte succes">
      <p class="badge">Demande créée</p>
      <h2>{{ demandeCreee.reference }}</h2>
      <p class="intro">
        La demande est enregistrée au statut
        <strong>{{ demandeCreee.statut ?? 'BROUILLON' }}</strong>.
        <template v-if="demandeCreee.statut === 'BROUILLON'">
          Elle peut maintenant être soumise à la validation.
        </template>
        <template v-else>
          Elle est maintenant visible dans la file de validation.
        </template>
      </p>

      <dl class="resume">
        <div>
          <dt>Priorité</dt>
          <dd>{{ demandeCreee.priorite }}</dd>
        </div>
        <div>
          <dt>Date souhaitée</dt>
          <dd>{{ demandeCreee.date_souhaitee ?? 'Non précisée' }}</dd>
        </div>
        <div>
          <dt>Lignes</dt>
          <dd>{{ demandeCreee.lignes?.length ?? 0 }}</dd>
        </div>
      </dl>

      <ul v-if="demandeCreee.lignes?.length" class="liste-lignes">
        <li v-for="ligne in demandeCreee.lignes ?? []" :key="ligne.id_ligne">
          <span>{{ nomProduit(ligne.id_produit) }}</span>
          <span>Besoin : {{ ligne.quantite_besoin }}</span>
          <strong>À acheter : {{ ligne.quantite_a_acheter }}</strong>
        </li>
      </ul>

      <div class="actions-succes">
        <button
          v-if="demandeCreee.statut === 'BROUILLON'"
          type="button"
          class="bouton"
          :disabled="soumissionEnCours"
          @click="soumettre"
        >
          {{ soumissionEnCours ? 'Soumission…' : 'Soumettre à la validation' }}
        </button>

        <RouterLink
          v-if="demandeCreee.statut === 'EN_COMPARAISON'"
          :to="{ name: 'ProformasSaisie', params: { id: demandeCreee.id_demande_achat } }"
          class="bouton"
        >
          Saisir les proformas
        </RouterLink>

        <button type="button" class="bouton-secondaire" @click="recommencer">
          Créer une autre demande
        </button>
      </div>
    </section>

    <form v-else class="carte" @submit.prevent="envoyer">
      <div v-if="chargementUtilisateurs" class="chargement">
        Chargement des utilisateurs…
      </div>

      <template v-else>
        <div class="grille">
          <label class="champ">
            <span>Demandeur</span>
            <select v-model.number="idDemandeur" :disabled="auth.role !== 'DG'">
              <option :value="null" disabled>Sélectionner un utilisateur…</option>
              <option
                v-for="utilisateur in utilisateurs"
                :key="utilisateur.id_utilisateur"
                :value="utilisateur.id_utilisateur"
              >
                {{ utilisateur.nom }} — {{ utilisateur.departement }}
              </option>
            </select>
          </label>

          <label class="champ">
            <span>Date souhaitée</span>
            <input v-model="dateSouhaitee" type="date" :disabled="envoi" />
          </label>

          <label class="champ">
            <span>Priorité</span>
            <select v-model="priorite" :disabled="envoi">
              <option value="NORMALE">Normale</option>
              <option value="URGENTE">Urgente</option>
            </select>
          </label>
        </div>

        <p v-if="demandeurSelectionne" class="aide">
          Département du demandeur :
          <strong>{{ demandeurSelectionne.departement }}</strong>
        </p>

        <label class="champ">
          <span>Motif de la demande</span>
          <textarea
            v-model="motif"
            rows="3"
            maxlength="1000"
            placeholder="Expliquez brièvement le besoin…"
            :disabled="envoi"
          />
        </label>

        <div class="section-titre">
          <h2>Produits demandés</h2>
          <span>{{ lignes.length }} ligne{{ lignes.length > 1 ? 's' : '' }}</span>
        </div>

        <div v-if="chargementProduits" class="chargement">
          Chargement du catalogue autorisé…
        </div>

        <p v-else-if="produits.length === 0" class="vide">
          Aucun produit n’est autorisé pour le département de ce demandeur.
        </p>

        <div v-else class="lignes">
          <article v-for="(ligne, index) in lignes" :key="index" class="ligne">
            <div class="numero">{{ index + 1 }}</div>

            <label class="champ champ-produit">
              <span>Produit</span>
              <select v-model.number="ligne.id_produit" :disabled="envoi">
                <option :value="0" disabled>Sélectionner un produit…</option>
                <option
                  v-for="produit in produits"
                  :key="produit.id_produit"
                  :value="produit.id_produit"
                  :disabled="produitDejaChoisi(produit.id_produit, ligne)"
                >
                  {{ produit.nom }} ({{ produit.unite }})
                </option>
              </select>
            </label>

            <label class="champ champ-quantite">
              <span>Quantité souhaitée</span>
              <div class="saisie-quantite">
                <input
                  v-model="ligne.quantite_besoin"
                  type="text"
                  inputmode="decimal"
                  placeholder="0.000"
                  :disabled="envoi"
                />
                <span>{{ produitDe(ligne)?.unite ?? '—' }}</span>
              </div>
            </label>

            <div v-if="produitDe(ligne)" class="stock">
              <span>Disponible <strong>{{ produitDe(ligne)?.stock.disponible }}</strong></span>
              <span>Réservé <strong>{{ produitDe(ligne)?.stock.reserve }}</strong></span>
              <span>En route <strong>{{ produitDe(ligne)?.stock.en_route }}</strong></span>
            </div>

            <button
              type="button"
              class="lien-danger"
              :disabled="lignes.length <= 1 || envoi"
              @click="supprimerLigne(ligne)"
            >
              Retirer
            </button>
          </article>
        </div>

        <button
          type="button"
          class="bouton-secondaire"
          :disabled="!peutAjouterLigne || envoi"
          @click="ajouterLigne"
        >
          + Ajouter un produit
        </button>

        <footer class="actions">
          <p class="note">
            La quantité réellement à acheter est calculée par le serveur à partir du
            stock disponible et réservé. Une ligne déjà suffisamment couverte sera
            refusée.
          </p>
          <button
            type="submit"
            class="bouton"
            :disabled="envoi || chargementProduits || produits.length === 0"
          >
            {{ envoi ? 'Création…' : 'Créer la demande' }}
          </button>
        </footer>
      </template>
    </form>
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

.surtitre {
  margin: 0 0 0.35rem;
  color: #2f6f5e;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

h1,
h2 {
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

.intro {
  max-width: 65ch;
  margin: 0.65rem 0 0;
  color: #536862;
  line-height: 1.6;
}

.carte {
  background: #ffffff;
  border: 1px solid #dfe9e5;
  border-radius: 18px;
  box-shadow: 0 18px 45px rgb(19 43 37 / 7%);
  padding: clamp(1.25rem, 3vw, 2rem);
}

.alerte {
  display: flex;
  gap: 0.5rem 1rem;
  align-items: baseline;
  margin-bottom: 1rem;
  padding: 0.9rem 1rem;
  border: 1px solid #f1c2bc;
  border-radius: 12px;
  background: #fff3f1;
  color: #8f2418;
}

.grille {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 1rem;
}

.champ {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  font-size: 0.88rem;
  font-weight: 650;
  color: #29433c;
}

.champ + .champ {
  margin-top: 1rem;
}

.champ input,
.champ select,
.champ textarea {
  width: 100%;
  box-sizing: border-box;
  border: 1px solid #cbdad5;
  border-radius: 10px;
  background: #fbfdfc;
  color: #132b25;
  font: inherit;
  font-weight: 500;
  padding: 0.68rem 0.75rem;
}

.champ input:focus,
.champ select:focus,
.champ textarea:focus {
  outline: 2px solid #8cc9b7;
  outline-offset: 1px;
  border-color: #2f6f5e;
}

.aide {
  margin: 0.85rem 0 0;
  color: #5b716b;
  font-size: 0.88rem;
}

.section-titre {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
  margin: 1.8rem 0 0.8rem;
  padding-top: 1.4rem;
  border-top: 1px solid #e5eeeb;
}

.section-titre span {
  color: #6b7f79;
  font-size: 0.85rem;
}

.lignes {
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
}

.ligne {
  display: grid;
  grid-template-columns: 2rem minmax(180px, 1.3fr) minmax(150px, 0.9fr) auto;
  gap: 0.8rem;
  align-items: end;
  padding: 0.9rem;
  border: 1px solid #e3ece9;
  border-radius: 14px;
  background: #fbfdfc;
}

.numero {
  display: grid;
  place-items: center;
  width: 1.8rem;
  height: 1.8rem;
  margin-bottom: 0.15rem;
  border-radius: 999px;
  background: #e7f3ef;
  color: #2f6f5e;
  font-size: 0.82rem;
  font-weight: 700;
}

.ligne .champ + .champ {
  margin-top: 0;
}

.saisie-quantite {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.saisie-quantite input {
  min-width: 0;
}

.saisie-quantite span {
  color: #60766f;
  font-size: 0.82rem;
  white-space: nowrap;
}

.stock {
  grid-column: 2 / -1;
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem 1rem;
  color: #6b7f79;
  font-size: 0.8rem;
}

.stock strong {
  color: #29433c;
}

.lien-danger {
  border: 0;
  background: transparent;
  color: #a43a2c;
  cursor: pointer;
  font: inherit;
  font-size: 0.82rem;
  padding: 0.4rem 0;
  margin-bottom: 0.15rem;
}

.lien-danger:disabled {
  color: #b9c6c1;
  cursor: not-allowed;
}

.chargement,
.vide {
  margin: 1rem 0;
  padding: 1rem;
  border-radius: 12px;
  background: #f4f9f7;
  color: #5b716b;
}

.bouton,
.bouton-secondaire {
  border: 0;
  border-radius: 10px;
  cursor: pointer;
  font: inherit;
  font-weight: 700;
}

.bouton {
  display: inline-block;
  background: #2f6f5e;
  color: #ffffff;
  padding: 0.8rem 1.25rem;
  text-decoration: none;
}

.bouton:hover:not(:disabled) {
  background: #25594b;
}

.bouton-secondaire {
  margin-top: 0.9rem;
  padding: 0.7rem 1rem;
  background: #e7f3ef;
  color: #2f6f5e;
}

.bouton:disabled,
.bouton-secondaire:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-top: 1.6rem;
  padding-top: 1.3rem;
  border-top: 1px solid #e5eeeb;
}

.actions-succes {
  display: flex;
  flex-wrap: wrap;
  gap: 0.8rem;
  align-items: center;
  margin-top: 1rem;
}

.actions-succes .bouton-secondaire {
  margin-top: 0;
}

.note {
  max-width: 52ch;
  margin: 0;
  color: #6b7f79;
  font-size: 0.82rem;
  line-height: 1.5;
}

.succes .badge {
  display: inline-block;
  margin: 0;
  padding: 0.35rem 0.65rem;
  border-radius: 999px;
  background: #e7f3ef;
  color: #2f6f5e;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.succes h2 {
  margin: 0.7rem 0 0;
  font-size: 1.8rem;
}

.resume {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 0.8rem;
  margin: 1.4rem 0;
}

.resume div {
  padding: 0.8rem;
  border-radius: 12px;
  background: #f4f9f7;
}

.resume dt {
  color: #6b7f79;
  font-size: 0.78rem;
  font-weight: 600;
}

.resume dd {
  margin: 0.25rem 0 0;
  color: #132b25;
  font-weight: 700;
}

.liste-lignes {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  margin: 0 0 1.4rem;
  padding: 0;
  list-style: none;
}

.liste-lignes li {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 0.4rem 1rem;
  padding: 0.7rem 0.85rem;
  border: 1px solid #e3ece9;
  border-radius: 10px;
  color: #536862;
  font-size: 0.9rem;
}

.liste-lignes strong {
  color: #2f6f5e;
}

@media (max-width: 720px) {
  .page {
    padding-top: 1.6rem;
  }

  .ligne {
    grid-template-columns: 2rem minmax(0, 1fr);
  }

  .champ-produit,
  .champ-quantite,
  .stock {
    grid-column: 2;
  }

  .lien-danger {
    grid-column: 2;
    justify-self: start;
  }
}
</style>
