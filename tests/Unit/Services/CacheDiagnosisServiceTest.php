<?php

use App\Models\CacheKey;
use App\Services\CacheDiagnosisService;
use Illuminate\Support\Carbon;

/*
|--------------------------------------------------------------------------
| Diagnosis cache (#1883)
|--------------------------------------------------------------------------
|
| Ringkasan status cache untuk admin: hanya nama driver dan angka agregat,
| tanpa nilai rahasia maupun nama kunci cache mentah.
|
*/

beforeEach(function () {
    CacheKey::query()->delete();
});

it('meringkas cache_keys per prefix dan per grup', function () {
    CacheKey::insert([
        ['key' => 'artikel:api:1', 'prefix' => 'artikel:api', 'group' => 'artikel', 'created_at' => Carbon::parse('2026-12-01 08:00:00')],
        ['key' => 'artikel:api:2', 'prefix' => 'artikel:api', 'group' => 'artikel', 'created_at' => Carbon::parse('2026-12-10 08:00:00')],
        ['key' => 'desa:api:1', 'prefix' => 'desa:api', 'group' => null, 'created_at' => Carbon::parse('2026-12-20 08:00:00')],
    ]);

    $hasil = (new CacheDiagnosisService)->cacheKeys();

    expect($hasil['total'])->toBe(3)
        ->and($hasil['tertua']->format('Y-m-d H:i'))->toBe('2026-12-01 08:00')
        ->and($hasil['terbaru']->format('Y-m-d H:i'))->toBe('2026-12-20 08:00')
        ->and($hasil['per_prefix'][0]['nama'])->toBe('artikel:api')
        ->and($hasil['per_prefix'][0]['jumlah'])->toBe(2)
        ->and($hasil['per_prefix'][0]['terbaru']->format('Y-m-d'))->toBe('2026-12-10')
        ->and($hasil['per_prefix'][1]['nama'])->toBe('desa:api')
        ->and(collect($hasil['per_group'])->pluck('jumlah', 'nama')->all())->toBe(['artikel' => 2, '' => 1]);
});

it('mengembalikan ringkasan kosong bila cache_keys belum berisi', function () {
    $hasil = (new CacheDiagnosisService)->cacheKeys();

    expect($hasil['total'])->toBe(0)
        ->and($hasil['tertua'])->toBeNull()
        ->and($hasil['per_prefix'])->toBe([])
        ->and($hasil['per_group'])->toBe([]);
});

it('melaporkan driver, status cache framework, dan OPcache tanpa error', function () {
    config(['cache.default' => 'array']);

    $hasil = (new CacheDiagnosisService)->get();

    expect($hasil['driver'])->toBe(['store' => 'array', 'driver' => 'array'])
        ->and($hasil['framework'])->toHaveKeys(['config', 'route', 'event'])
        ->and($hasil['framework']['config'])->toBeBool()
        ->and($hasil['opcache'])->toHaveKeys(['tersedia', 'aktif']);
});

it('tidak memuat nilai rahasia maupun path server', function () {
    config([
        'cache.default' => 'redis',
        'database.redis.cache.password' => 'rahasia-redis-123',
        'database.redis.cache.host' => 'redis.internal.lan',
    ]);
    CacheKey::create(['key' => 'artikel:api:token-rahasia', 'prefix' => 'artikel:api']);

    $keluaran = json_encode((new CacheDiagnosisService)->get());

    expect($keluaran)->not->toContain('rahasia-redis-123')
        ->not->toContain('redis.internal.lan')
        ->not->toContain('token-rahasia')
        ->not->toContain((string) config('app.key'))
        ->not->toContain(str_replace('/', '\/', storage_path()));
});

it('hanya menghitung berkas cache untuk driver file', function () {
    config(['cache.default' => 'array']);

    expect((new CacheDiagnosisService)->jumlahBerkasCache())->toBeNull();
});
