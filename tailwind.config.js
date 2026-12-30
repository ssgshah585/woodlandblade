/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./app/Views/**/*.php",
    "./resources/js/**/*.js",
    "./public/assets/js/**/*.js"
  ],
  theme: {
    extend: {
      colors: {
        obsidian: "#0C0E0D",
        graphite: "#171A18",
        charcoal: "#1F2421",
        forest: {
          DEFAULT: "#183A2C",
          dark: "#10281E",
          light: "#22503D"
        },
        gold: {
          DEFAULT: "#C4A46A",
          light: "#D8BE8A",
          dark: "#9D7F49"
        },
        champagne: "#F2EDE4",
        silver: "#AAB2B4"
      },
      fontFamily: {
        serif: ['"Cormorant Garamond"', "Georgia", '"Times New Roman"', "serif"],
        sans: ['"Plus Jakarta Sans"', "system-ui", "-apple-system", '"Segoe UI"', "Roboto", "sans-serif"]
      },
      boxShadow: {
        luxury: "0 20px 60px -15px rgba(0, 0, 0, 0.75)",
        goldGlow: "0 0 30px -8px rgba(196, 164, 106, 0.25)"
      }
    }
  },
  plugins: []
};

