<?php

use App\Models\CacheKey;
use App\Services\CacheService;
use Illuminate\Support\Facades\Cache;

/*
|--------------------------------------------------------------------------
| cache:clear-api (#1882)
|--------------------------------------------------------------------------
|
| Pengganti flush total saat deploy: hanya cache API yang tercatat di
| cache_keys yang dihapus; cadangan API gabungan dan cache lain tetap ada.
|
*/

beforeEach(function () {
    Cache::flush();
    CacheKey::query()->delete();
});

it('menghapus cache API yang tercatat dan membiarkan cache lain', function () {
    $cache = app(CacheService::class);
    $cache->put('faq:api:index', 'faq', 3600, 'faq:api');
    $cache->put('desa:api:index', 'desa', 3600, 'desa:api');
    Cache::put('apigab:abc123:stale', ['cadangan'], 3600);
    Cache::put('setting', ['nama' => 'OpenDK'], 3600);

    $this->artisan('cache:clear-api')
        ->expectsOutputToContain('Cache API dihapus: 2 kunci.')
        ->assertSuccessful();

    expect(Cache::has('faq:api:index'))->toBeFalse()
        ->and(Cache::has('desa:api:index'))->toBeFalse()
        ->and(CacheKey::count())->toBe(0)
        ->and(Cache::get('apigab:abc123:stale'))->toBe(['cadangan'])
        ->and(Cache::get('setting'))->toBe(['nama' => 'OpenDK']);
});

it('mencatat ulang kunci yang di-cache setelah pembersihan', function () {
    $cache = app(CacheService::class);
    $cache->put('faq:api:index', 'lama', 3600, 'faq:api');

    $this->artisan('cache:clear-api')->assertSuccessful();
    $cache->put('faq:api:index', 'baru', 3600, 'faq:api');

    expect(CacheKey::where('key', 'faq:api:index')->exists())->toBeTrue();
});
