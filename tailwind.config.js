/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        ivory: {
          50: '#FDFBF7',
          100: '#FAF7F2',
          200: '#F3EFE6',
          300: '#E8E0D0',
          400: '#D5C7AF',
        },
        champagne: {
          50: '#FBF9F1',
          100: '#F6F1DF',
          200: '#ECE2BF',
          300: '#DFCD9B',
        },
        gold: {
          50: '#FBF8EF',
          100: '#F6EFD7',
          200: '#ECDCAD',
          300: '#DFC47D',
          400: '#C79E38',
          500: '#A67C1E',
          600: '#855D10', // Deep antique gold with high contrast on white/ivory
          700: '#6E4B0B',
          800: '#543906',
          900: '#3A2602',
        },
        charcoal: {
          50: '#F6F5F4',
          100: '#E7E5E3',
          200: '#D3CFCC',
          300: '#B0A9A4',
          400: '#7D7570',
          500: '#5C544F',
          600: '#433D39',
          700: '#322C29',
          800: '#23201F',
          900: '#171514',
          950: '#0E0D0C',
        }
      },
      fontFamily: {
        serif: ['Playfair Display', 'Georgia', 'serif'],
        sans: ['Plus Jakarta Sans', 'Inter', 'sans-serif'],
      }
    },
  },
  plugins: [],
}
