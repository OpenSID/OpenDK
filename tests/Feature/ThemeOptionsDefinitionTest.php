<?php

use App\Models\Themes;
use App\Models\User;
use App\Services\ThemeOptionService;
use Database\Seeders\RoleSpatieSeeder;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->seed(RoleSpatieSeeder::class);

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole('super-admin');
});

afterEach(function () {
    File::deleteDirectory(storage_path('framework/testing/tema-fitur'));
});

function buatTemaFixtureFitur(string $isiConfig): Themes
{
    $folder = storage_path('framework/testing/tema-fitur/' . uniqid('t', true));
    File::ensureDirectoryExists($folder);
    File::put($folder . '/config.json', $isiConfig);

    return Themes::create([
        'vendor' => 'uji',
        'name' => 'fitur-' . uniqid(),
        'version' => '1.0.0',
        'path' => $folder . '/',
        'active' => 0,
        'system' => 0,
    ]);
}

test('opsi readonly tampil dalam keadaan disabled', function () {
    $tema = buatTemaFixtureFitur(json_encode([
        ['key' => 'versi', 'judul' => 'Versi', 'type' => 'input-text', 'value' => '1.0', 'readonly' => true, 'group' => 'Umum'],
    ]));

    $response = $this->actingAs($this->superAdmin)->get(route('setting.themes.opt', $tema->id));

    $response->assertOk();
    expect($response->getContent())->toMatch('/<input[^>]*name="opsi\[versi\]"[^>]*disabled/');
});

test('opsi select hanya menampilkan pilihan yang dideklarasikan', function () {
    $tema = buatTemaFixtureFitur(json_encode([
        ['key' => 'tata_letak', 'judul' => 'Tata Letak', 'type' => 'select', 'value' => 'lebar',
            'options' => ['lebar' => 'Lebar penuh', 'kotak' => 'Kotak'], 'group' => 'Umum'],
    ]));

    $response = $this->actingAs($this->superAdmin)->get(route('setting.themes.opt', $tema->id));

    $response->assertOk();
    $response->assertSee('value="lebar"', false);
    $response->assertSee('value="kotak"', false);
});

test('config.json rusak menampilkan pesan galat tanpa merusak halaman', function () {
    $tema = buatTemaFixtureFitur('{ rusak');

    $response = $this->actingAs($this->superAdmin)->get(route('setting.themes.opt', $tema->id));

    $response->assertOk();
    $response->assertSee('config.json');
});

test('simpan mengabaikan opsi readonly dan kunci yang tidak dideklarasikan', function () {
    $tema = buatTemaFixtureFitur(json_encode([
        ['key' => 'versi', 'judul' => 'Versi', 'type' => 'input-text', 'value' => '1.0', 'readonly' => true, 'group' => 'Umum'],
        ['key' => 'judul', 'judul' => 'Judul', 'type' => 'input-text', 'value' => '', 'group' => 'Umum'],
    ]));

    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $tema->id), [
        'opsi' => ['versi' => '9.9', 'judul' => 'Desa Uji', 'liar' => 'x'],
    ]);

    $tersimpan = $tema->fresh()->options;
    expect($tersimpan)->toHaveKey('judul', 'Desa Uji');
    expect($tersimpan)->not->toHaveKey('versi');
    expect($tersimpan)->not->toHaveKey('liar');
});

test('service menolak definisi rusak saat simpan dilakukan', function () {
    $tema = buatTemaFixtureFitur('{ rusak');

    app(ThemeOptionService::class)->save($tema, ['judul' => 'x']);
})->throws(RuntimeException::class);
