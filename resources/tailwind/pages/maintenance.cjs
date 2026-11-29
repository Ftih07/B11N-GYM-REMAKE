// Tema Tailwind untuk resources/views/maintenance/create.blade.php (dulu <script>tailwind.config</script> di view).
// Setelah mengubah tema atau class: ./vendor/bin/sail npm run build:css
const page = require('../page.cjs');

module.exports = page(['maintenance/create.blade.php'], {
    theme: {
        extend: {
            colors: {
                primary: '#dc030a',
                'primary-dark': 'rgb(135, 6, 12)',
                secondary: '#0a0a0a',
                textDark: '#0a0a0a',
                textLight: '#737373',
                extraLight: '#f5f5f5',
            },
            fontFamily: {
                heading: ['Oswald', 'sans-serif'],
                body: ['Poppins', 'sans-serif'],
            }
        }
    }
});
