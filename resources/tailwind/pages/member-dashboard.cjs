// Tema Tailwind untuk resources/views/member/dashboard.blade.php (dulu <script>tailwind.config</script> di view).
// Setelah mengubah tema atau class: ./vendor/bin/sail npm run build:css
const page = require('../page.cjs');

module.exports = page(['member/dashboard.blade.php', 'member/partials/**/*.blade.php'], {
    theme: {
        extend: {
            fontFamily: {
                header: ['Oswald', 'sans-serif'],
                body: ['Poppins', 'sans-serif'],
            },
            colors: {
                dark: '#0a0a0a',
                card: '#171717',
                primary: '#DC2626',
            }
        }
    }
});
