<script setup>
import { computed } from "vue";
import { montantEuros, pourcentage } from "../format.js";

// Les opérations du mois sélectionné
const props = defineProps({ transactions: { type: Array, required: true } });

// Total des dépenses par catégorie, de la plus grande à la plus petite
const barres = computed(() => {
  const totaux = new Map();
  for (const t of props.transactions) {
    if (t.categorie_type !== "Depense") continue;
    const barre = totaux.get(t.categorie_id) ?? {
      id: t.categorie_id,
      nom: t.categorie_nom,
      centimes: 0,
    };
    // Addition en centimes pour éviter les erreurs d'arrondi
    barre.centimes += Math.round(parseFloat(t.montant) * 100);
    totaux.set(t.categorie_id, barre);
  }
  return [...totaux.values()].sort(
    (a, b) => b.centimes - a.centimes || a.nom.localeCompare(b.nom),
  );
});

// Total des dépenses du mois, pour la part de chaque catégorie
const total = computed(() =>
  barres.value.reduce((somme, barre) => somme + barre.centimes, 0),
);

// La plus grande dépense occupe toute la largeur
const largeur = (barre) => `${(barre.centimes / barres.value[0].centimes) * 100}%`;
</script>

<template>
  <section data-test="graphique">
    <h2 class="text-xl font-semibold pb-2 border-b border-filet">
      Dépenses par catégorie
    </h2>

    <p v-if="barres.length === 0" class="py-10 text-center text-doux">
      Aucune dépense pour ce mois.
    </p>

    <ul v-else class="pt-3 space-y-3">
      <li v-for="barre in barres" :key="barre.id" class="space-y-1">
        <div class="flex justify-between items-baseline gap-3 text-sm">
          <span class="min-w-0 break-words">{{ barre.nom }}</span>
          <span class="font-medium whitespace-nowrap">
            {{ montantEuros(barre.centimes / 100) }}
            <span class="inline-block min-w-[3.5rem] text-right font-normal text-doux">
              {{ pourcentage(barre.centimes / total) }}
            </span>
          </span>
        </div>
        <div class="h-2 bg-surface" aria-hidden="true">
          <div
            class="h-full min-w-[2px] bg-depense"
            :style="{ width: largeur(barre) }"
          ></div>
        </div>
      </li>
    </ul>
  </section>
</template>
