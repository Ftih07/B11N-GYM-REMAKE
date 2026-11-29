// Tema Tailwind untuk resources/views/print/qr-code.blade.php (dulu <script>tailwind.config</script> di view).
// Setelah mengubah tema atau class: ./vendor/bin/sail npm run build:css
const page = require('../page.cjs');

module.exports = page(['print/qr-code.blade.php']);
