<?php

use App\Models\Themes;
use App\Services\ThemeOptionService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

test('definitions membaca config.json dari folder tema', function () {
    $tema = new Themes(['path' => base_path('themes/opendk/default/')]);

    $kunci = app(ThemeOptionService::class)->definitions($tema)->pluck('key')->all();

    expect($kunci)->toBe(['warna_utama', 'logo_situs', 'email_kontak']);
});

test('definitions tetap membaca config.json jika path tanpa trailing slash', function () {
    $tema = new Themes(['path' => base_path('themes/opendk/default')]);

    $kunci = app(ThemeOptionService::class)->definitions($tema)->pluck('key')->all();

    expect($kunci)->toBe(['warna_utama', 'logo_situs', 'email_kontak']);
});

test('definitions mengembalikan koleksi kosong jika config.json tidak ada', function () {
    $tema = new Themes(['path' => base_path('themes/opendk/tidak-ada/')]);

    expect(app(ThemeOptionService::class)->definitions($tema))->toBeEmpty();
});

function buatFolderTemaUji(string $isiConfig): string
{
    $folder = storage_path('framework/testing/tema-uji/' . uniqid('t', true));
    File::ensureDirectoryExists($folder);
    File::put($folder . '/config.json', $isiConfig);

    return $folder . '/';
}

afterEach(function () {
    File::deleteDirectory(storage_path('framework/testing/tema-uji'));
});

test('definitions melewati jenis tidak dikenal dan mencatat peringatan', function () {
    Log::spy();
    $folder = buatFolderTemaUji(json_encode([
        ['key' => 'judul', 'type' => 'input-text', 'value' => ''],
        ['key' => 'aneh', 'type' => 'jenis-tidak-ada', 'value' => 1],
    ]));

    $kunci = app(ThemeOptionService::class)->definitions(new Themes(['path' => $folder]))->pluck('key')->all();

    expect($kunci)->toBe(['judul']);
    Log::shouldHaveReceived('warning')->once();
});

test('definitions melewati key ganda dan hanya memakai kejadian pertama', function () {
    $folder = buatFolderTemaUji(json_encode([
        ['key' => 'warna', 'type' => 'color-picker', 'value' => '#111111', 'judul' => 'Pertama'],
        ['key' => 'warna', 'type' => 'color-picker', 'value' => '#222222', 'judul' => 'Kedua'],
    ]));

    $definisi = app(ThemeOptionService::class)->definitions(new Themes(['path' => $folder]));

    expect($definisi)->toHaveCount(1);
    expect($definisi->first()['judul'])->toBe('Pertama');
});

test('definitions menandai opsi readonly', function () {
    $folder = buatFolderTemaUji(json_encode([
        ['key' => 'versi', 'type' => 'input-text', 'value' => '1.0', 'readonly' => true],
    ]));

    $definisi = app(ThemeOptionService::class)->definitions(new Themes(['path' => $folder]));

    expect($definisi->first()['readonly'])->toBeTrue();
});

test('definitions melempar RuntimeException jika config.json bukan JSON valid', function () {
    $folder = buatFolderTemaUji('{ rusak');

    app(ThemeOptionService::class)->definitions(new Themes(['path' => $folder]));
})->throws(RuntimeException::class, 'config.json');

test('definitions melewati key yang tidak sesuai format', function () {
    Log::spy();
    $folder = buatFolderTemaUji(json_encode([
        ['key' => 'Bad.Key', 'type' => 'input-text', 'value' => ''],
        ['key' => '*', 'type' => 'input-text', 'value' => ''],
        ['key' => 'ok_1', 'type' => 'input-text', 'value' => ''],
    ]));

    $kunci = app(ThemeOptionService::class)->definitions(new Themes(['path' => $folder]))->pluck('key')->all();

    expect($kunci)->toBe(['ok_1']);
});

test('definitions mencatat peringatan hanya sekali per instance walau dipanggil berulang', function () {
    Log::spy();
    $folder = buatFolderTemaUji(json_encode([
        ['key' => 'aneh', 'type' => 'jenis-tidak-ada', 'value' => 1],
    ]));
    $service = app(ThemeOptionService::class);
    $tema = new Themes(['path' => $folder]);

    $service->definitions($tema);
    $service->definitions($tema);
    $service->definitions($tema);

    Log::shouldHaveReceived('warning')->once();
});
