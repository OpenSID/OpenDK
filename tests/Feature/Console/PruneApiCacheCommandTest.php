<?php

use App\Models\CacheKey;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/*
|--------------------------------------------------------------------------
| cache:prune-api
|--------------------------------------------------------------------------
|
| Menghapus berkas cache file yang sudah kedaluwarsa dan baris cache_keys
| yang entri cache-nya sudah tidak ada, agar disk dan tabel tidak tumbuh
| tanpa batas.
|
*/

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->cacheDir = storage_path('framework/testing/cache-prune-' . uniqid());

    config([
        'cache.default' => 'file',
        'cache.stores.file.path' => $this->cacheDir,
    ]);
    app('cache')->purge('file');

    CacheKey::query()->delete();
});

afterEach(function () {
    File::deleteDirectory($this->cacheDir);
    Carbon::setTestNow();
});

it('menghapus berkas cache kedaluwarsa dan menyimpan yang masih berlaku', function () {
    Carbon::setTestNow(now()->subHours(2));
    Cache::put('expired-key', 'lama', 60);
    Carbon::setTestNow();

    Cache::put('valid-key', 'baru', 3600);

    expect(File::allFiles($this->cacheDir))->toHaveCount(2);

    $this->artisan('cache:prune-api')->assertSuccessful();

    expect(File::allFiles($this->cacheDir))->toHaveCount(1)
        ->and(Cache::get('valid-key'))->toBe('baru');
});

it('menghapus baris cache_keys yang entri cache-nya sudah tidak ada', function () {
    Carbon::setTestNow(now()->subHours(2));
    Cache::put('expired-key', 'lama', 60);
    Carbon::setTestNow();

    Cache::put('valid-key', 'baru', 3600);

    CacheKey::create(['key' => 'expired-key', 'prefix' => 'artikel:api']);
    CacheKey::create(['key' => 'valid-key', 'prefix' => 'artikel:api']);
    CacheKey::create(['key' => 'never-cached', 'prefix' => 'artikel:api']);

    $this->artisan('cache:prune-api')->assertSuccessful();

    expect(CacheKey::pluck('key')->all())->toBe(['valid-key']);
});

it('tidak menghapus apa pun saat semua entri masih berlaku', function () {
    Cache::put('valid-key', 'baru', 3600);
    CacheKey::create(['key' => 'valid-key', 'prefix' => 'artikel:api']);

    $this->artisan('cache:prune-api')->assertSuccessful();

    expect(File::allFiles($this->cacheDir))->toHaveCount(1)
        ->and(CacheKey::count())->toBe(1);
});
