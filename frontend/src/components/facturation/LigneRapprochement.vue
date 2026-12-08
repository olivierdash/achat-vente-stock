<template>
  <tr>
    <td>
      <select
        class="form-select"
        :value="modelValue.id_br_ligne"
        required
        @change="selectionnerReception"
      >
        <option value="">-- Choisir une réception --</option>
        <option
          v-for="reception in receptionsDisponibles"
          :key="reception.id_br_ligne"
          :value="reception.id_br_ligne"
        >
          BR ligne #{{ reception.id_br_ligne }} — {{ reception.produit_nom }}
          ({{ reception.quantite_facturable }} {{ reception.unite }})
        </option>
      </select>
    </td>
    <td>
      <input
        class="form-control text-end"
        type="number"
        min="0.01"
        step="0.01"
        required
        :value="modelValue.prix_unitaire"
        @input="modifier('prix_unitaire', $event.target.value)"
      />
    </td>
    <td>
      <input
        class="form-control text-end"
        type="number"
        min="0.001"
        step="0.001"
        required
        :max="receptionSelectionnee?.quantite_facturable"
        :value="modelValue.quantite_facturee"
        @input="modifier('quantite_facturee', $event.target.value)"
      />
    </td>
    <td class="text-end">
      {{ (Number(modelValue.quantite_facturee || 0) * Number(modelValue.prix_unitaire || 0)).toLocaleString() }} Ar
    </td>
    <td class="text-center">
      <button
        type="button"
        class="btn btn-sm btn-outline-danger"
        aria-label="Supprimer cette ligne"
        @click="$emit('supprimer')"
      >
        ×
      </button>
    </td>
  </tr>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  modelValue: { type: Object, required: true },
  receptionsDisponibles: { type: Array, default: () => [] }
});

const emit = defineEmits(['update:modelValue', 'supprimer']);

const receptionSelectionnee = computed(() =>
  props.receptionsDisponibles.find(
    reception => String(reception.id_br_ligne) === String(props.modelValue.id_br_ligne)
  )
);

function modifier(champ, valeur) {
  emit('update:modelValue', { ...props.modelValue, [champ]: valeur });
}

function selectionnerReception(event) {
  const id = event.target.value;
  const reception = props.receptionsDisponibles.find(item => String(item.id_br_ligne) === id);

  emit('update:modelValue', {
    ...props.modelValue,
    id_br_ligne: id,
    prix_unitaire: reception?.prix_bc ?? props.modelValue.prix_unitaire
  });
}
</script>