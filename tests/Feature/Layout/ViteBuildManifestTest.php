<?php

/*
 * Issue #1880: dua build Vite terpisah (admin dan website), masing-masing dengan manifest.
 * Konfigurasi per folder tema; hasil build disalin oleh scripts/build-theme.mjs.
 */

beforeEach(function () {
    $this->adminManifestPath = public_path('build/manifest.json');
    $this->webManifestPath = base_path('themes/opendk/default/public/build/manifest.json');
});

test('konfigurasi build tema default tersedia dengan outDir public/build', function () {
    $path = base_path('themes/opendk/default/vite.config.js');

    expect(file_exists($path))->toBeTrue();
    expect(file_get_contents($path))
        ->toContain("outDir: 'themes/opendk/default/public/build'")
        ->toContain('themes/opendk/default/resources/css/custom.css')
        ->toContain('themes/opendk/default/resources/js/custom.js');
})->group('feature', 'build', 'issue-1880');

test('package.json punya skrip build dan build:theme', function () {
    $package = json_decode(file_get_contents(base_path('package.json')), true);

    expect($package['scripts'])
        ->toHaveKey('build')
        ->toHaveKey('build:theme');
})->group('feature', 'build', 'issue-1880');

test('manifest admin memuat semua entri build admin', function () {
    expect($this->adminManifestPath)->toBeFile();

    $manifest = json_decode(file_get_contents($this->adminManifestPath), true);

    expect($manifest)
        ->toHaveKey('resources/css/admin-style.css')
        ->toHaveKey('resources/css/bagan.css')
        ->toHaveKey('resources/js/admin.js')
        ->toHaveKey('resources/js/modal-helper.js')
        ->toHaveKey('resources/js/upload_images.js');
})->group('feature', 'build', 'issue-1880');

test('manifest website memuat semua entri build website', function () {
    expect($this->webManifestPath)->toBeFile();

    $manifest = json_decode(file_get_contents($this->webManifestPath), true);

    expect($manifest)
        ->toHaveKey('themes/opendk/default/resources/css/custom.css')
        ->toHaveKey('themes/opendk/default/resources/css/desa.css')
        ->toHaveKey('themes/opendk/default/resources/css/slider.css')
        ->toHaveKey('themes/opendk/default/resources/css/placeholder-loading.css')
        ->toHaveKey('themes/opendk/default/resources/js/custom.js');
})->group('feature', 'build', 'issue-1880');

test('berkas hasil build website memakai nama ber-hash', function () {
    expect($this->webManifestPath)->toBeFile();

    $manifest = json_decode(file_get_contents($this->webManifestPath), true);

    expect($manifest['themes/opendk/default/resources/css/custom.css']['file'])->toMatch('#^assets/custom-[A-Za-z0-9_-]+\.css$#');
    expect($manifest['themes/opendk/default/resources/js/custom.js']['file'])->toMatch('#^assets/custom-[A-Za-z0-9_-]+\.js$#');
})->group('feature', 'build', 'issue-1880');

test('salinan sumber aset first-party tersedia di resources', function () {
    $sources = [
        resource_path('css/admin-style.css'),
        resource_path('js/admin.js'),
        resource_path('js/modal-helper.js'),
        resource_path('js/upload_images.js'),
        base_path('themes/opendk/default/resources/css/custom.css'),
        base_path('themes/opendk/default/resources/css/desa.css'),
        base_path('themes/opendk/default/resources/css/slider.css'),
        base_path('themes/opendk/default/resources/css/placeholder-loading.css'),
        base_path('themes/opendk/default/resources/js/custom.js'),
    ];

    foreach ($sources as $file) {
        expect(file_exists($file))->toBeTrue("Sumber tidak ditemukan: {$file}");
    }
})->group('feature', 'build', 'issue-1880');

test('berkas lama di public/css dan public/js tetap ada untuk tema lain', function () {
    // Tema pandu, amara, lentera, dan buen masih memuat /css/custom.css dll. dari public/.
    // Berkas ini tidak dihapus (keputusan opsi 3); salinan di resources/ adalah sumber build.
    $legacy = [
        public_path('css/custom.css'),
        public_path('css/slider.css'),
        public_path('css/placeholder-loading.css'),
        public_path('js/custom.js'),
        public_path('js/modal-helper.js'),
    ];

    foreach ($legacy as $file) {
        expect(file_exists($file))->toBeTrue("Berkas lama hilang: {$file}");
    }
})->group('feature', 'build', 'issue-1880');

test('skrip build:theme menolak pemanggilan tanpa nama tema', function () {
    $output = [];
    $code = 0;
    exec('cd '.escapeshellarg(base_path()).' && node scripts/build-theme.mjs 2>&1', $output, $code);

    expect($code)->toBe(1);
    expect(implode("\n", $output))->toContain('Pemakaian: npm run build:theme');
})->group('feature', 'build', 'issue-1880');

test('skrip build:theme menolak tema tanpa konfigurasi Vite', function () {
    $output = [];
    $code = 0;
    exec('cd '.escapeshellarg(base_path()).' && node scripts/build-theme.mjs tema-tidak-ada 2>&1', $output, $code);

    expect($code)->toBe(1);
    expect(implode("\n", $output))->toContain('belum punya konfigurasi Vite');
})->group('feature', 'build', 'issue-1880');
