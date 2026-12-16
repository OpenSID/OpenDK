<?php

use App\Models\Themes;
use App\Models\User;
use Database\Seeders\RoleSpatieSeeder;

beforeEach(function () {
    $this->seed(RoleSpatieSeeder::class);

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole('super-admin');

    scan_themes();
    Themes::query()->update(['active' => 0]);
    $this->tanpaConfig = Themes::where('vendor', 'opendk')->where('name', 'buen')->firstOrFail();
});

test('pengaturan tema tanpa config.json menampilkan pesan tidak ada pengaturan', function () {
    $response = $this->actingAs($this->superAdmin)
        ->get(route('setting.themes.opt', $this->tanpaConfig->id));

    $response->assertOk();
    $response->assertSee('Tema ini tidak memiliki pengaturan');
    $response->assertDontSee('Simpan');
});

test('daftar tema tetap menampilkan tombol pengaturan untuk tema tanpa config.json', function () {
    $response = $this->actingAs($this->superAdmin)->get(route('setting.themes.index'));

    $response->assertOk();
    $response->assertSee(route('setting.themes.opt', $this->tanpaConfig->id), false);
});

test('theme_option mengembalikan nilai cadangan saat tema tanpa config.json aktif', function () {
    $this->tanpaConfig->update(['active' => 1]);

    expect(theme_option('warna_utama', 'merah'))->toBe('merah');
});
