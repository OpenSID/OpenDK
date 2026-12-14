<?php

use App\Models\SettingAplikasi;
use App\Services\StatistikPendudukService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();
    config(['profil.kecamatan_id' => '640106']);
    SettingAplikasi::updateOrCreate(['key' => 'api_server_database_gabungan'], ['value' => 'http://localhost:8000']);
    SettingAplikasi::updateOrCreate(['key' => 'api_key_database_gabungan'], ['value' => 'kunci-uji']);
    SettingAplikasi::updateOrCreate(['key' => 'sinkronisasi_database_gabungan'], ['value' => '1']);
});

it('minYear: kegagalan API tidak disimpan ke cache', function () {
    Http::fake([
        '*/api/v1/statistik-web/penduduk/tahun*' => Http::sequence()
            ->push(['message' => 'error'], 500)
            ->push(['tahun_awal' => 2020], 200),
    ]);

    $service = new StatistikPendudukService;
    $gagal = $service->minYear();
    $berhasil = $service->minYear();

    expect((int) $gagal)->toBe((int) date('Y'))
        ->and((int) $berhasil)->toBe(2020);
});

it('minYear: hasil sukses disimpan dan tidak meminta API lagi', function () {
    Http::fake([
        '*/api/v1/statistik-web/penduduk/tahun*' => Http::response(['tahun_awal' => 2020], 200),
    ]);

    $service = new StatistikPendudukService;
    $service->minYear();
    $service->minYear();

    Http::assertSentCount(1);
});

it('minYear: cache mode database gabungan memakai kunci terpisah dari mode lokal', function () {
    Http::fake([
        '*/api/v1/statistik-web/penduduk/tahun*' => Http::response(['tahun_awal' => 2020], 200),
    ]);

    (new StatistikPendudukService)->minYear();

    expect(Cache::has('yearList:gabungan'))->toBeTrue()
        ->and(Cache::has('yearList'))->toBeFalse();
});
