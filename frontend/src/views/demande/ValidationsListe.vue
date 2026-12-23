<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import {
  deciderValidation,
  listerUtilisateurs,
  listerValidationsATraiter,
  type DemandeAValider,
  type DecisionValidation,
  type Utilisateur,
} from '@/api/demande'
import { ErreurApi } from '@/api/http'

const utilisateurs = ref<Utilisateur[]>([])
const idValidateur = ref<number | null>(null)
const demandes = ref<DemandeAValider[]>([])
const commentaires = ref<Record<number, string>>({})
const chargementUtilisateurs = ref(true)
const chargementDemandes = ref(false)
const actionEnCours = ref<number | null>(null)
const erreur = ref('')
const message = ref('')

onMounted(async () => {
  try {
    utilisateurs.value = await listerUtilisateurs()
    const premier = utilisateurs.value[0]

    if (premier !== undefined) {
      idValidateur.value = premier.id_utilisateur
    }
  } catch (e) {
    erreur.value = messageErreur(e)
  } finally {
    chargementUtilisateurs.value = false
  }
})

watch(idValidateur, async () => {
  message.value = ''
  commentaires.value = {}
  await chargerDemandes()
})

async function chargerDemandes(): Promise<void> {
  demandes.value = []
  erreur.value = ''

  if (idValidateur.value === null) {
    return
  }

  chargementDemandes.value = true

  try {
    demandes.value = await listerValidationsATraiter(idValidateur.value)
  } catch (e) {
    erreur.value = messageErreur(e)
  } finally {
    chargementDemandes.value = false
  }
}

async function decider(demande: DemandeAValider, decision: DecisionValidation): Promise<void> {
  if (idValidateur.value === null) {
    return
  }

  const commentaire = (commentaires.value[demande.id_demande_achat] ?? '').trim()

  if (decision === 'REFUSEE' && commentaire === '') {
    erreur.value = 'Un commentaire est obligatoire pour refuser une demande.'
    return
  }

  if (demande.id_etape === null) {
    erreur.value = "Aucune étape de validation active n'a été trouvée pour cette demande."
    return
  }

  erreur.value = ''
  message.value = ''
  actionEnCours.value = demande.id_demande_achat

  try {
    await deciderValidation(demande.id_etape, {
      id_utilisateur: idValidateur.value,
      decision,
      commentaire: commentaire === '' ? null : commentaire,
    })

    delete commentaires.value[demande.id_demande_achat]
    await chargerDemandes()

    message.value =
      decision === 'VALIDEE'
        ? `La décision a été enregistrée pour ${demande.reference}.`
        : `La demande ${demande.reference} a été rejetée.`
  } catch (e) {
    erreur.value = messageErreur(e)
  } finally {
    actionEnCours.value = null
  }
}

function messageErreur(e: unknown): string {
  if (e instanceof ErreurApi) {
    return e.message
  }

  if (e instanceof Error) {
    return e.message
  }

  return 'Une erreur inattendue est survenue.'
}

function formaterDate(valeur: string): string {
  const date = new Date(valeur.replace(' ', 'T'))

  if (Number.isNaN(date.getTime())) {
    return valeur
  }

  return new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(date)
}
</script>

