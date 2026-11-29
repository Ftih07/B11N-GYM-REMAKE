// Tema Tailwind untuk resources/views/gym/biin-gym/index.blade.php (dulu <script>tailwind.config</script> di view).
// Setelah mengubah tema atau class: ./vendor/bin/sail npm run build:css
const page = require('../page.cjs');

module.exports = page(['gym/biin-gym/index.blade.php'], {
    theme: {
        extend: {
            fontFamily: {
                header: ['Oswald', 'sans-serif'],
                body: ['Poppins', 'sans-serif'],
                sans: ['Poppins', 'sans-serif'],
                heading: ['Oswald', 'sans-serif'],
            },
            colors: {
                primary: '#dc030a',
                'primary-dark': 'rgb(135, 6, 12)',
                'text-dark': '#0a0a0a',
                'text-light': '#737373',
                'brand-red': '#dc030a',
                'brand-orange': '#f97316',
                'brand-black': '#0a0a0a',
                'brand-gray': '#171717',
            }
        }
    },
    // Penting agar tidak merusak komponen Bootstrap tertentu (opsional, bisa dihapus jika tampilan aman)
    corePlugins: {
        // preflight: false, // Uncomment jika tombol/input Bootstrap jadi aneh
    }
});
