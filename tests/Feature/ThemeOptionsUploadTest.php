<?php

use App\Models\Themes;
use App\Models\User;
use Database\Seeders\RoleSpatieSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->seed(RoleSpatieSeeder::class);

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole('super-admin');

    scan_themes();
    $this->tema = Themes::where('vendor', 'opendk')->where('name', 'default')->firstOrFail();
});

test('logo valid tersimpan lewat FileUploadService dan path-nya masuk options', function () {
    $this->actingAs($this->superAdmin)
        ->put(route('setting.themes.opt.update', $this->tema->id), [
            'opsi' => ['logo_situs' => UploadedFile::fake()->image('logo.png')],
        ])
        ->assertRedirect();

    $path = $this->tema->fresh()->options['logo_situs'];

    expect($path)->toBeString()->not->toBeEmpty();
    Storage::disk('public')->assertExists($path);
});

test('mengganti logo menghapus berkas lama', function () {
    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->tema->id), [
        'opsi' => ['logo_situs' => UploadedFile::fake()->image('lama.png')],
    ]);
    $lama = $this->tema->fresh()->options['logo_situs'];

    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->tema->id), [
        'opsi' => ['logo_situs' => UploadedFile::fake()->image('baru.png')],
    ]);

    Storage::disk('public')->assertMissing($lama);
    Storage::disk('public')->assertExists($this->tema->fresh()->options['logo_situs']);
});

test('berkas non-gambar untuk logo ditolak', function () {
    $this->actingAs($this->superAdmin)
        ->put(route('setting.themes.opt.update', $this->tema->id), [
            'opsi' => ['logo_situs' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf')],
        ])
        ->assertSessionHasErrors('opsi.logo_situs');

    expect($this->tema->fresh()->options)->toBeNull();
});

test('nilai kosong untuk logo mengembalikan ke default dan menghapus berkas lama', function () {
    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->tema->id), [
        'opsi' => ['logo_situs' => UploadedFile::fake()->image('ada.png')],
    ]);
    $lama = $this->tema->fresh()->options['logo_situs'];

    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->tema->id), [
        'opsi' => ['logo_situs' => ''],
    ]);

    Storage::disk('public')->assertMissing($lama);
    expect($this->tema->fresh()->options['logo_situs'])->toBeNull();
});

test('checkbox hapus mengembalikan logo ke bawaan tema dan menghapus berkas', function () {
    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->tema->id), [
        'opsi' => ['logo_situs' => UploadedFile::fake()->image('ada.png')],
    ]);
    $path = $this->tema->fresh()->options['logo_situs'];

    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->tema->id), [
        'hapus' => ['logo_situs' => '1'],
    ]);

    Storage::disk('public')->assertMissing($path);
    expect($this->tema->fresh()->options['logo_situs'])->toBeNull();
});

test('hapus untuk opsi selain unggah diabaikan', function () {
    $this->tema->options = ['warna_utama' => '#123456'];
    $this->tema->save();

    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->tema->id), [
        'hapus' => ['warna_utama' => '1'],
    ]);

    expect($this->tema->fresh()->options['warna_utama'])->toBe('#123456');
});

test('berkas baru mengalahkan checkbox hapus pada submit yang sama', function () {
    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->tema->id), [
        'opsi' => ['logo_situs' => UploadedFile::fake()->image('lama.png')],
    ]);
    $lama = $this->tema->fresh()->options['logo_situs'];

    $this->actingAs($this->superAdmin)->put(route('setting.themes.opt.update', $this->tema->id), [
        'opsi' => ['logo_situs' => UploadedFile::fake()->image('baru.png')],
        'hapus' => ['logo_situs' => '1'],
    ]);

    $baru = $this->tema->fresh()->options['logo_situs'];
    expect($baru)->not->toBeNull()->not->toBe($lama);
    Storage::disk('public')->assertExists($baru);
    Storage::disk('public')->assertMissing($lama);
});
