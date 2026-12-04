<?php

use App\Models\SettingAplikasi;
use App\Services\StatistikChartAnggaranDesaService;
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

it('anggaran: permintaan dengan parameter sama hanya dikirim sekali (cache)', function () {
    Http::fake([
        '*/api/v1/keuangan/summary*' => Http::response(['data' => [
            ['attributes' => ['template_uuid' => '4', 'uraian' => 'Pendapatan', 'anggaran' => 1000, 'parent_uuid' => null]],
        ]], 200),
    ]);

    $service = new StatistikChartAnggaranDesaService;
    $service->chart('Semua', 'Semua', 2024);
    $service->chart('Semua', 'Semua', 2024);

    Http::assertSentCount(1);
});
