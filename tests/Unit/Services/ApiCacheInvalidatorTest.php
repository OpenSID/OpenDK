<?php

use App\Models\ArtikelKategori;
use App\Models\CacheKey;
use App\Models\Faq;
use App\Models\Penduduk;
use App\Models\User;
use App\Services\ApiCacheInvalidator;
use App\Services\CacheService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/*
|--------------------------------------------------------------------------
| ApiCacheInvalidator (#1882)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    Cache::flush();
    CacheKey::query()->delete();
    $this->cache = app(CacheService::class);
});

it('membersihkan semua prefix yang dipetakan untuk model dan membiarkan prefix lain', function () {
    $this->cache->put('kategori:api:index', 'kategori', 3600, 'kategori:api');
    $this->cache->put('artikel:api:index', 'artikel', 3600, 'artikel:api');
    $this->cache->put('faq:api:index', 'faq', 3600, 'faq:api');

    app(ApiCacheInvalidator::class)->bersihkan(ArtikelKategori::class);

    expect(Cache::has('kategori:api:index'))->toBeFalse()
        ->and(Cache::has('artikel:api:index'))->toBeFalse()
        ->and(Cache::has('faq:api:index'))->toBeTrue()
        ->and(CacheKey::pluck('key')->all())->toBe(['faq:api:index']);
});

it('menghapus kunci tambahan yang tidak memakai prefix API', function () {
    Cache::put('yearList:lokal', '2019', 3600);
    $this->cache->put('statistikPenduduk:api:listYear', 'tahun', 3600, 'statistikPenduduk:api');

    app(ApiCacheInvalidator::class)->bersihkan(Penduduk::class);

    expect(Cache::has('yearList:lokal'))->toBeFalse()
        ->and(Cache::has('statistikPenduduk:api:listYear'))->toBeFalse();
});

it('mengikuti prefix dari konfigurasi (override env)', function () {
    config(['theme-api.faq.cache_prefix' => 'faq-kustom:api']);
    $this->cache->put('faq-kustom:api:index', 'faq', 3600, 'faq-kustom:api');

    expect(app(ApiCacheInvalidator::class)->prefixes(Faq::class))->toBe(['faq-kustom:api']);

    app(ApiCacheInvalidator::class)->bersihkan(Faq::class);

    expect(Cache::has('faq-kustom:api:index'))->toBeFalse();
});

it('tidak melakukan apa pun untuk model di luar peta', function () {
    $this->cache->put('faq:api:index', 'faq', 3600, 'faq:api');

    app(ApiCacheInvalidator::class)->bersihkan(User::class);

    expect(Cache::has('faq:api:index'))->toBeTrue();
});

it('menunda pembersihan sampai transaksi commit', function () {
    $this->cache->put('faq:api:index', 'faq', 3600, 'faq:api');

    DB::transaction(function () {
        app(ApiCacheInvalidator::class)->bersihkan(Faq::class);

        expect(Cache::has('faq:api:index'))->toBeTrue();
    });

    expect(Cache::has('faq:api:index'))->toBeFalse();
});

it('tidak membersihkan apa pun bila transaksi dibatalkan', function () {
    $this->cache->put('faq:api:index', 'faq', 3600, 'faq:api');

    try {
        DB::transaction(function () {
            app(ApiCacheInvalidator::class)->bersihkan(Faq::class);

            throw new RuntimeException('batal');
        });
    } catch (RuntimeException) {
        //
    }

    expect(Cache::has('faq:api:index'))->toBeTrue();
});

it('tidak melempar exception bila pembersihan cache gagal', function () {
    $gagal = Mockery::mock(CacheService::class);
    $gagal->shouldReceive('removeCachePrefix')->andThrow(new RuntimeException('cache mati'));
    app()->instance(CacheService::class, $gagal);
    Log::spy();

    app(ApiCacheInvalidator::class)->bersihkan(Faq::class);

    Log::shouldHaveReceived('error')->once();
});
