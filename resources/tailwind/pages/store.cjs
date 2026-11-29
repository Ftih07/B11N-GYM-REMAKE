// Tema Tailwind untuk resources/views/store/biin-king-gym-store/index.blade.php (dulu <script>tailwind.config</script> di view).
// Setelah mengubah tema atau class: ./vendor/bin/sail npm run build:css
const page = require('../page.cjs');

module.exports = page(['store/biin-king-gym-store/index.blade.php'], {
    darkMode: 'class',
    theme: {
        extend: {
            fontFamily: {
                sans: ['Poppins', 'sans-serif'],
                heading: ['Oswald', 'sans-serif'], // Font khusus judul
            },
            colors: {
                'brand-red': '#dc030a', // Warna B11N
                'brand-orange': '#f97316', // Warna K1NG (Tailwind Orange-500)
                'brand-black': '#0a0a0a',
                'brand-gray': '#171717',
            }
        }
    }
});
