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
    $this->temaA = Themes::where('vendor', 'opendk')->where('name', 'default')->firstOrFail();
    $this->temaB = buatTemaFixture(json_encode([
        ['key' => 'warna_utama', 'judul' => 'Warna Utama', 'type' => 'color-picker', 'value' => '#000000', 'group' => 'Tampilan'],
    ]));
});

test('mengganti tema tidak mengubah nilai pengaturan tema sebelumnya', function () {
    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->temaA->id), [
        'opsi' => ['warna_utama' => '#aa0000', 'email_kontak' => 'a@desa.test'],
    ]);
    $nilaiA = $this->temaA->fresh()->options;

    // Pindah ke tema B, atur nilainya, lalu kembali ke A.
    $this->temaA->update(['active' => 0]);
    $this->temaB->update(['active' => 1]);
    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->temaB->id), [
        'opsi' => ['warna_utama' => '#00bb00'],
    ]);
    $this->temaB->update(['active' => 0]);
    $this->temaA->update(['active' => 1]);

    expect($this->temaA->fresh()->options)->toBe($nilaiA);
    expect(theme_option('warna_utama'))->toBe('#aa0000');
});

test('menyimpan pengaturan tema B tidak menyentuh baris tema A', function () {
    $this->temaA->options = ['warna_utama' => '#123456'];
    $this->temaA->save();

    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->temaB->id), [
        'opsi' => ['warna_utama' => '#00bb00'],
    ]);

    expect($this->temaA->fresh()->options)->toBe(['warna_utama' => '#123456']);
});
