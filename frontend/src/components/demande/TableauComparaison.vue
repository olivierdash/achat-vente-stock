<script setup lang="ts">
import type { OffreComparee } from '@/api/demande'
import { formatMontant } from '@/utils/format'

defineProps<{
  offres: OffreComparee[]
  choix: number | null
  ferme?: boolean
}>()

const emit = defineEmits<{
  selectionner: [idProforma: number]
}>()
</script>

<template>
  <div class="tableau-conteneur">
    <table class="tableau">
      <thead>
        <tr>
          <th>Choix</th>
          <th>Fournisseur</th>
          <th>Montant total</th>
          <th>Écart %</th>
          <th>Écart Ar</th>
          <th>Livraison</th>
          <th>Paiement</th>
          <th>Candidat</th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="offre in offres"
          :key="offre.id_proforma"
          :class="{ retenue: offre.id_proforma === choix }"
        >
          <td>
            <label class="radio">
              <input
                type="radio"
                name="proforma-choisi"
                :checked="offre.id_proforma === choix"
                :disabled="ferme"
                @change="emit('selectionner', offre.id_proforma)"
              />
              <span v-if="offre.retenue" class="badge-propose">Proposé</span>
            </label>
          </td>
          <td>
            <strong>{{ offre.fournisseur_nom }}</strong>
          </td>
          <td>{{ formatMontant(offre.montant_total) }}</td>
          <td>{{ offre.ecart_pct }} %</td>
          <td>{{ formatMontant(offre.ecart_montant) }}</td>
          <td>{{ offre.delai_livraison_jours }} j</td>
          <td>{{ offre.delai_paiement_jours }} j</td>
          <td>
            <span :class="['etiquette', offre.candidate ? 'oui' : 'non']">
              {{ offre.candidate ? 'Oui' : 'Non' }}
            </span>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.tableau-conteneur {
  overflow-x: auto;
}

.tableau {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.92rem;
}

.tableau th,
.tableau td {
  text-align: left;
  padding: 0.7rem 0.6rem;
  border-bottom: 1px solid #e8efec;
  white-space: nowrap;
}

.tableau th {
  color: #536862;
  font-size: 0.78rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

tbody tr.retenue {
  background: #eef8f3;
}

.radio {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  cursor: pointer;
}

.badge-propose {
  background: #2f6f5e;
  color: #ffffff;
  border-radius: 999px;
  padding: 0.15rem 0.5rem;
  font-size: 0.72rem;
  font-weight: 700;
}

.etiquette {
  display: inline-block;
  border-radius: 999px;
  padding: 0.15rem 0.55rem;
  font-size: 0.78rem;
  font-weight: 700;
}

.etiquette.oui {
  background: #e7f3ef;
  color: #225a47;
}

.etiquette.non {
  background: #fff1f0;
  color: #8b1f1a;
}
</style>
