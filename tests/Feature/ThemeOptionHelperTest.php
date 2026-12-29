<?php

use App\Models\Themes;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    scan_themes();
    Themes::query()->update(['active' => 0]);
});

function aktifkanTemaUntukHelper(string $nama): Themes
{
    $tema = Themes::where('vendor', 'opendk')->where('name', $nama)->firstOrFail();
    $tema->update(['active' => 1]);

    return $tema;
}

test('theme_option mengutamakan nilai yang tersimpan', function () {
    $tema = aktifkanTemaUntukHelper('default');
    $tema->options = ['warna_utama' => '#111111'];
    $tema->save();

    expect(theme_option('warna_utama'))->toBe('#111111');
});

test('theme_option memakai default config.json jika belum ada nilai tersimpan', function () {
    aktifkanTemaUntukHelper('default');

    expect(theme_option('warna_utama'))->toBe('#3c8dbc');
});

test('theme_option memakai nilai cadangan jika kunci tidak dideklarasikan', function () {
    aktifkanTemaUntukHelper('default');

    expect(theme_option('tidak_ada', 'cadangan'))->toBe('cadangan');
});

test('theme_option memakai nilai cadangan jika tema aktif tidak punya config.json', function () {
    $tanpaConfig = buatTemaFixture();
    $tanpaConfig->update(['active' => 1]);

    expect(theme_option('warna_utama', 'merah'))->toBe('merah');
});

test('theme_option memakai $default jika nilai config.json berupa string kosong', function () {
    aktifkanTemaUntukHelper('default');

    expect(theme_option('email_kontak', 'info@desa.id'))->toBe('info@desa.id');
});

test('theme_option tidak melempar error jika config.json tema aktif rusak', function () {
    $folder = storage_path('framework/testing/tema-helper/' . uniqid('t', true));
    File::ensureDirectoryExists($folder);
    File::put($folder . '/config.json', '{ rusak');

    Themes::query()->update(['active' => 0]);
    Themes::create([
        'vendor' => 'uji', 'name' => 'rusak-' . uniqid(), 'version' => '1.0.0',
        'path' => $folder . '/', 'active' => 1, 'system' => 0,
    ]);

    expect(theme_option('warna_utama', 'cadangan'))->toBe('cadangan');

    File::deleteDirectory(storage_path('framework/testing/tema-helper'));
});
