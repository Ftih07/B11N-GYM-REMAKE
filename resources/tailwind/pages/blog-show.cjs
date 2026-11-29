// Tema Tailwind untuk resources/views/blog/show.blade.php (dulu <script>tailwind.config</script> di view).
// Setelah mengubah tema atau class: ./vendor/bin/sail npm run build:css
const page = require('../page.cjs');

module.exports = page(['blog/show.blade.php'], {
    darkMode: 'class',
    theme: {
        extend: {
            fontFamily: {
                sans: ['Poppins', 'sans-serif'],
                heading: ['Oswald', 'sans-serif'],
                serif: ['Merriweather', 'serif'], // Font khusus bacaan panjang
            },
            colors: {
                'brand-red': '#dc030a',
                'brand-orange': '#f97316',
                'brand-black': '#0a0a0a',
                'brand-gray': '#171717',
            }
        }
    }
});
