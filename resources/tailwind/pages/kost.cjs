// Tema Tailwind untuk resources/views/kost/istana-merdeka-3/index.blade.php (dulu <script>tailwind.config</script> di view).
// Setelah mengubah tema atau class: ./vendor/bin/sail npm run build:css
const page = require('../page.cjs');

module.exports = page(['kost/istana-merdeka-3/index.blade.php'], {
    theme: {
        extend: {
            colors: {
                primary: '#0f1a2c',
                secondary: '#f6ac0f',
                textDark: '#0f172a',
                textLight: '#64748b',
                extraLight: '#f8fafc',
            },
            fontFamily: {
                heading: ['Oswald', 'sans-serif'],
                body: ['Poppins', 'sans-serif'],
            }
        }
    }
});
