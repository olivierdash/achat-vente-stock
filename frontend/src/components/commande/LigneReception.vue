<script setup lang="ts">
import type { LivraisonLigne, SaisieReception } from '@/api/commande'
import RepartitionQuantites from './RepartitionQuantites.vue'

const props = defineProps<{ ligne: LivraisonLigne; modelValue: SaisieReception }>()
const emit = defineEmits<{ (e: 'update:modelValue', v: SaisieReception): void }>()

function maj(champ: keyof SaisieReception, valeur: string) {
  emit('update:modelValue', { ...props.modelValue, [champ]: valeur })
}

const champs: { cle: keyof SaisieReception; libelle: string }[] = [
  { cle: 'quantite_recue', libelle: 'Reçue (comptée)' },
  { cle: 'quantite_acceptee', libelle: 'Acceptée' },
  { cle: 'quantite_quarantaine', libelle: 'Quarantaine' },
  { cle: 'quantite_refusee_qualite', libelle: 'Refusée (qualité)' },
  { cle: 'quantite_refusee_surplus', libelle: 'Refusée (surplus)' },
]
</script>

<template>
  <div class="border p-3 mb-3">
    <p class="font-semibold">
      {{ ligne.produit_nom }}
      <span class="font-normal text-gray-600">: annoncé {{ ligne.quantite_annoncee }} {{ ligne.unite }}</span>
    </p>

    <div class="grid grid-cols-5 gap-2 my-2">
      <label v-for="c in champs" :key="c.cle" class="text-sm">
        <span class="block mb-1">{{ c.libelle }}</span>
        <input
          :value="modelValue[c.cle]"
          type="text"
          inputmode="decimal"
          class="border p-1 w-full text-right"
          @input="maj(c.cle, ($event.target as HTMLInputElement).value)"
        />
      </label>
    </div>

    <label class="text-sm block mb-2">
      <span class="mr-2">Date de péremption (si périssable)</span>
      <input
        :value="modelValue.date_peremption"
        type="date"
        class="border p-1"
        @input="maj('date_peremption', ($event.target as HTMLInputElement).value)"
      />
    </label>

    <RepartitionQuantites :saisie="modelValue" :unite="ligne.unite" />
  </div>
</template>