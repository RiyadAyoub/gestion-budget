/** Palette et police de l'application */
export default {
  // Fichiers où Tailwind cherche les classes utilisées
  content: ["./index.html", "./src/**/*.{vue,js}"],
  theme: {
    extend: {
      fontFamily: {
        sans: ['"IBM Plex Sans"', "system-ui", "sans-serif"],
      },
      colors: {
        fond: "#151617",
        surface: "#1e2022",
        filet: "#303336",
        champ: "#737981",
        texte: "#e9e7e4",
        doux: "#a7abb1",
        accent: { DEFAULT: "#9cc0e0", fort: "#b6d2ea" },
        encre: "#111a22",
        revenu: "#72c495",
        depense: "#ec8f78",
        epargne: "#b4a5e3",
      },
    },
  },
};
