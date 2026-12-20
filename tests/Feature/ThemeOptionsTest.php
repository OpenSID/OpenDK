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
});

test('halaman pengaturan menampilkan opsi per grup dengan nilai default', function () {
    $response = $this->actingAs($this->superAdmin)
        ->get(route('setting.themes.opt', $this->tema->id));

    $response->assertOk();
    $response->assertSee('Warna Utama');
    $response->assertSee('Logo Situs');
    $response->assertSee('Email Kontak');
    $response->assertSee('Tampilan');
    $response->assertSee('#3c8dbc');
});

test('simpan pengaturan menyimpan nilai baru dan halaman berikutnya menampilkannya', function () {
    $response = $this->actingAs($this->superAdmin)
        ->put(route('setting.themes.opt.update', $this->tema->id), [
            'opsi' => [
                'warna_utama' => '#ff0000',
                'email_kontak' => 'info@desa.test',
            ],
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');
    expect($this->tema->fresh()->options['warna_utama'])->toBe('#ff0000');

    $this->actingAs($this->superAdmin)
        ->get(route('setting.themes.opt', $this->tema->id))
        ->assertSee('#ff0000');
});
