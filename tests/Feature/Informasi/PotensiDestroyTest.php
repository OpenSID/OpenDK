<?php

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CompleteProfile;
use App\Http\Middleware\GlobalShareMiddleware;
use App\Models\Potensi;
use App\Models\SettingAplikasi;
use App\Models\TipePotensi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->withViewErrors([]);
    $this->withoutMiddleware([
        Authenticate::class,
        RoleMiddleware::class,
        PermissionMiddleware::class,
        CompleteProfile::class,
        GlobalShareMiddleware::class,
    ]);
    SettingAplikasi::updateOrCreate(
        ['key' => 'sinkronisasi_database_gabungan'],
        ['value' => '0']
    );

    $this->kategori = TipePotensi::create([
        'nama_kategori' => 'Kategori Hapus Test',
        'slug' => 'kategori-hapus-test',
    ]);
});

test('hapus potensi dengan berkas gambar yang tidak ada tetap redirect ke daftar potensi dengan pesan sukses', function () {
    $potensi = Potensi::create([
        'kategori_id' => $this->kategori->id,
        'nama_potensi' => 'Potensi Tanpa Berkas',
        'deskripsi' => 'Deskripsi',
        'lokasi' => 'Lokasi',
        'file_gambar' => 'storage/potensi_kecamatan/tidak-ada-'.uniqid().'.png',
        'long' => null,
        'lat' => null,
    ]);

    $response = $this->delete(route('informasi.potensi.destroy', $potensi->id));

    $response->assertRedirect(route('informasi.potensi.index'));
    $response->assertSessionHas('success', 'Potensi Berhasil dihapus!');
    $response->assertSessionMissing('error');
    $this->assertDatabaseMissing('das_potensi', ['id' => $potensi->id]);
});

test('hapus potensi menghapus berkas gambar dari disk', function () {
    $relative = 'storage/potensi_kecamatan/test-hapus-'.uniqid().'.png';
    $absolute = base_path('public/'.$relative);
    File::ensureDirectoryExists(dirname($absolute));
    File::put($absolute, 'png');

    $potensi = Potensi::create([
        'kategori_id' => $this->kategori->id,
        'nama_potensi' => 'Potensi Dengan Berkas',
        'deskripsi' => 'Deskripsi',
        'lokasi' => 'Lokasi',
        'file_gambar' => $relative,
        'long' => null,
        'lat' => null,
    ]);

    $response = $this->delete(route('informasi.potensi.destroy', $potensi->id));

    $response->assertRedirect(route('informasi.potensi.index'));
    $response->assertSessionHas('success', 'Potensi Berhasil dihapus!');
    expect(File::exists($absolute))->toBeFalse();
    $this->assertDatabaseMissing('das_potensi', ['id' => $potensi->id]);
});
