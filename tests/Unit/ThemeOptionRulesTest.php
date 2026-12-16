<?php

use App\Services\ThemeOptionService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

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

    expect(Validator::make(['x' => 'lebar'], ['x' => $rules['opsi.tata_letak']])->passes())->toBeTrue();
    expect(Validator::make(['x' => 'lain'], ['x' => $rules['opsi.tata_letak']])->passes())->toBeFalse();
});

test('rules untuk select aman walau kunci options mengandung koma', function () {
    $definisi = collect([
        ['key' => 'pilihan', 'type' => 'select', 'value' => 'a,b', 'options' => ['a,b' => 'A dan B', 'c' => 'C']],
    ]);
    $rules = app(ThemeOptionService::class)->rulesFromDefinitions($definisi);

    expect(Validator::make(['x' => 'a,b'], ['x' => $rules['opsi.pilihan']])->passes())->toBeTrue();
    expect(Validator::make(['x' => 'a'], ['x' => $rules['opsi.pilihan']])->passes())->toBeFalse();
});

test('opsi readonly tidak mendapat rules', function () {
    $rules = app(ThemeOptionService::class)->rulesFromDefinitions(definisiUjiRules());

    expect($rules)->not->toHaveKey('opsi.versi');
});
