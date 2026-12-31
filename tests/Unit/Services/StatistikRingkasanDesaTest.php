<?php

use App\Models\SettingAplikasi;
use App\Services\StatistikPendudukService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function barisRingkasanDesaUji(string $kodeDesa, string $id, int $jumlah): array
{
    return [
        'type' => 'statistik-penduduk',
        'id' => $id,
        'attributes' => ['kode_desa' => $kodeDesa, 'jumlah' => $jumlah, 'kategori' => 'jenis-kelamin'],
    ];
}

beforeEach(function () {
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

it('ringkasan desa: satu request untuk semua desa dengan group_by=desa', function () {
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::response(['data' => []], 200),
    ]);

    (new StatistikPendudukService)->ringkasanPerDesa(2024);

    Http::assertSentCount(1);
    Http::assertSent(function ($request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        $filter = $query['filter'] ?? [];

        return ($filter['group_by'] ?? null) === 'desa'
            && ($filter['id'] ?? null) === 'jenis-kelamin'
            && ($filter['tahun'] ?? null) === '2024'
            && ($filter['kode_kecamatan'] ?? null) === '640106'
            && ! isset($filter['desa']);
    });
});

it('ringkasan desa: memetakan total, laki-laki, dan perempuan per kode desa', function () {
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::response(['data' => [
            barisRingkasanDesaUji('3301012001', '88888', 22),
            barisRingkasanDesaUji('3301012001', '1', 10),
            barisRingkasanDesaUji('3301012001', '2', 12),
            barisRingkasanDesaUji('3301012002', '88888', 50),
            barisRingkasanDesaUji('3301012002', '1', 25),
            barisRingkasanDesaUji('3301012002', '2', 25),
        ]], 200),
    ]);

    $hasil = (new StatistikPendudukService)->ringkasanPerDesa(2024);

    expect($hasil)->toBe([
        '3301012001' => ['kode_desa' => '3301012001', 'total' => 22, 'lk' => 10, 'pr' => 12],
        '3301012002' => ['kode_desa' => '3301012002', 'total' => 50, 'lk' => 25, 'pr' => 25],
    ]);
});

it('ringkasan desa: desa tanpa baris laki-laki/perempuan diisi nol', function () {
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::response(['data' => [
            barisRingkasanDesaUji('3301012001', '88888', 7),
        ]], 200),
    ]);

    $hasil = (new StatistikPendudukService)->ringkasanPerDesa(2024);

    expect($hasil['3301012001'])->toBe(['kode_desa' => '3301012001', 'total' => 7, 'lk' => 0, 'pr' => 0]);
});

it('ringkasan desa: respons gagal menghasilkan daftar kosong, bukan nol', function () {
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::response(['message' => 'Too Many Requests'], 429),
    ]);

    $hasil = (new StatistikPendudukService)->ringkasanPerDesa(2024);

    expect($hasil)->toBe([]);
});
