<?php

use Illuminate\Support\Facades\File;

/**
 * Menjaga config.json tema default tetap sesuai kontrak di
 * specs/003-pengaturan-tema/contracts/theme-config-json.md.
 */
function bacaConfigTemaDefault(): array
{
    return json_decode(File::get(base_path('themes/opendk/default/config.json')), true, flags: JSON_THROW_ON_ERROR);
}

test('config.json tema default adalah JSON array', function () {
    expect(bacaConfigTemaDefault())->toBeArray()->not->toBeEmpty();
});

test('setiap opsi punya judul, key, type, value, dan group', function () {
    foreach (bacaConfigTemaDefault() as $opsi) {
        expect($opsi)->toHaveKeys(['judul', 'key', 'type', 'value', 'group']);
    }
});

test('key unik dan hanya memakai huruf kecil, angka, atau garis bawah', function () {
    $kunci = array_column(bacaConfigTemaDefault(), 'key');

    expect(array_unique($kunci))->toHaveCount(count($kunci));
    foreach ($kunci as $k) {
        expect($k)->toMatch('/^[a-z0-9_]+$/');
    }
});

test('type hanya dari daftar yang didukung', function () {
    $dikenal = ['input-text', 'input-number', 'input-email', 'color-picker', 'select', 'unggah'];

    foreach (bacaConfigTemaDefault() as $opsi) {
        expect($dikenal)->toContain($opsi['type']);
    }
});

test('value sesuai dengan type', function () {
    foreach (bacaConfigTemaDefault() as $opsi) {
        $value = $opsi['value'];

        match ($opsi['type']) {
            'color-picker' => expect($value)->toMatch('/^#[0-9A-Fa-f]{6}$/'),
            'input-email' => expect($value === '' || filter_var($value, FILTER_VALIDATE_EMAIL) !== false)->toBeTrue(),
            'select' => expect(array_keys($opsi['options'] ?? []))->toContain($value),
            'unggah' => expect($value === '' || is_string($value))->toBeTrue(),
            default => expect(is_string($value) || is_numeric($value))->toBeTrue(),
        };
    }
});
