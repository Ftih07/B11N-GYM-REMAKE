<?php

namespace Tests\Feature\Performance;

use FilesystemIterator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/** PERF-07: CSS Tailwind di-build per halaman (resources/tailwind), bukan Tailwind Play di browser. */
class TailwindBuildTest extends TestCase
{
    use RefreshDatabase;

    private const REBUILD = 'Jalankan ./vendor/bin/sail npm run build:css lalu commit public/css/tw.';

    private function manifest(): array
    {
        $path = public_path('css/tw/manifest.json');
        $this->assertFileExists($path, self::REBUILD);

        return json_decode(file_get_contents($path), true);
    }

    public function test_css_sudah_di_build_ulang_setelah_view_atau_tema_berubah(): void
    {
        $this->assertSame($this->manifest()['source'], self::sourceHash(), 'View/tema Tailwind berubah sejak build terakhir. '.self::REBUILD);
    }

    public function test_setiap_halaman_punya_konfigurasi_dan_css(): void
    {
        $pages = $this->manifest()['pages'];

        foreach (self::viewFiles() as $file) {
            $blade = file_get_contents(base_path($file));

            foreach (['tailwind.config', 'text/tailwindcss', 'x-cdn name="tailwind"'] as $old) {
                $this->assertStringNotContainsString($old, $blade, "{$file} masih memakai Tailwind Play");
            }

            preg_match_all('/<x-tailwind page="([a-z0-9-]+)"/', $blade, $m);
            foreach ($m[1] as $page) {
                $this->assertArrayHasKey($page, $pages, "{$file}: {$page} belum di-build. ".self::REBUILD);
                $this->assertFileExists(resource_path("tailwind/pages/{$page}.cjs"));
                $this->assertFileExists(public_path("css/tw/{$page}.css"));
            }
        }

        foreach (glob(resource_path('tailwind/pages/*.cjs')) as $config) {
            $this->assertArrayHasKey(basename($config, '.cjs'), $pages, self::REBUILD);
        }
    }

    public function test_halaman_publik_memuat_css_build_di_akhir_head(): void
    {
        foreach (['/' => 'home', '/biin-gym' => 'biin-gym', '/king-gym' => 'king-gym', '/kost-istana-merdeka-3' => 'kost', '/legal' => 'main', '/login' => 'login', '/survey' => 'survey'] as $url => $page) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertMatchesRegularExpression('#<link rel="stylesheet" href="[^"]*/css/tw/'.$page.'\.css\?v=[0-9a-f]{12}">#', $html, $url);
            $this->assertStringNotContainsString('tailwindcss-3', $html, $url);

            // Urutan sama seperti Tailwind Play dulu: CSS Tailwind setelah semua stylesheet lain di <head>.
            $afterLink = substr($html, strpos($html, "/css/tw/{$page}.css"));
            $tail = substr($afterLink, 0, strpos($afterLink, '</head>'));
            $this->assertStringNotContainsString('<style', $tail, $url);
            $this->assertStringNotContainsString('rel="stylesheet"', substr($tail, 1), $url);
        }
    }

    /** Harus sama persis dengan sourceHash() di resources/tailwind/build.js. */
    private static function sourceHash(): string
    {
        $files = array_merge(self::filesIn('resources/views'), self::filesIn('resources/tailwind'));
        $files = array_values(array_filter($files, fn ($f) => ! str_starts_with($f, 'resources/views/filament/') && ! str_starts_with($f, 'resources/views/vendor/')));
        sort($files, SORT_STRING);

        $ctx = hash_init('sha256');
        foreach ($files as $file) {
            hash_update($ctx, $file."\n");
            hash_update($ctx, file_get_contents(base_path($file)));
            hash_update($ctx, "\n");
        }

        return hash_final($ctx);
    }

    private static function viewFiles(): array
    {
        return array_filter(self::filesIn('resources/views'), fn ($f) => str_ends_with($f, '.blade.php') && ! str_starts_with($f, 'resources/views/vendor/'));
    }

    private static function filesIn(string $dir): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($dir), FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $files[] = $dir.'/'.str_replace('\\', '/', substr($file->getPathname(), strlen(base_path($dir)) + 1));
        }

        return $files;
    }
}
