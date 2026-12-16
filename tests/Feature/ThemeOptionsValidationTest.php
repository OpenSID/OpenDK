<?php

use App\Models\Themes;
use App\Models\User;
use Database\Seeders\RoleSpatieSeeder;

beforeEach(function () {
    $this->seed(RoleSpatieSeeder::class);

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole('super-admin');

    scan_themes();
    $this->tema = Themes::where('vendor', 'opendk')->where('name', 'default')->firstOrFail();
    $this->tema->options = ['warna_utama' => '#123456'];
    $this->tema->save();
});

test('warna yang bukan kode heksa ditolak dan nilai lama tetap', function () {
    $response = $this->actingAs($this->superAdmin)
        ->put(route('setting.themes.opt.update', $this->tema->id), [
            'opsi' => ['warna_utama' => 'merah'],
        ]);

    $response->assertSessionHasErrors('opsi.warna_utama');
    expect($this->tema->fresh()->options)->toBe(['warna_utama' => '#123456']);
});

test('email yang tidak valid ditolak', function () {
    $response = $this->actingAs($this->superAdmin)
        ->put(route('setting.themes.opt.update', $this->tema->id), [
            'opsi' => ['email_kontak' => 'bukan-email'],
        ]);

    $response->assertSessionHasErrors('opsi.email_kontak');
});

test('pilihan select di luar options ditolak dan nilai lama tetap', function () {
    $folder = storage_path('framework/testing/tema-validasi/' . uniqid('t', true));
    \Illuminate\Support\Facades\File::ensureDirectoryExists($folder);
    \Illuminate\Support\Facades\File::put($folder . '/config.json', json_encode([
        ['key' => 'tata_letak', 'judul' => 'Tata Letak', 'type' => 'select', 'value' => 'lebar',
            'options' => ['lebar' => 'Lebar penuh', 'kotak' => 'Kotak'], 'group' => 'Umum'],
    ]));
    $tema = Themes::create([
        'vendor' => 'uji', 'name' => 'validasi-' . uniqid(), 'version' => '1.0.0',
        'path' => $folder . '/', 'active' => 0, 'system' => 0,
        'options' => null,
    ]);
    $tema->options = ['tata_letak' => 'kotak'];
    $tema->save();

    $this->actingAs($this->superAdmin)
        ->put(route('setting.themes.opt.update', $tema->id), ['opsi' => ['tata_letak' => 'lain']])
        ->assertSessionHasErrors('opsi.tata_letak');

    expect($tema->fresh()->options)->toBe(['tata_letak' => 'kotak']);

    \Illuminate\Support\Facades\File::deleteDirectory(storage_path('framework/testing/tema-validasi'));
});

test('opsi yang bukan array ditolak dengan validasi, bukan galat server', function () {
    $this->actingAs($this->superAdmin)
        ->put(route('setting.themes.opt.update', $this->tema->id), ['opsi' => 'abc'])
        ->assertSessionHasErrors('opsi');
});

test('hapus yang bukan array ditolak dengan validasi, bukan galat server', function () {
    $this->actingAs($this->superAdmin)
        ->put(route('setting.themes.opt.update', $this->tema->id), ['hapus' => '1'])
        ->assertSessionHasErrors('hapus');
});
