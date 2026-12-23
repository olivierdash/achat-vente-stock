<script setup lang="ts">
import { computed } from 'vue'
import type { EtapeValidation } from '@/api/demande'
import { formatMontant } from '@/utils/format'

interface Props {
  etapes: EtapeValidation[]
  montant: string
  derogation: boolean
  priorite: 'NORMALE' | 'URGENTE'
  reference: string
}

const props = defineProps<Props>()

const etapesActive = computed(() => props.etapes.filter(e => e.decision === 'EN_ATTENTE'))

const terminee = computed(() =>
  props.etapes.length > 0 && props.etapes.every(e => e.decision !== 'EN_ATTENTE')
)

const derogationFinale = computed(() =>
  props.derogation && terminee.value && props.etapes.every(e => e.decision === 'VALIDEE')
)

function classesEtape(etape: typeof props.etapes[0]) {
  return {
    active: etape.decision === 'EN_ATTENTE',
    validee: etape.decision === 'VALIDEE',
    refusee: etape.decision === 'REFUSEE',
  }
}

function libelleDecision(decision: string): string {
  switch (decision) {
    case 'EN_ATTENTE':
      return 'En attente'
    case 'VALIDEE':
      return 'Validée'
    case 'REFUSEE':
      return 'Rejetée'
    default:
      return decision
  }
}

function formaterDate(date?: string | null): string {
  if (!date) return ''
  const d = new Date(date)
  return d.toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}
</script>

<template>
  <section class="carte">
    <div class="section-titre">
      <h2>Chaîne de validation</h2>
      <span>{{ etapes.length }} étape(s)</span>
    </div>

    <p class="aide">
      Montant retenu : <strong>{{ formatMontant(montant) }}</strong>
      <template v-if="derogation"> — <strong class="derogation">Dérogation</strong> (offre non la moins chère)</template>
      . Priorité <strong>{{ priorite }}</strong> : délai de réponse
      {{ priorite === 'URGENTE' ? '24h' : '120h' }} par validateur.
    </p>

    <ul class="chaine">
      <li v-for="(etape, index) in etapes" :key="etape.id_etape" :class="classesEtape(etape)">
        <div class="etape-header">
          <span class="ordre">Étape {{ etape.ordre }}</span>
          <span class="statut" :class="etape.decision.toLowerCase()">
            {{ libelleDecision(etape.decision) }}
          </span>
        </div>

        <div class="etape-cible">
          <span class="label">Cible :</span>
          <span class="cible">
            {{ etape.id_validateur_attendu ? etape.validateur_attendu?.nom : etape.role_attendu }}
            <template v-if="etape.id_validateur_attendu && etape.validateur_attendu">
              <span class="role-badge">({{ etape.validateur_attendu.role }})</span>
            </template>
          </span>
        </div>

        <div v-if="etape.decision !== 'EN_ATTENTE'" class="etape-decision">
          <span class="label">Décidé par :</span>
          <span>{{ etape.validateur_reel?.nom ?? '—' }}</span>
          <span class="date">{{ formaterDate(etape.date_decision) }}</span>
        </div>

        <div v-if="etape.commentaire" class="commentaire">{{ etape.commentaire }}</div>

        <div v-if="index < etapes.length - 1" class="fleche">▼</div>
      </li>
    </ul>

    <p v-if="etapesActive.length === 0 && etapes.some(e => e.decision === 'EN_ATTENTE')" class="aide attente">
      En attente de la décision de l'étape active…
    </p>

    <p v-if="terminee" class="succes">
      <strong>Validation terminée</strong> — La demande est
      <span v-if="derogationFinale" class="derogation">validée avec dérogation</span>
      <span v-else>validée</span>.
    </p>
  </section>
</template>

<style scoped>
.carte {
  background: #ffffff;
  border: 1px solid #dfe9e5;
  border-radius: 18px;
  box-shadow: 0 18px 45px rgb(19 43 37 / 7%);
  padding: clamp(1.25rem, 3vw, 2rem);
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
  margin: 0;
  font-size: 1.15rem;
}

.aide {
  color: #536862;
  line-height: 1.6;
  margin: 0 0 1rem;
}

.aide strong {
  color: #132b25;
}

.derogation {
  color: #8a5a00;
}

.chaine {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0;
}

.chaine li {
  position: relative;
  border-left: 3px solid #dfe9e5;
  padding-left: 1.5rem;
  padding-bottom: 1.5rem;
  margin-left: 0.5rem;
}

.chaine li:last-child {
  padding-bottom: 0;
}

.chaine li.active {
  border-left-color: #2f6f5e;
}

.chaine li.validee {
  border-left-color: #2f6f5e;
}

.chaine li.refusee {
  border-left-color: #c0392b;
}

.etape-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 0.5rem;
}

.ordre {
  font-weight: 700;
  color: #132b25;
  font-size: 0.95rem;
}

.statut {
  display: inline-block;
  border-radius: 999px;
  padding: 0.15rem 0.6rem;
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.statut.en_attente {
  background: #fff3e0;
  color: #e65100;
}

.statut.validee {
  background: #eef8f3;
  color: #225a47;
}

.statut.refusee {
  background: #fff1f0;
  color: #8b1f1a;
}

.etape-cible {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.35rem;
  color: #132b25;
}

.label {
  color: #536862;
  font-size: 0.85rem;
  min-width: 70px;
}

.cible {
  font-weight: 500;
}

.role-badge {
  color: #2f6f5e;
  font-size: 0.8rem;
  font-weight: 600;
  margin-left: 0.35rem;
}

.etape-decision {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.35rem;
  color: #536862;
  font-size: 0.85rem;
}

.etape-decision .label {
  min-width: 70px;
}

.date {
  margin-left: auto;
  color: #9aa8a3;
  font-size: 0.8rem;
}

.commentaire {
  background: #f8faf9;
  border: 1px solid #e8efec;
  border-radius: 8px;
  padding: 0.5rem 0.75rem;
  margin-top: 0.35rem;
  font-size: 0.85rem;
  color: #3d524c;
  font-style: italic;
}

.fleche {
  position: absolute;
  left: -0.55rem;
  top: 1.7rem;
  color: #dfe9e5;
  font-size: 1rem;
}

.chaine li.active .fleche {
  color: #2f6f5e;
}

.attente {
  margin-top: 1rem;
  color: #e65100;
  font-weight: 500;
}

.succes {
  margin-top: 1rem;
  color: #225a47;
  background: #eef8f3;
  border: 1px solid #c4e5d4;
  border-radius: 12px;
  padding: 1rem;
}
</style>