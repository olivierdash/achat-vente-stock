<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import TableauComparaison from '@/components/demande/TableauComparaison.vue'
import {
  choisirProforma,
  obtenirComparaison,
  obtenirDemande,
  type Comparaison,
  type DemandeAchat,
} from '@/api/demande'
import { ErreurApi } from '@/api/http'
import { formatMontant } from '@/utils/format'

const route = useRoute()
const idDemande = Number(route.params.id)

const demande = ref<DemandeAchat | null>(null)
const comparaison = ref<Comparaison | null>(null)
const choix = ref<number | null>(null)
const commentaire = ref('')
const chargement = ref(true)
const envoi = ref(false)
const erreur = ref('')
const message = ref('')

const dejaChoisi = computed(() => comparaison.value?.id_proforma_choisi !== null)

const offreChoisie = computed(() =>
  comparaison.value?.offres.find((offre) => offre.id_proforma === choix.value) ?? null,
)

const estDerogation = computed(() => {
  const ecart = (offreChoisie.value?.ecart_montant ?? '0').trim()

  return !/^0+(\.0+)?$/.test(ecart)
})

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
    const [detail, resultat] = await Promise.all([
      obtenirDemande(idDemande),
      obtenirComparaison(idDemande),
    ])

    demande.value = detail
    comparaison.value = resultat
    choix.value = resultat.id_proforma_choisi ?? resultat.choix
    commentaire.value = resultat.commentaire_choix ?? ''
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

async function enregistrer(): Promise<void> {
  if (envoi.value || choix.value === null || dejaChoisi.value) {
    return
  }

  erreur.value = ''
  message.value = ''
  envoi.value = true

  try {
    comparaison.value = await choisirProforma(idDemande, {
      id_proforma_choisi: choix.value,
      commentaire_choix: commentaire.value.trim() === '' ? null : commentaire.value.trim(),
    })
    choix.value = comparaison.value.id_proforma_choisi
    commentaire.value = comparaison.value.commentaire_choix ?? ''
    message.value = 'Le fournisseur a été retenu pour cette demande.'
  } catch (e) {
    erreur.value = messageErreur(e)
  } finally {
    envoi.value = false
  }
}
</script>

<template>
  <main class="page">
    <header class="entete">
      <RouterLink :to="{ name: 'ProformasSaisie', params: { id: idDemande } }" class="retour">
        ← Proformas
      </RouterLink>
      <p class="surtitre">Module Demande</p>
      <h1>Comparer les offres</h1>
      <p v-if="demande" class="intro">
        Demande <strong>{{ demande.reference }}</strong> — priorité
        <strong>{{ demande.priorite }}</strong>. Le système compare les offres au
        moins cher selon les deux seuils d'écart ; la Direction générale garde le
        dernier mot.
      </p>
    </header>

    <div v-if="erreur" class="alerte" role="alert">
      <strong>Action impossible</strong>
      <span>{{ erreur }}</span>
    </div>

    <div v-if="message" class="succes-bande" role="status">{{ message }}</div>

    <div v-if="chargement" class="carte chargement">Chargement…</div>

    <template v-else-if="comparaison">
      <section class="carte">
        <div class="section-titre">
          <h2>Seuils appliqués</h2>
          <span>{{ comparaison.offres.length }} offres</span>
        </div>
        <p class="aide">
          Écart maximal toléré : <strong>{{ comparaison.seuils.pct }} %</strong> et
          <strong>{{ formatMontant(comparaison.seuils.montant) }}</strong> par rapport
          au moins cher. Une offre n'est candidate que si elle respecte
          <strong>les deux</strong> limites.
        </p>
      </section>

      <section class="carte">
        <div class="section-titre">
          <h2>Tableau comparatif</h2>
        </div>

        <TableauComparaison
          :offres="comparaison.offres"
          :choix="choix"
          :ferme="dejaChoisi"
          @selectionner="choix = $event"
        />

        <p v-if="comparaison.derogation_proposee && !dejaChoisi" class="aide derogation">
          Le système propose une offre plus chère que la moins chère (livraison ou
          paiement plus avantageux) : son choix entraînera une dérogation validée
          par la DG.
        </p>

        <p v-if="offreChoisie" class="aide">
          Offre sélectionnée : <strong>{{ offreChoisie.fournisseur_nom }}</strong> —
          {{ formatMontant(offreChoisie.montant_total) }}, livraison
          {{ offreChoisie.delai_livraison_jours }} j, paiement
          {{ offreChoisie.delai_paiement_jours }} j.
        </p>
      </section>

      <section v-if="dejaChoisi" class="carte succes-bande">
        <h2>Décision enregistrée</h2>
        <p>
          <strong>{{ offreChoisie?.fournisseur_nom ?? 'Fournisseur' }}</strong> a été
          retenu.
          <template v-if="comparaison.derogation">
            Il s'agit d'une <strong>dérogation</strong> (offre non la moins chère) :
            la Direction générale validera aussi.
          </template>
        </p>
        <p v-if="comparaison.commentaire_choix" class="aide">
          Commentaire : {{ comparaison.commentaire_choix }}
        </p>

        <RouterLink
          :to="{ name: 'ValidationChaine', params: { id: idDemande } }"
          class="bouton lien-validation"
        >
          Lancer la chaîne de validation →
        </RouterLink>
      </section>

      <section v-else class="carte">
        <div class="section-titre">
          <h2>Retenir un fournisseur</h2>
        </div>

        <p v-if="estDerogation" class="alerte">
          <strong>Dérogation</strong>
          <span>
            L'offre choisie n'est pas la moins chère ; la Direction générale devra
            valider ce choix.
          </span>
        </p>

        <form class="formulaire" @submit.prevent="enregistrer">
          <label class="champ">
            <span>Commentaire pour la Direction générale (facultatif)</span>
            <textarea
              v-model="commentaire"
              rows="3"
              maxlength="1000"
              placeholder="Justification du choix, délai critique, garantie…"
              :disabled="envoi"
            />
          </label>

          <footer class="actions">
            <p class="note">
              Le montant retenu conduira à l'émission du bon de commande.
            </p>
            <button type="submit" class="bouton" :disabled="envoi || choix === null">
              {{ envoi ? 'Enregistrement…' : 'Confirmer le choix' }}
            </button>
          </footer>
        </form>
      </section>
    </template>
  </main>
</template>

<style scoped>
.page {
  width: min(1100px, calc(100% - 2rem));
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

.intro,
.aide,
.note {
  color: #536862;
  line-height: 1.6;
}

.intro {
  max-width: 72ch;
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
  color: #536862;
  font-size: 0.9rem;
}

.section-titre h2 {
  color: #132b25;
}

.alerte {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  background: #fff1f0;
  border: 1px solid #f5c2c0;
  border-radius: 12px;
  padding: 1rem 1.25rem;
  margin-bottom: 1rem;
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

.derogation {
  margin-top: 1rem;
  color: #8a5a00;
}

.formulaire {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.champ {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  font-size: 0.9rem;
  color: #132b25;
}

.champ textarea {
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
}

.note {
  font-size: 0.85rem;
  margin: 0;
}

.bouton {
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

.lien-validation {
  margin-top: 1rem;
}

.chargement {
  color: #536862;
}
</style>
