<?php

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CompleteProfile;
use App\Http\Middleware\GlobalShareMiddleware;
use App\Models\CacheKey;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

/*
|--------------------------------------------------------------------------
| Pembersihan Cache dari Menu Pengaturan
|--------------------------------------------------------------------------
|
| Admin dapat membersihkan cache API yang kedaluwarsa tanpa harus
| menjalankan scheduler Laravel lewat cron di server.
|
*/

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->withoutMiddleware([
        Authenticate::class,
        RoleMiddleware::class,
        PermissionMiddleware::class,
        CompleteProfile::class,
        GlobalShareMiddleware::class,
    ]);

    $this->cacheDir = storage_path('framework/testing/cache-maintenance-' . uniqid());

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

it('menampilkan halaman pembersihan cache', function () {
    $this->get(route('setting.cache.index'))
        ->assertOk()
        ->assertSee('Pembersihan Cache');
});

it('membersihkan berkas dan baris cache kedaluwarsa dari halaman pengaturan', function () {
    Carbon::setTestNow(now()->subHours(2));
    Cache::put('expired-key', 'lama', 60);
    Carbon::setTestNow();

    Cache::put('valid-key', 'baru', 3600);
    CacheKey::create(['key' => 'expired-key', 'prefix' => 'artikel:api']);
    CacheKey::create(['key' => 'valid-key', 'prefix' => 'artikel:api']);

    $this->post(route('setting.cache.prune'))
        ->assertRedirect()
        ->assertSessionHas('success');

    // Request halaman bisa menulis cache lain (berlaku lama), jadi yang diperiksa adalah
    // tidak adanya berkas kedaluwarsa, bukan jumlah berkas secara keseluruhan.
    $expiredLeft = collect(File::allFiles($this->cacheDir))
        ->filter(fn ($file) => (int) substr(File::get($file->getPathname()), 0, 10) <= now()->getTimestamp());

    expect($expiredLeft)->toBeEmpty()
        ->and(CacheKey::pluck('key')->all())->toBe(['valid-key'])
        ->and(Cache::get('valid-key'))->toBe('baru');
});

it('route pembersihan cache dilindungi izin info sistem', function () {
    $route = Route::getRoutes()->getByName('setting.cache.prune');

    expect($route->gatherMiddleware())->toContain('action_permission:access.setting.info_sistem');
});
