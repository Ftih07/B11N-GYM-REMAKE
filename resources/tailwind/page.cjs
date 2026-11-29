// Konfigurasi bersama: tiap halaman memindai view-nya sendiri + semua komponen Blade (navbar, footer, loader, ...).
module.exports = (views, config = {}) => ({
    ...config,
    content: [...views, 'components/**/*.blade.php'].map((view) => `resources/views/${view}`),
});
