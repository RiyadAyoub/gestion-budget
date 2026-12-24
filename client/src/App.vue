<script setup>
import { ref, computed, watch, onMounted } from "vue";
import ConfirmationSuppression from "./components/ConfirmationSuppression.vue";
import GraphiqueDepenses from "./components/GraphiqueDepenses.vue";
import { montantEuros, dateCourte, moisLong } from "./format.js";

const transactions = ref([]);
const categories = ref([]);

// Formulaire
const montant = ref("");
const typeSelectionne = ref("Depense");
const categorieId = ref("");
// Date du jour à l'heure locale (toISOString() donnerait la date UTC)
const maintenant = new Date();
const aujourdhui = [
  maintenant.getFullYear(),
  String(maintenant.getMonth() + 1).padStart(2, "0"),
  String(maintenant.getDate()).padStart(2, "0"),
].join("-");

const dateTransaction = ref(aujourdhui);
const description = ref("");

// Mois sélectionné
const moisActuel = ref(aujourdhui.slice(0, 7));

// Envoi en cours : évite les doublons au double clic
const envoiEnCours = ref(false);

// Une catégorie appartient à un seul type : on la vide si le type change
watch(typeSelectionne, () => {
  categorieId.value = "";
});

// Charger les données
const fetchData = async () => {
  try {
    const resCat = await fetch("http://localhost:8000/categories.php");
    categories.value = await resCat.json();

    const resTrans = await fetch("http://localhost:8000/transactions.php");
    transactions.value = await resTrans.json();
  } catch (err) {
    console.error("Erreur lors du chargement des données :", err);
  }
};

onMounted(() => {
  fetchData();
});

const categoriesFiltrees = computed(() => {
  return categories.value.filter((c) => c.type === typeSelectionne.value);
});

const transactionsFiltrees = computed(() => {
  return transactions.value.filter((t) =>
    t.date_transaction.startsWith(moisActuel.value),
  );
});

const totalRevenus = computed(() => {
  return transactionsFiltrees.value
    .filter((t) => t.categorie_type === "Revenu")
    .reduce((acc, t) => acc + parseFloat(t.montant), 0);
});

const totalDepenses = computed(() => {
  return transactionsFiltrees.value
    .filter((t) => t.categorie_type === "Depense")
    .reduce((acc, t) => acc + parseFloat(t.montant), 0);
});

const totalEpargne = computed(() => {
  return transactionsFiltrees.value
    .filter((t) => t.categorie_type === "Epargne")
    .reduce((acc, t) => acc + parseFloat(t.montant), 0);
});

const soldeRestant = computed(() => {
  return totalRevenus.value - totalDepenses.value - totalEpargne.value;
});

const ajouterTransaction = async () => {
  if (envoiEnCours.value) return;

  if (montant.value === "" || !categorieId.value || !dateTransaction.value) {
    alert("Veuillez remplir les champs obligatoires.");
    return;
  }

  const valeur = Number(montant.value);
  if (!(valeur >= 0.01 && valeur <= 99999999.99)) {
    alert("Le montant doit être compris entre 0,01 et 99 999 999,99 €.");
    return;
  }

  const nouvelleTrans = {
    montant: parseFloat(montant.value),
    date_transaction: dateTransaction.value,
    description: description.value,
    categorie_id: parseInt(categorieId.value),
  };

  envoiEnCours.value = true;
  try {
    const res = await fetch("http://localhost:8000/transactions.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(nouvelleTrans),
    });
    const data = await res.json();
    if (data.success) {
      montant.value = "";
      description.value = "";
      await fetchData();
    } else {
      alert("Erreur serveur : " + data.error);
    }
  } catch (err) {
    console.error("Erreur réseau :", err);
    alert("L'opération n'a pas pu être enregistrée.");
  } finally {
    envoiEnCours.value = false;
  }
};

// Supprimer une transaction, après confirmation
const aSupprimer = ref(null);

const supprimerTransaction = async (confirme) => {
  const { id } = aSupprimer.value;
  aSupprimer.value = null;
  if (!confirme) return;

  try {
    const res = await fetch(`http://localhost:8000/transactions.php?id=${id}`, {
      method: "DELETE",
    });
    const data = await res.json();
    if (data.success) {
      fetchData();
    } else {
      alert("Erreur lors de la suppression : " + data.error);
    }
  } catch (err) {
    console.error("Erreur réseau :", err);
    alert("L'opération n'a pas pu être supprimée.");
  }
};
</script>

