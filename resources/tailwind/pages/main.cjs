// Tema Tailwind untuk resources/views/layouts/main.blade.php (dulu <script>tailwind.config</script> di view).
// Setelah mengubah tema atau class: ./vendor/bin/sail npm run build:css
const page = require('../page.cjs');

module.exports = page(['layouts/main.blade.php', 'legal.blade.php', 'errors/*.blade.php', 'gym/equipments/*.blade.php'], {
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'sans-serif'],
                condensed: ['Roboto Condensed', 'sans-serif'],
            }
        }
    }
});
