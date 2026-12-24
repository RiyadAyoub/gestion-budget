<script setup>
import { ref, onMounted } from "vue";
import { montantEuros } from "../format.js";

defineProps({ operation: { type: Object, required: true } });
const emit = defineEmits(["fermer"]);

const boite = ref(null);

// showModal() : fond bloqué, focus gardé dans la fenêtre, fermeture avec Échap
onMounted(() => boite.value.showModal());

// Échap laisse returnValue vide : rien n'est supprimé
const fermer = () => emit("fermer", boite.value.returnValue === "supprimer");
</script>

<template>
  <dialog
    ref="boite"
    aria-labelledby="titre-confirmation"
    class="m-auto w-[calc(100%-1.5rem)] max-w-sm bg-surface text-texte border border-champ rounded p-6 backdrop:bg-black/70"
    @close="fermer"
  >
    <form method="dialog" class="space-y-6">
      <h2 id="titre-confirmation" class="text-xl font-semibold">
        Supprimer cette opération ?
      </h2>

      <div class="flex justify-between gap-3 py-3 border-y border-filet">
        <span class="min-w-0 break-words">{{ operation.categorie_nom }}</span>
        <span
          class="font-medium whitespace-nowrap"
          :class="{
            'text-revenu': operation.categorie_type === 'Revenu',
            'text-depense': operation.categorie_type === 'Depense',
            'text-epargne': operation.categorie_type === 'Epargne',
          }"
        >
          {{ operation.categorie_type === "Revenu" ? "+" : "−"
          }}{{ montantEuros(operation.montant) }}
        </span>
      </div>

      <div class="flex justify-end gap-3">
        <button
          value="annuler"
          autofocus
          class="px-3 py-2 rounded border border-champ hover:bg-fond font-medium"
        >
          Annuler
        </button>
        <button
          value="supprimer"
          class="px-3 py-2 rounded bg-depense hover:brightness-110 text-encre font-semibold"
        >
          Supprimer
        </button>
      </div>
    </form>
  </dialog>
</template>
