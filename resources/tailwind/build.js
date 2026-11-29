// Build CSS Tailwind per halaman (pengganti Tailwind Play yang dulu menyusun CSS di browser pengunjung).
//   ./vendor/bin/sail npm run build:css
// Hasil: public/css/tw/<halaman>.css + manifest.json (ikut di-commit; server produksi tidak menjalankan npm).
// manifest.source = sidik jari view + konfigurasi; test CSS akan gagal bila view berubah tanpa build ulang.
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const PAGES = 'resources/tailwind/pages';
const OUT = 'public/css/tw';
const BIN = 'node_modules/.bin/tailwindcss';

if (!existsSync(BIN)) {
    console.error('Tailwind belum terpasang. Jalankan dulu: ./vendor/bin/sail npm install');
    process.exit(1);
}

// Sama persis dengan Tests\Feature\Performance\TailwindBuildTest::sourceHash().
function sourceHash() {
    const files = [...walk('resources/views'), ...walk('resources/tailwind')]
        .filter((f) => !f.startsWith('resources/views/filament/') && !f.startsWith('resources/views/vendor/'))
        .sort();
    const hash = createHash('sha256');
    for (const file of files) {
        hash.update(file + '\n');
        hash.update(readFileSync(file));
        hash.update('\n');
    }
    return hash.digest('hex');
}

function walk(dir) {
    return readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
        const path = `${dir}/${entry.name}`;
        return entry.isDirectory() ? walk(path) : [path];
    });
}

rmSync(OUT, { recursive: true, force: true });
mkdirSync(OUT, { recursive: true });

const manifest = { source: sourceHash(), pages: {} };
for (const file of readdirSync(PAGES).filter((f) => f.endsWith('.cjs')).sort()) {
    const name = file.slice(0, -'.cjs'.length);
    const input = existsSync(join(PAGES, `${name}.css`)) ? join(PAGES, `${name}.css`) : 'resources/tailwind/input.css';
    const output = join(OUT, `${name}.css`);

    execFileSync(BIN, ['-c', join(PAGES, file), '-i', input, '-o', output, '--minify'], { stdio: ['ignore', 'ignore', 'pipe'] });

    const css = readFileSync(output);
    manifest.pages[name] = createHash('sha256').update(css).digest('hex').slice(0, 12);
    console.log(`${name.padEnd(20)} ${(css.length / 1024).toFixed(1).padStart(6)} KB`);
}

writeFileSync(join(OUT, 'manifest.json'), JSON.stringify(manifest, null, 2) + '\n');
console.log(`\n${Object.keys(manifest.pages).length} halaman → ${OUT}. Jangan lupa commit folder itu.`);
