<?php

/*
 * Issue #1880: aset CSS/JS first-party harus dimuat lewat @vite dari build yang
 * sesuai (admin: public/build, website/tema default: themes/opendk/default/public/build), bukan
 * asset() polos yang URL-nya tidak pernah berubah dan di-cache 30 hari.
 *
 * Layout dibaca dari berkasnya, bukan dirender, sesuai pola LayoutFilePondCdnTest.
 */

beforeEach(function () {
    $this->adminLayout = file_get_contents(resource_path('views/layouts/app.blade.php'));
    $this->dashboardLayout = file_get_contents(resource_path('views/layouts/dashboard_template.blade.php'));
    $this->uploadPartial = file_get_contents(resource_path('views/partials/asset_upload_images.blade.php'));
    $this->themeLayout = file_get_contents(base_path('themes/opendk/default/resources/views/layouts/app.blade.php'));
});

test('layout admin memuat CSS dan JS first-party lewat @vite tanpa build website', function () {
    expect($this->adminLayout)
        ->toContain('resources/css/admin-style.css')
        ->toContain('resources/js/modal-helper.js')
        ->not->toContain('themes/opendk/default/build');
})->group('feature', 'layout', 'issue-1880');

test('layout dashboard memuat admin.js lewat @vite', function () {
    expect($this->dashboardLayout)
        ->toContain('resources/css/admin-style.css')
        ->toContain('resources/js/admin.js')
        ->toContain('resources/js/modal-helper.js')
        ->not->toContain('themes/opendk/default/build');
})->group('feature', 'layout', 'issue-1880');

test('partial upload_images memuat JS lewat @vite', function () {
    expect($this->uploadPartial)
        ->toContain('resources/js/upload_images.js')
        ->not->toContain("asset('js/upload_images.js')");
})->group('feature', 'layout', 'issue-1880');

test('layout tidak memanggil asset() untuk aset first-party yang sudah dipindah', function () {
    $pattern = "#asset\(\s*['\"]/?(css|js)/(admin-style|modal-helper|admin|upload_images|custom|desa|slider|placeholder-loading)(\.min)?\.(css|js)['\"]\s*\)#";

    foreach ([$this->adminLayout, $this->dashboardLayout, $this->uploadPartial, $this->themeLayout] as $layout) {
        expect($layout)->not->toMatch($pattern);
    }
})->group('feature', 'layout', 'issue-1880');

test('halaman tema default tidak lagi memuat desa.css lewat asset()', function () {
    $pages = [
        'pages/index.blade.php',
        'pages/berita/desa.blade.php',
        'pages/berita/desa_api.blade.php',
        'pages/berita/kategori.blade.php',
    ];

    foreach ($pages as $page) {
        $content = file_get_contents(base_path("themes/opendk/default/resources/views/{$page}"));
        expect($content)
            ->not->toContain("asset('/css/desa.css')")
            ->toContain('resources/css/desa.css')
            ->toContain("'themes/opendk/default/build'");
    }
})->group('feature', 'layout', 'issue-1880');

test('layout tema default memuat CSS dan JS website lewat @vite build tema', function () {
    expect($this->themeLayout)
        ->toContain('resources/css/custom.css')
        ->toContain('resources/css/slider.css')
        ->toContain('resources/js/custom.js')
        ->toContain("'themes/opendk/default/build'");
})->group('feature', 'layout', 'issue-1880');

test('tidak ada view admin atau tema default yang memuat aset first-party lewat asset()', function () {
    $names = 'admin-style|modal-helper|admin|upload_images|custom|desa|slider|placeholder-loading|bagan';
    $pattern = "#asset\(\s*['\"]/?(css|js)/(".$names.")(\.min)?\.(css|js)['\"]\s*\)#";

    $roots = [resource_path('views'), base_path('themes/opendk/default/resources/views')];
    $offenders = [];

    foreach ($roots as $root) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            if (preg_match($pattern, file_get_contents($file->getPathname()))) {
                $offenders[] = $file->getPathname();
            }
        }
    }

    expect($offenders)->toBe([]);
})->group('feature', 'layout', 'issue-1880');

test('halaman verify-login memuat modal-helper lewat @vite', function () {
    $content = file_get_contents(resource_path('views/auth/2fa/verify-login.blade.php'));

    expect($content)
        ->toContain("@vite(['resources/js/modal-helper.js'])")
        ->not->toContain("asset('/js/modal-helper.js')");
})->group('feature', 'layout', 'issue-1880');
