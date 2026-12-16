<?php

use App\Services\ThemeOptionService;
use Illuminate\Support\Collection;

function definisiUjiRules(): Collection
{
    return collect([
        ['key' => 'judul_situs', 'type' => 'input-text', 'value' => ''],
        ['key' => 'jumlah_item', 'type' => 'input-number', 'value' => 6, 'attributes' => ['min' => 1, 'max' => 20]],
        ['key' => 'email_kontak', 'type' => 'input-email', 'value' => ''],
        ['key' => 'warna_utama', 'type' => 'color-picker', 'value' => '#3c8dbc'],
        ['key' => 'tata_letak', 'type' => 'select', 'value' => 'lebar', 'options' => ['lebar' => 'Lebar', 'kotak' => 'Kotak']],
        ['key' => 'versi', 'type' => 'input-text', 'value' => '1.0', 'readonly' => true],
    ]);
}

test('rules untuk input-text dibatasi string maksimal 255 karakter', function () {
    $rules = app(ThemeOptionService::class)->rulesFromDefinitions(definisiUjiRules());

    expect($rules['opsi.judul_situs'])->toContain('nullable', 'string', 'max:255');
});

test('rules untuk input-number memakai min dan max dari attributes', function () {
    $rules = app(ThemeOptionService::class)->rulesFromDefinitions(definisiUjiRules());

    expect($rules['opsi.jumlah_item'])->toContain('nullable', 'numeric', 'min:1', 'max:20');
});

test('rules untuk input-email memakai validasi email', function () {
    $rules = app(ThemeOptionService::class)->rulesFromDefinitions(definisiUjiRules());

    expect($rules['opsi.email_kontak'])->toContain('nullable', 'email');
});

test('rules untuk color-picker hanya menerima kode heksa 6 digit', function () {
    $rules = app(ThemeOptionService::class)->rulesFromDefinitions(definisiUjiRules());

    expect($rules['opsi.warna_utama'])->toContain('regex:/^#[0-9A-Fa-f]{6}$/');
});

test('rules untuk select hanya menerima kunci dari options', function () {
    $rules = app(ThemeOptionService::class)->rulesFromDefinitions(definisiUjiRules());

    expect($rules['opsi.tata_letak'])->toContain('nullable', 'in:lebar,kotak');
});

test('opsi readonly tidak mendapat rules', function () {
    $rules = app(ThemeOptionService::class)->rulesFromDefinitions(definisiUjiRules());

    expect($rules)->not->toHaveKey('opsi.versi');
});