<template>
  <div class="min-h-screen px-3 py-6 sm:px-6 sm:py-10">
    <div class="max-w-5xl mx-auto">
      <header
        class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-filet"
      >
        <h1 class="text-xl font-semibold">Budget</h1>
        <label class="flex items-center gap-2 text-sm text-doux">
          Mois
          <input
            type="month"
            v-model="moisActuel"
            class="bg-surface border border-champ rounded px-2 py-1 text-base text-texte cursor-pointer"
          />
        </label>
      </header>

      <section class="py-6 border-b border-filet">
        <h2 class="text-sm text-doux">Solde du mois</h2>
        <p
          data-test="solde"
          class="text-[2.5rem] leading-tight font-semibold break-words"
        >
          {{ montantEuros(soldeRestant) }}
        </p>
        <dl class="mt-3 flex flex-wrap gap-x-10 gap-y-2">
          <div>
            <dt class="text-sm text-doux">Revenus</dt>
            <dd class="text-xl font-medium text-revenu">
              +{{ montantEuros(totalRevenus) }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-doux">Dépenses</dt>
            <dd class="text-xl font-medium text-depense">
              −{{ montantEuros(totalDepenses) }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-doux">Épargne</dt>
            <dd class="text-xl font-medium text-epargne">
              {{ montantEuros(totalEpargne) }}
            </dd>
          </div>
        </dl>
      </section>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-10 pt-6">
        <section class="h-fit space-y-3">
          <h2 class="text-xl font-semibold">Nouvelle opération</h2>

          <label class="block text-sm text-doux">
            Type
            <select v-model="typeSelectionne" class="w-full mt-1 bg-surface border border-champ rounded p-2 text-base text-texte placeholder:text-doux">
              <option value="Revenu">Revenu</option>
              <option value="Depense">Dépense</option>
              <option value="Epargne">Épargne</option>
            </select>
          </label>

          <label class="block text-sm text-doux">
            Catégorie
            <select v-model="categorieId" class="w-full mt-1 bg-surface border border-champ rounded p-2 text-base text-texte placeholder:text-doux">
              <option disabled value="">Sélectionner une catégorie</option>
              <option
                v-for="cat in categoriesFiltrees"
                :key="cat.id"
                :value="cat.id"
              >
                {{ cat.nom }}
              </option>
            </select>
          </label>

          <label class="block text-sm text-doux">
            Montant (€)
            <input
              type="number"
              step="0.01"
              v-model="montant"
              placeholder="0,00"
              class="w-full mt-1 bg-surface border border-champ rounded p-2 text-base text-texte placeholder:text-doux"
            />
          </label>

          <label class="block text-sm text-doux">
            Date
            <input type="date" v-model="dateTransaction" class="w-full mt-1 bg-surface border border-champ rounded p-2 text-base text-texte placeholder:text-doux" />
          </label>

          <label class="block text-sm text-doux">
            Description (facultative)
            <input
              type="text"
              v-model="description"
              placeholder="Ex. : courses de la semaine"
              class="w-full mt-1 bg-surface border border-champ rounded p-2 text-base text-texte placeholder:text-doux"
            />
          </label>

          <button
            @click="ajouterTransaction"
            :disabled="envoiEnCours"
            class="w-full bg-accent hover:bg-accent-fort disabled:opacity-50 text-encre font-semibold py-3 rounded"
          >
            Enregistrer
          </button>
        </section>

        <div class="lg:col-span-2 space-y-10 min-w-0">
          <GraphiqueDepenses :transactions="transactionsFiltrees" />

          <section>
            <h2 class="text-xl font-semibold pb-2 border-b border-filet">
              Opérations
              <span class="text-base font-normal text-doux">
                {{ moisActuel ? moisLong(moisActuel) : "Tous les mois" }}
              </span>
            </h2>

            <p
              v-if="transactionsFiltrees.length === 0"
              class="py-10 text-center text-doux"
            >
              Aucune opération enregistrée pour ce mois.
            </p>

            <ul v-else class="max-h-[30rem] overflow-y-auto divide-y divide-filet">
              <li
                v-for="t in transactionsFiltrees"
                :key="t.id"
                class="group grid grid-cols-[minmax(0,1fr)_auto_auto] sm:grid-cols-[4rem_minmax(0,1fr)_auto_auto] items-start content-start gap-x-3 py-3"
              >
                <span
                  data-test="categorie"
                  class="col-start-1 row-start-1 sm:col-start-2 font-medium break-words"
                >
                  {{ t.categorie_nom }}
                </span>
                <span
                  class="col-start-1 row-start-2 sm:row-start-1 text-sm leading-6 text-doux whitespace-nowrap"
                >
                  {{ dateCourte(t.date_transaction, !moisActuel) }}
                </span>
                <p
                  v-if="t.description"
                  class="col-start-1 row-start-3 sm:col-start-2 sm:row-start-2 text-sm text-doux break-words"
                >
                  {{ t.description }}
                </p>
                <span
                  data-test="montant"
                  class="col-start-2 row-start-1 sm:col-start-3 font-medium text-right whitespace-nowrap"
                  :class="{
                    'text-revenu': t.categorie_type === 'Revenu',
                    'text-depense': t.categorie_type === 'Depense',
                    'text-epargne': t.categorie_type === 'Epargne',
                  }"
                >
                  {{ t.categorie_type === "Revenu" ? "+" : "−"
                  }}{{ montantEuros(t.montant) }}
                </span>
                <button
                  @click="aSupprimer = t"
                  class="col-start-3 row-start-1 sm:col-start-4 -mt-2 p-2 rounded text-doux hover:text-depense hover:bg-surface"
                  title="Supprimer"
                  aria-label="Supprimer"
                >
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-5 w-5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    aria-hidden="true"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1.5"
                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                    />
                  </svg>
                </button>
              </li>
            </ul>
          </section>
        </div>
      </div>
    </div>

    <ConfirmationSuppression
      v-if="aSupprimer"
      :operation="aSupprimer"
      @fermer="supprimerTransaction"
    />
  </div>
</template>
