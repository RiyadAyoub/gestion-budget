// Affichage au format français. Les valeurs et les calculs ne changent pas.
const euros = new Intl.NumberFormat("fr-FR", {
  style: "currency",
  currency: "EUR",
  signDisplay: "negative", // évite « -0,00 € »
});

export const montantEuros = (valeur) =>
  euros.format(Number(valeur)).replace("-", "−");

// Part d'un total, à une décimale au plus
const pourcent = new Intl.NumberFormat("fr-FR", {
  style: "percent",
  maximumFractionDigits: 1,
});

export const pourcentage = (part) =>
  part < 0.001 ? "< 0,1 %" : pourcent.format(part);

// Dates reçues sous la forme AAAA-MM-JJ, lues en heure locale
const enDate = (texte) => {
  const [annee, mois, jour = 1] = texte.split("-").map(Number);
  return new Date(annee, mois - 1, jour);
};

export const dateCourte = (texte, avecAnnee = false) =>
  enDate(texte).toLocaleDateString("fr-FR", {
    day: "numeric",
    month: "short",
    year: avecAnnee ? "numeric" : undefined,
  });

export const moisLong = (texte) => {
  const libelle = enDate(texte).toLocaleDateString("fr-FR", {
    month: "long",
    year: "numeric",
  });
  return libelle.charAt(0).toUpperCase() + libelle.slice(1);
};
