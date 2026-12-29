<?php

use App\Models\SettingAplikasi;
use App\Services\StatistikPendudukService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function barisDashboardUji(string $kategori, string $id, string $nama, int $jumlah): array
{
    return [
        'type' => 'statistik-penduduk',
        'id' => $id,
        'attributes' => ['nama' => $nama, 'jumlah' => $jumlah, 'kategori' => $kategori],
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

it('dashboard: satu request untuk enam kategori dengan group_by=kategori', function () {
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::response(['data' => [
            barisDashboardUji('jenis-kelamin', '1', 'LAKI-LAKI', 10),
            barisDashboardUji('jenis-kelamin', '2', 'PEREMPUAN', 12),
            barisDashboardUji('jenis-kelamin', '88888', 'TOTAL', 22),
        ]], 200),
    ]);

    (new StatistikPendudukService)->dashboard('Semua', 2024);

    Http::assertSentCount(1);
    Http::assertSent(function ($request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        $filter = $query['filter'] ?? [];
        $kategori = explode(',', (string) ($filter['id'] ?? ''));

        return ($filter['group_by'] ?? null) === 'kategori'
            && ($filter['tahun'] ?? null) === '2024'
            && in_array('penyandang-cacat', $kategori, true)
            && in_array('akta-nikah', $kategori, true)
            && in_array('status-perkawinan', $kategori, true);
    });
});

it('dashboard: memetakan baris per kategori ke ringkasan', function () {
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::response(['data' => [
            barisDashboardUji('jenis-kelamin', '1', 'LAKI-LAKI', 10),
            barisDashboardUji('jenis-kelamin', '2', 'PEREMPUAN', 12),
            barisDashboardUji('jenis-kelamin', '88888', 'TOTAL', 22),
            barisDashboardUji('ktp', '66666', 'JUMLAH', 25),
            barisDashboardUji('ktp', '88888', 'TOTAL', 40),
        ]], 200),
    ]);

    $ringkasan = (new StatistikPendudukService)->dashboard('Semua', 2024);

    expect($ringkasan['total_penduduk'])->toBe(22)
        ->and($ringkasan['total_lakilaki'])->toBe(10)
        ->and($ringkasan['total_perempuan'])->toBe(12)
        ->and($ringkasan['ktp_wajib'])->toBe(40)
        ->and($ringkasan['ktp_terpenuhi'])->toBe(25);
});
