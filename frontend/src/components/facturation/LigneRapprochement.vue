<template>
  <tr class="align-middle">
    <td>
      <select 
        v-model="localLigne.id_br_ligne" 
        @change="mettreAJourDetails"
        class="form-select"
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

    <td>
      <div class="input-group">
        <input 
          type="number" 
          v-model="localLigne.prix_unitaire" 
          @input="emettreChangement"
          class="form-control" 
          placeholder="0.00"
          min="0"
          step="0.01"
          required
        />
        <span class="input-group-text">Ar</span>
      </div>
      <small v-if="detailsBr && detailsBr.prix_bc" class="text-muted d-block mt-1">
        Prix négocié au BC : <strong>{{ detailsBr.prix_bc }} Ar</strong>
      </small>
    </td>

    <td>
      <input 
        type="number" 
        v-model="localLigne.quantite_facturee" 
        @input="emettreChangement"
        class="form-control" 
        placeholder="Quantité"
        min="0.001"
        step="0.001"
        required
      />
      <small v-if="detailsBr" class="text-muted d-block mt-1">
        Unité : {{ detailsBr.unite }}
      </small>
    </td>

    <td class="text-end fw-bold">
      {{ calculerSousTotal }} Ar
    </td>

    <td class="text-center">
      <button type="button" class="btn btn-outline-danger btn-sm" @click="$emit('supprimer')">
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
