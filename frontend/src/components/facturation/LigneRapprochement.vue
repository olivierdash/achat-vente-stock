<template>
  <tr class="ligne-facture">
    <td class="cellule-Saisie">
      <select 
        v-model="localLigne.id_br_ligne" 
        @change="mettreAJourDetails"
        class="select-erp"
        required
      >
        <option value="" disabled>-- Choisir une ligne de réception --</option>
        <option 
          v-for="br in receptionsDisponibles" 
          :key="br.id_br_ligne" 
          :value="br.id_br_ligne"
        >
          [BR #{{ br.id_br }}] {{ br.produit_nom }} (Reste : {{ br.quantite_facturable }} {{ br.unite }})
        </option>
      </select>
    </td>

    <td class="cellule-saisie">
      <div class="groupe-input">
        <input 
          type="number" 
          v-model="localLigne.prix_unitaire" 
          @input="emettreChangement"
          class="input-erp align-droite" 
          placeholder="0.00"
          min="0"
          step="0.01"
          required
        />
        <span class="suffixe-devise">Ar</span>
      </div>
      <small v-if="detailsBr && detailsBr.prix_bc" class="libelle-aide">
        Prix BC : <span class="badge-code">{{ detailsBr.prix_bc }} Ar</span>
      </small>
    </td>

    <td class="cellule-saisie">
      <div class="groupe-input">
        <input 
          type="number" 
          v-model="localLigne.quantite_facturee" 
          @input="emettreChangement"
          class="input-erp align-centre" 
          placeholder="Quantité"
          min="0.001"
          step="0.001"
          required
        />
        <span v-if="detailsBr" class="suffixe-devise">{{ detailsBr.unite }}</span>
      </div>
    </td>

    <td class="cellule-total align-droite">
      {{ calculerSousTotal }} Ar
    </td>

    <td class="cellule-action align-centre">
      <button type="button" class="bouton-supprimer" @click="$emit('supprimer')">
        🗑️
      </button>
    </td>
  </tr>
</template>

<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
  modelValue: { type: Object, required: true },
  receptionsDisponibles: { type: Array, default: () => [] }
});

const emit = defineEmits(['update:modelValue', 'supprimer']);

const localLigne = ref({ ...props.modelValue });
const detailsBr = ref(null);

const calculerSousTotal = computed(() => {
  const qte = parseFloat(localLigne.value.quantite_facturee) || 0;
  const pu = parseFloat(localLigne.value.prix_unitaire) || 0;
  return (qte * pu).toLocaleString('fr-FR', { minimumFractionDigits: 2 });
});

const mettreAJourDetails = () => {
  const cible = props.receptionsDisponibles.find(
    (reception) => Number(reception.id_br_ligne) === Number(localLigne.value.id_br_ligne)
  );
  if (cible) {
    detailsBr.value = cible;
    localLigne.value.prix_unitaire = cible.prix_bc;
    localLigne.value.quantite_facturee = cible.quantite_facturable;
  } else {
    detailsBr.value = null;
  }
  emettreChangement();
};

const emettreChangement = () => {
  emit('update:modelValue', { ...localLigne.value });
};

watch(() => props.modelValue, (newVal) => {
  localLigne.value = { ...newVal };
}, { deep: true });
</script>

<style scoped>
.ligne-facture:hover {
  background-color: #fafafa;
}
.cellule-saisie, .cellule-total, .cellule-action {
  padding: 12px;
  border-bottom: 1px solid #e0e0e0;
}
.select-erp, .input-erp {
  width: 100%;
  padding: 6px 10px;
  border: 1px solid #cccccc;
  border-radius: 4px;
  box-sizing: border-box;
}
.groupe-input {
  display: flex;
  border: 1px solid #cccccc;
  border-radius: 4px;
  overflow: hidden;
}
.groupe-input .input-erp {
  border: none;
  flex: 1;
}
.suffixe-devise {
  background: #f0f0f0;
  padding: 6px 12px;
  border-left: 1px solid #cccccc;
  font-weight: bold;
  color: #555555;
}
.align-droite { text-align: right; font-family: monospace; }
.align-centre { text-align: center; }
.cellule-total { font-weight: bold; color: #111111; }
.badge-code { background: #e8e8e9; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
.libelle-aide { font-size: 11px; color: #777777; }
.bouton-supprimer {
  background: transparent;
  border: 1px solid #ffc107;
  border-radius: 50%;
  width: 30px;
  height: 30px;
  cursor: pointer;
  transition: all 0.2s;
}
.bouton-supprimer:hover {
  background: #dc3545;
  border-color: #dc3545;
}
</style>
