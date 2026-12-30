<?php

/*
|--------------------------------------------------------------------------
| Cakupan invalidasi cache API frontend (#1882)
|--------------------------------------------------------------------------
|
| Setiap prefix cache yang dipakai controller API frontend harus punya jalur
| invalidasi: tercantum di peta theme-api.invalidasi, atau dirujuk oleh
| listener/observer yang sudah ada. Pengecualian harus disebut beserta alasannya.
|
*/

const PENGECUALIAN_INVALIDASI_CACHE_API = [
    'komplain' => 'Belum ada jalur invalidasi; di luar cakupan #1882 (perlu issue lanjutan).',
];

function prefixCacheApiDirujuk(string $folder): array
{
    $nama = [];

    foreach (glob($folder . '/*.php') as $berkas) {
        preg_match_all("/theme-api\.([A-Za-z_]+)\.cache_prefix/", file_get_contents($berkas), $cocok);
        $nama = array_merge($nama, $cocok[1]);
    }

    return array_values(array_unique($nama));
}

test('setiap prefix cache API frontend punya jalur invalidasi', function () {
    $root = dirname(__DIR__, 2);
    $config = require $root . '/config/theme-api.php';

    $dipakai = prefixCacheApiDirujuk($root . '/app/Http/Controllers/Api/Frontend');
    $dariPeta = collect($config['invalidasi'])->pluck('prefix')->flatten()->all();
    $dariListenerLama = array_merge(
        prefixCacheApiDirujuk($root . '/app/Listeners'),
        prefixCacheApiDirujuk($root . '/app/Observers'),
    );
    $tertangani = array_merge($dariPeta, $dariListenerLama, array_keys(PENGECUALIAN_INVALIDASI_CACHE_API));

    expect($dipakai)->not->toBeEmpty();

    foreach ($dipakai as $nama) {
        expect(in_array($nama, $tertangani, true))
            ->toBeTrue("Prefix theme-api.{$nama} dipakai controller API frontend tetapi tidak punya jalur invalidasi. Tambahkan ke theme-api.invalidasi.");
    }
});

test('peta invalidasi hanya merujuk bagian konfigurasi yang punya cache_prefix', function () {
    $config = require dirname(__DIR__, 2) . '/config/theme-api.php';

    foreach ($config['invalidasi'] as $model => $aturan) {
        expect(class_exists($model))->toBeTrue("Model {$model} tidak ditemukan.");

        foreach ($aturan['prefix'] as $nama) {
            expect($config[$nama]['cache_prefix'] ?? null)->toBeString("theme-api.{$nama}.cache_prefix tidak ada.");
        }
    }
});

test('pengecualian tidak dipakai untuk prefix yang sebenarnya sudah tertangani', function () {
    $config = require dirname(__DIR__, 2) . '/config/theme-api.php';
    $dariPeta = collect($config['invalidasi'])->pluck('prefix')->flatten()->all();

    foreach (array_keys(PENGECUALIAN_INVALIDASI_CACHE_API) as $nama) {
        expect(in_array($nama, $dariPeta, true))->toBeFalse("Hapus {$nama} dari daftar pengecualian karena sudah ada di peta.");
    }
});
