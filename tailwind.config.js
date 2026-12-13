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
          50: '#F9FBFF',
          100: '#F2F6FC',
          200: '#E5EEF9',
          300: '#CFDEF3',
          400: '#ABC5E8',
        },
        champagne: {
          50: '#F3F8FF',
          100: '#E4EFFE',
          200: '#C7DFFE',
          300: '#9CC5FC',
        },
        gold: {
          50: '#EFF6FF',
          100: '#DBEAFE',
          200: '#BFDBFE',
          300: '#93C5FD',
          400: '#60A5FA',
          500: '#2563EB',
          600: '#1D4ED8', // Deep royal blue with high contrast on white/ice
          700: '#1E40AF',
          800: '#1E3A8A',
          900: '#172554',
        },
        charcoal: {
          50: '#F1F5FA',
          100: '#E2EAF5',
          200: '#C8D6EA',
          300: '#9AB0CE',
          400: '#6981A3',
          500: '#4A6284',
          600: '#334868',
          700: '#233552',
          800: '#172540',
          900: '#0D1930',
          950: '#070E1D',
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
