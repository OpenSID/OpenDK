<?php

use App\Models\Themes;
use App\Models\User;
use Database\Seeders\RoleSpatieSeeder;

beforeEach(function () {
    $this->seed(RoleSpatieSeeder::class);

    // Pengguna tanpa peran apa pun: tidak punya izin access.setting.themes.
    $this->tanpaIzin = User::factory()->create();

    scan_themes();
    $this->tema = Themes::where('vendor', 'opendk')->where('name', 'default')->firstOrFail();
    $this->tema->options = ['warna_utama' => '#123456'];
    $this->tema->save();
});

test('pengguna tanpa izin tidak bisa membuka halaman pengaturan tema', function () {
    $this->actingAs($this->tanpaIzin)
        ->get(route('setting.themes.opt', $this->tema->id))
        ->assertForbidden();
});

test('pengguna tanpa izin tidak bisa menyimpan pengaturan tema', function () {
    $this->actingAs($this->tanpaIzin)
        ->put(route('setting.themes.opt.update', $this->tema->id), [
            'opsi' => ['warna_utama' => '#ff0000'],
        ])
        ->assertForbidden();

    expect($this->tema->fresh()->options)->toBe(['warna_utama' => '#123456']);
});
