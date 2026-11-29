// Tema Tailwind untuk resources/views/gym/king-gym/index.blade.php (dulu <script>tailwind.config</script> di view).
// Setelah mengubah tema atau class: ./vendor/bin/sail npm run build:css
const page = require('../page.cjs');

module.exports = page(['gym/king-gym/index.blade.php'], {
    theme: {
        extend: {
            colors: {
                primary: '#f0761f',
                'text-dark': '#0a0a0a',
                'text-light': '#737373',
                'extra-light': '#e5e5e5',
                white: '#ffffff',
                'brand-red': '#f0761f',
                'brand-orange': '#f97316',
                'brand-black': '#0a0a0a',
                'brand-gray': '#171717',
            },
            fontFamily: {
                header: ['Oswald', 'sans-serif'],
                body: ['Poppins', 'sans-serif'],
                sans: ['Poppins', 'sans-serif'],
                heading: ['Oswald', 'sans-serif'],
            }
        }
    }
});
