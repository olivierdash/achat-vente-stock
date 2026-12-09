<template>
  <tr class="align-middle bg-white row-ligne">
    <!-- Sélection de la ligne de réception -->
    <td class="p-3">
      <select 
        v-model="localLigne.id_br_ligne" 
        @change="mettreAJourDetails"
        class="form-select border-subtle"
        required
      >
        <option value="" disabled>-- Choisir une ligne de réception --</option>
        <option 
          v-for="br in receptionsDisponibles" 
          :key="br.id_br_ligne" 
          :value="br.id_br_ligne"
        >
          [BR #{{ br.id_br }}] {{ br.produit_nom }} (Reste à facturer : {{ br.quantite_facturable }} {{ br.unite }})
        </option>
      </select>
    </td>

    <!-- Prix unitaire -->
    <td class="p-3">
      <div class="input-group-custom">
        <input 
          type="number" 
          v-model="localLigne.prix_unitaire" 
          @input="emettreChangement"
          class="input-custom text-end font-mono" 
          placeholder="0.00"
          min="0"
          step="0.01"
          required
        />
        <span class="group-addon">Ar</span>
      </div>
      <small v-if="detailsBr && detailsBr.prix_bc" class="d-block mt-1 hint-text">
        Prix BC : <span class="badge-mono">{{ detailsBr.prix_bc }} Ar</span>
      </small>
    </td>

    <!-- Quantité -->
    <td class="p-3">
      <div class="input-group-custom">
        <input 
          type="number" 
          v-model="localLigne.quantite_facturee" 
          @input="emettreChangement"
          class="input-custom text-center font-mono" 
          placeholder="Quantité"
          min="0.001"
          step="0.001"
          required
        />
        <span v-if="detailsBr" class="group-addon text-muted font-mono small">{{ detailsBr.unite }}</span>
      </div>
    </td>

    <!-- Sous-total -->
    <td class="p-3 text-end fw-bold font-mono text-dark bg-subtle fs-6">
      {{ calculerSousTotal }} Ar
    </td>

    <!-- Action -->
    <td class="p-3 text-center">
      <button type="button" class="btn-delete" @click="$emit('supprimer')">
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
/* Injection dynamique des styles ERP de l'application */
@import url('https://jsdelivr.net');

.row-ligne {
  transition: all 0.2s ease;
  border-bottom: 1px solid #f0f0f0;
}
.row-ligne:hover {
  background-color: #fafafa !important;
}
.border-subtle {
  border: 1px solid #dee2e6;
  border-radius: 6px;
}
.input-group-custom {
  display: flex;
  align-items: center;
  border: 1px solid #dee2e6;
  border-radius: 6px;
  overflow: hidden;
  background: #fff;
}
.input-custom {
  flex: 1;
  border: none;
  padding: 0.375rem 0.75rem;
  outline: none;
}
.group-addon {
  background-color: #f8f9fa;
  padding: 0.375rem 0.75rem;
  border-left: 1px solid #dee2e6;
  font-weight: 600;
  color: #6c757d;
}
.font-mono {
  font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}
.badge-mono {
  background: #e9ecef;
  color: #495057;
  padding: 2px 6px;
  border-radius: 4px;
  font-family: monospace;
}
.hint-text {
  font-size: 0.75rem;
  color: #868e96;
}
.bg-subtle {
  background-color: #fdfdfd;
}
.btn-delete {
  background: transparent;
  border: 1px solid #ffc107;
  border-radius: 50%;
  width: 32px;
  height: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
}
.btn-delete:hover {
  background-color: #dc3545;
  border-color: #dc3545;
  transform: scale(1.1);
}
</style>
