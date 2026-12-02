/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './app/**/*.php',
    './views/**/*.php',
    './public/**/*.php',
    './node_modules/flowbite/**/*.js'
  ],
  theme: {
    extend: {
      colors: {
        diurs: {
          50: '#edf6fc',
          100: '#d7eaf7',
          500: '#0b5cad',
          700: '#073b73',
          800: '#072f5b',
          900: '#071c2f',
          green: '#39a935'
        }
      },
      fontFamily: {
        sans: ['DM Sans', 'Inter', 'ui-sans-serif', 'system-ui']
      }
    }
  },
  plugins: [require('flowbite/plugin')]
};
