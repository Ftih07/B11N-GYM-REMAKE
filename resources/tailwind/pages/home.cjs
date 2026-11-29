// Tema Tailwind untuk resources/views/index.blade.php (dulu <script>tailwind.config</script> di view).
// Setelah mengubah tema atau class: ./vendor/bin/sail npm run build:css
const page = require('../page.cjs');

module.exports = page(['index.blade.php'], {
    theme: {
        extend: {
            colors: {
                primary: '#0f1a2c',
                secondary: '#dc030a',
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
