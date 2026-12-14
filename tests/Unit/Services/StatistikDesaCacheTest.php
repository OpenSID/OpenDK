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

it('desa: daftar desa dengan parameter sama hanya diambil sekali (cache)', function () {
    Http::fake([
        '*/api/v1/wilayah/desa*' => Http::response(['data' => [
            ['attributes' => ['kode_desa' => '3201010001', 'nama_desa' => 'DESA UJI', 'sebutan_desa' => 'Desa']],
        ]], 200),
    ]);

    $service = new StatistikPendudukService;
    $filters = ['filter[kode_kecamatan]' => '320101'];
    $pertama = $service->desa($filters);
    $kedua = $service->desa($filters);

    Http::assertSentCount(1);
    expect($pertama->nama)->toBe('DESA UJI')
        ->and($kedua->nama)->toBe('DESA UJI');
});
