<?php

use App\Services\StatistikChartTingkatPendidikanService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Membuka method private layanan pendidikan untuk menguji jalur cache dan jalur request.
 */
class StatistikDerivasiCacheTestService extends StatistikChartTingkatPendidikanService
{
    public function spesifik(string $did, int $tahun): array
    {
        $metode = new ReflectionMethod(StatistikChartTingkatPendidikanService::class, 'dataGabunganSpesifik');
        $metode->setAccessible(true);

        return $metode->invoke($this, $did, $tahun);
    }

    public function ambilPerDesa(int $tahun): array
    {
        return $this->apiCached('/api/v1/statistik-web/penduduk', [
            'filter[id]' => 'pendidikan-dalam-kk',
            'filter[tahun]' => $tahun,
            'filter[kode_kecamatan]' => config('profil.kecamatan_id'),
            'filter[group_by]' => 'desa',
        ]);
    }
}

function barisDesaUji(string $kodeDesa, int $tamatSd): array
{
    return [
        ['type' => 'statistik-penduduk', 'id' => '1', 'attributes' => ['nama' => 'TAMAT SD / SEDERAJAT', 'jumlah' => $tamatSd, 'kode_desa' => $kodeDesa]],
        ['type' => 'statistik-penduduk', 'id' => '66666', 'attributes' => ['nama' => 'JUMLAH', 'jumlah' => $tamatSd, 'kode_desa' => $kodeDesa]],
    ];
}

beforeEach(function () {
    Cache::flush();
    config(['profil.kecamatan_id' => '640106']);
    config([
        'http.api_gabungan_cache_ttl' => 3600,
        'http.api_gabungan_cache_ttl_historis' => 86400,
    ]);
    \App\Models\SettingAplikasi::updateOrCreate(['key' => 'api_server_database_gabungan'], ['value' => 'http://localhost:8000']);
    \App\Models\SettingAplikasi::updateOrCreate(['key' => 'api_key_database_gabungan'], ['value' => 'kunci-uji']);
    \App\Models\SettingAplikasi::updateOrCreate(['key' => 'sinkronisasi_database_gabungan'], ['value' => '1']);
});

it('pendidikan desa X tahun Y diambil dari cache group_by=desa tanpa request baru', function () {
    $tahun = (int) date('Y') - 1;
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::response(['data' => array_merge(
            barisDesaUji('3301', 4),
            barisDesaUji('3302', 9),
        )], 200),
    ]);

    $layanan = new StatistikDerivasiCacheTestService;
    $layanan->ambilPerDesa($tahun); // mengisi cache seperti tampilan "Semua desa"
    Http::assertSentCount(1);

    $hasil = $layanan->spesifik('3302', $tahun);

    Http::assertSentCount(1); // tidak ada request tambahan
    expect($hasil)->toHaveCount(1)
        ->and($hasil[0]['year'])->toBe($tahun)
        ->and($hasil[0]['tamat_sd'])->toBe(9);
});

it('pendidikan desa X tahun Y tanpa cache: tetap mengirim request spesifik', function () {
    $tahun = (int) date('Y') - 1;
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::response(['data' => barisDesaUji('3301', 2)], 200),
    ]);

    $hasil = (new StatistikDerivasiCacheTestService)->spesifik('3301', $tahun);

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => str_contains(urldecode($request->url()), 'filter[desa]=3301'));
    expect($hasil[0]['tamat_sd'])->toBe(2);
});

it('pendidikan desa X tahun Y: cache ada tetapi desa tidak termuat, jatuh ke request spesifik', function () {
    $tahun = (int) date('Y') - 1;
    Http::fake([
        '*/api/v1/statistik-web/penduduk*' => Http::response(['data' => barisDesaUji('3301', 5)], 200),
    ]);

    $layanan = new StatistikDerivasiCacheTestService;
    $layanan->ambilPerDesa($tahun);
    Http::assertSentCount(1);

    $hasil = $layanan->spesifik('3399', $tahun);

    Http::assertSentCount(2);
    expect($hasil)->toHaveCount(1);
});
