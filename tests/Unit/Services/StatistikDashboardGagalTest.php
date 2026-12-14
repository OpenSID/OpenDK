<?php

use App\Models\SettingAplikasi;
use App\Services\StatistikPendudukService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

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

it('dashboard: ditandai gagal saat permintaan ke API gagal', function () {
    Http::fake(['*/api/v1/statistik-web/penduduk*' => Http::response(['message' => 'error'], 500)]);

    $ringkasan = (new StatistikPendudukService)->dashboard('Semua', 2024);

    expect($ringkasan['gagal'])->toBeTrue()
        ->and($ringkasan['total_penduduk'])->toBe(0);
});

it('dashboard: tidak ditandai gagal bila API menjawab tanpa data', function () {
    Http::fake(['*/api/v1/statistik-web/penduduk*' => Http::response(['data' => []], 200)]);

    $ringkasan = (new StatistikPendudukService)->dashboard('Semua', 2024);

    expect($ringkasan['gagal'])->toBeFalse();
});
