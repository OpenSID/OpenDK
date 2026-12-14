<?php

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CompleteProfile;
use App\Http\Middleware\GlobalShareMiddleware;
use App\Models\SettingAplikasi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

uses(DatabaseTransactions::class);

function barisRingkasanDesaFeature(string $kodeDesa, string $id, int $jumlah): array
{
    return [
        'type' => 'statistik-penduduk',
        'id' => $id,
        'attributes' => ['kode_desa' => $kodeDesa, 'jumlah' => $jumlah, 'kategori' => 'jenis-kelamin'],
    ];
}

beforeEach(function () {
    $this->withoutMiddleware([
        Authenticate::class,
        RoleMiddleware::class,
        PermissionMiddleware::class,
        CompleteProfile::class,
        GlobalShareMiddleware::class,
    ]);
    Cache::flush();
    config(['profil.kecamatan_id' => '640106']);
    config([
        'http.api_gabungan_cache_ttl' => 3600,
        'http.api_gabungan_cache_ttl_historis' => 86400,
    ]);
    SettingAplikasi::updateOrCreate(['key' => 'api_server_database_gabungan'], ['value' => 'http://localhost:8000']);
    SettingAplikasi::updateOrCreate(['key' => 'api_key_database_gabungan'], ['value' => 'kunci-uji']);
    SettingAplikasi::updateOrCreate(['key' => 'sinkronisasi_database_gabungan'], ['value' => '1']);
});

it('ringkasan-desa: mengembalikan satu baris per desa dengan total, lk, dan pr', function () {
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::response(['data' => [
            barisRingkasanDesaFeature('3301012001', '88888', 22),
            barisRingkasanDesaFeature('3301012001', '1', 10),
            barisRingkasanDesaFeature('3301012001', '2', 12),
        ]], 200),
    ]);

    $response = $this->getJson('/api/frontend/v1/statistik-penduduk/ringkasan-desa?tahun=2024');

    $response->assertOk()
        ->assertJsonPath('meta.tahun', 2024)
        ->assertJsonPath('data.0.type', 'statistik-penduduk-desa')
        ->assertJsonPath('data.0.id', '3301012001')
        ->assertJsonPath('data.0.attributes.kode_desa', '3301012001')
        ->assertJsonPath('data.0.attributes.total', 22)
        ->assertJsonPath('data.0.attributes.lk', 10)
        ->assertJsonPath('data.0.attributes.pr', 12);

    Http::assertSentCount(1);
});

it('ringkasan-desa: tahun default adalah tahun berjalan', function () {
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::response(['data' => []], 200),
    ]);

    $this->getJson('/api/frontend/v1/statistik-penduduk/ringkasan-desa')
        ->assertOk()
        ->assertJsonPath('meta.tahun', (int) date('Y'));
});

it('ringkasan-desa: kegagalan API memberi tanda parsial dan tidak disimpan ke cache', function () {
    // Permintaan pertama: 429 lalu 429 saat retry. Permintaan kedua: API sudah pulih.
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::sequence()
            ->push(['message' => 'Too Many Requests'], 429)
            ->push(['message' => 'Too Many Requests'], 429)
            ->push(['data' => [barisRingkasanDesaFeature('3301012001', '88888', 9)]], 200),
    ]);

    $this->getJson('/api/frontend/v1/statistik-penduduk/ringkasan-desa?tahun=2024')
        ->assertOk()
        ->assertHeader('X-Statistik-Parsial', '1')
        ->assertJsonPath('data', []);

    $this->getJson('/api/frontend/v1/statistik-penduduk/ringkasan-desa?tahun=2024')
        ->assertOk()
        ->assertHeaderMissing('X-Statistik-Parsial')
        ->assertJsonPath('data.0.attributes.total', 9);
});