<template>
  <main class="page">
    <header class="entete">
      <p class="surtitre">Demandes d’achat</p>
      <h1>Valider une demande</h1>
      <p class="intro">
        Seules les demandes déjà soumises apparaissent ici. Le créateur d’une
        demande ne peut jamais la valider lui-même.
      </p>
    </header>

    <section class="carte">
      <label class="champ">
        <span>Validateur</span>
        <select v-model="idValidateur" :disabled="chargementUtilisateurs || actionEnCours !== null">
          <option :value="null" disabled>
            {{ chargementUtilisateurs ? 'Chargement…' : 'Sélectionnez un utilisateur' }}
          </option>
          <option
            v-for="utilisateur in utilisateurs"
            :key="utilisateur.id_utilisateur"
            :value="utilisateur.id_utilisateur"
          >
            {{ utilisateur.nom }} — {{ utilisateur.role }} ({{ utilisateur.departement }})
          </option>
        </select>
      </label>
    </section>

    <div v-if="erreur" class="alerte" role="alert">{{ erreur }}</div>
    <div v-if="message" class="succes" role="status">{{ message }}</div>

    <section v-if="chargementDemandes" class="etat">Chargement des demandes…</section>

    <section v-else-if="idValidateur !== null && demandes.length === 0" class="etat">
      Aucune demande en attente de validation pour cet utilisateur.
    </section>

    <section v-else class="liste">
      <article
        v-for="demande in demandes"
        :key="demande.id_demande_achat"
        class="demande"
      >
        <header class="demande-entete">
          <div>
            <p class="reference">{{ demande.reference }}</p>
            <h2>{{ demande.motif || 'Sans motif précisé' }}</h2>
          </div>
          <div class="etiquettes">
            <span class="badge" :class="{ urgent: demande.priorite === 'URGENTE' }">
              {{ demande.priorite }}
            </span>
            <span class="badge neutre">{{ demande.statut }}</span>
            <span v-if="demande.ordre_etape" class="badge neutre">Étape {{ demande.ordre_etape }}</span>
          </div>
        </header>

        <dl class="details">
          <div>
            <dt>Demandeur</dt>
            <dd>{{ demande.demandeur ?? `Utilisateur ${demande.id_demandeur}` }}</dd>
          </div>
          <div>
            <dt>Date de création</dt>
            <dd>{{ formaterDate(demande.date_creation) }}</dd>
          </div>
          <div>
            <dt>Date souhaitée</dt>
            <dd>{{ demande.date_souhaitee ?? 'Non précisée' }}</dd>
          </div>
          <div>
            <dt>Dérogation</dt>
            <dd>{{ demande.derogation ? 'Oui' : 'Non' }}</dd>
          </div>
        </dl>

        <label class="champ commentaire">
          <span>Commentaire (obligatoire en cas de refus)</span>
          <textarea
            v-model="commentaires[demande.id_demande_achat]"
            rows="2"
            :disabled="actionEnCours !== null"
            placeholder="Précisez la raison de votre décision…"
          ></textarea>
        </label>

        <footer class="actions">
          <button
            type="button"
            class="bouton"
            :disabled="actionEnCours !== null"
            @click="decider(demande, 'VALIDEE')"
          >
            {{ actionEnCours === demande.id_demande_achat ? 'Traitement…' : 'Valider' }}
          </button>
          <button
            type="button"
            class="bouton danger"
            :disabled="actionEnCours !== null"
            @click="decider(demande, 'REFUSEE')"
          >
            Rejeter
          </button>
        </footer>
      </article>
    </section>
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
  font-size: 1.05rem;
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
  margin-bottom: 1.2rem;
  padding: 1.2rem 1.4rem;
}

.champ {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  font-size: 0.88rem;
  font-weight: 650;
  color: #29433c;
}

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

.champ select:focus,
.champ textarea:focus {
  outline: 2px solid #8cc9b7;
  outline-offset: 1px;
  border-color: #2f6f5e;
}

.alerte,
.succes,
.etat {
  margin-bottom: 1rem;
  padding: 0.9rem 1rem;
  border-radius: 12px;
}

.alerte {
  border: 1px solid #f1c2bc;
  background: #fff3f1;
  color: #8f2418;
}

.succes {
  border: 1px solid #a9d8c8;
  background: #edf9f4;
  color: #1f6a53;
}

.etat {
  border: 1px dashed #cbdad5;
  background: #ffffff;
  color: #536862;
  text-align: center;
}

.liste {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.demande {
  background: #ffffff;
  border: 1px solid #dfe9e5;
  border-radius: 18px;
  box-shadow: 0 12px 30px rgb(19 43 37 / 5%);
  padding: 1.25rem 1.4rem;
}

.demande-entete {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
}

.reference {
  margin: 0 0 0.25rem;
  color: #2f6f5e;
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.etiquettes {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.badge {
  border-radius: 999px;
  background: #eaf4f0;
  color: #1f6a53;
  font-size: 0.74rem;
  font-weight: 700;
  padding: 0.25rem 0.65rem;
}

.badge.urgent {
  background: #fff0e2;
  color: #9a4d0b;
}

.badge.neutre {
  background: #eef1f0;
  color: #4b5f59;
}

.details {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 0.8rem;
  margin: 1rem 0;
}

.details div {
  min-width: 0;
}

dt {
  color: #6b7f79;
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

dd {
  margin: 0.2rem 0 0;
  color: #132b25;
  font-weight: 550;
  overflow-wrap: anywhere;
}

.commentaire {
  margin-top: 0.5rem;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  justify-content: flex-end;
  margin-top: 1rem;
}

.bouton {
  border: 0;
  border-radius: 10px;
  background: #21705a;
  color: #ffffff;
  cursor: pointer;
  font: inherit;
  font-weight: 700;
  padding: 0.66rem 1.1rem;
}

.bouton:hover:not(:disabled) {
  background: #185845;
}

.bouton.danger {
  background: #b23a2b;
}

.bouton.danger:hover:not(:disabled) {
  background: #912a1e;
}

.bouton:disabled {
  cursor: not-allowed;
  opacity: 0.6;
}
</style>
