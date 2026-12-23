<script setup lang="ts">
import { onMounted, ref, computed } from 'vue'
import { useRoute } from 'vue-router'
import ChaineValidation from '@/components/demande/ChaineValidation.vue'
import { obtenirDemande, lancerValidation, type DemandeAchat } from '@/api/demande'
import { ErreurApi } from '@/api/http'
import { formatMontant } from '@/utils/format'

const route = useRoute()
const idDemande = Number(route.params.id)

const demande = ref<DemandeAchat | null>(null)
const etapes = ref<import('@/api/demande').EtapeValidation[]>([])
const chargement = ref(true)
const envoi = ref(false)
const erreur = ref('')
const message = ref('')

const peutLancer = computed(() =>
  demande.value?.statut === 'EN_COMPARAISON' &&
  demande.value?.id_proforma_choisi !== null &&
  !dejaValidee.value
)

const dejaValidee = computed(() =>
  ['EN_VALIDATION', 'VALIDEE', 'REJETEE'].includes(demande.value?.statut ?? '')
)

const montantChoisi = computed(() => {
  if (!demande.value || !demande.value.id_proforma_choisi) return '0'
  // Le montant total n'est pas dans DemandeAchat, on le laisse vide
  // ou on pourrait le calculer depuis les proformas
  return ''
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
    const detail = await obtenirDemande(idDemande)
    demande.value = detail

    // Récupérer les étapes de validation si elles existent
    if (detail.id_proforma_choisi && ['EN_VALIDATION', 'VALIDEE', 'REJETEE'].includes(detail.statut ?? '')) {
      // Pour l'instant, on simule car l'API ne renvoie pas encore les étapes dans detail()
      // Dans une version complète, on appellerait un endpoint dédié
    }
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

async function lancer(): Promise<void> {
  if (envoi.value || !peutLancer.value) return

  erreur.value = ''
  message.value = ''
  envoi.value = true

  try {
    const resultat = await lancerValidation(idDemande)
    demande.value = resultat
    message.value = 'La chaîne de validation a été lancée. Le premier validateur a été notifié.'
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
      <RouterLink :to="{ name: 'ComparaisonFournisseurs', params: { id: idDemande } }" class="retour">
        ← Comparaison
      </RouterLink>
      <p class="surtitre">Module Demande</p>
      <h1>Lancer la validation</h1>
      <p v-if="demande" class="intro">
        Demande <strong>{{ demande.reference }}</strong> — priorité
        <strong>{{ demande.priorite }}</strong>. Le fournisseur a été choisi,
        la chaîne de validation peut être déclenchée.
      </p>
    </header>

    <div v-if="erreur" class="alerte" role="alert">
      <strong>Action impossible</strong>
      <span>{{ erreur }}</span>
    </div>

    <div v-if="message" class="succes-bande" role="status">{{ message }}</div>

    <div v-if="chargement" class="carte chargement">Chargement…</div>

    <template v-else-if="demande">
      <section class="carte" v-if="peutLancer">
        <div class="section-titre">
          <h2>Prêt pour la validation</h2>
        </div>
        <p class="aide">
          Le proforma a été retenu. La validation va créer la chaîne d'étapes
          selon les règles métier (montant, dérogation, hiérarchie) et notifier
          le premier validateur.
        </p>

        <form class="formulaire" @submit.prevent="lancer">
          <footer class="actions">
            <p class="note">
              Cette action est irréversible. La demande passera au statut
              <strong>EN_VALIDATION</strong> et la chaîne ne pourra plus être modifiée.
            </p>
            <button type="submit" class="bouton" :disabled="envoi">
              {{ envoi ? 'Lancement…' : 'Lancer la validation' }}
            </button>
          </footer>
        </form>
      </section>

      <section class="carte" v-else-if="dejaValidee">
        <h2>Validation en cours ou terminée</h2>
        <p class="aide">
          Statut actuel : <strong>{{ demande.statut }}</strong>.
          <template v-if="demande.statut === 'EN_VALIDATION'">
            La demande suit son circuit de validation.
          </template>
          <template v-if="demande.statut === 'VALIDEE'">
            La demande a été validée
            <span v-if="demande.derogation" class="derogation"> avec dérogation</span>.
          </template>
          <template v-if="demande.statut === 'REJETEE'">
            La demande a été rejetée.
          </template>
        </p>

        <ChaineValidation
          v-if="etapes.length > 0"
          :etapes="etapes"
          :montant="montantChoisi"
          :derogation="demande.derogation"
          :priorite="demande.priorite"
          :reference="demande.reference"
        />

        <p v-if="etapes.length === 0" class="aide">
          Le détail des étapes n'est pas disponible dans cette vue.
        </p>
      </section>

      <section v-else class="carte">
        <h2>Action non disponible</h2>
        <p class="aide">
          La demande doit être au statut <strong>EN_COMPARAISON</strong> avec un
          proforma choisi pour pouvoir lancer la validation.
        </p>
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
  color: #8a5a00;
}

.formulaire {
  display: flex;
  flex-direction: column;
  gap: 1rem;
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
  cursor: pointer;
}

.bouton:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.chargement {
  color: #536862;
}
</style>