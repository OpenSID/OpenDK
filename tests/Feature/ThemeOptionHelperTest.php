<?php

use App\Models\Themes;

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
    aktifkanTemaUntukHelper('buen');

    expect(theme_option('warna_utama', 'merah'))->toBe('merah');
});
