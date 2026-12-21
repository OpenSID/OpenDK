<?php

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CompleteProfile;
use App\Http\Middleware\GlobalShareMiddleware;
use App\Models\CacheKey;
use App\Models\User;
use App\Services\BuildInfoService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Models\Permission;

/*
|--------------------------------------------------------------------------
| Versi Aplikasi dan Diagnosis Cache (#1883)
|--------------------------------------------------------------------------
|
| Info Sistem menampilkan versi, commit, dan waktu build; halaman Cache
| menampilkan diagnosis cache tanpa membocorkan nilai rahasia.
|
*/

beforeEach(function () {
    $this->withoutMiddleware([
        Authenticate::class,
        RoleMiddleware::class,
        PermissionMiddleware::class,
        CompleteProfile::class,
        GlobalShareMiddleware::class,
    ]);

    // action_permission memeriksa izin granular (.view) bila ada; @can di Blade memeriksa izin utama.
    $izin = ['access.setting.info_sistem', 'access.setting.info_sistem.view'];
    foreach ($izin as $nama) {
        Permission::findOrCreate($nama, 'web');
    }
    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo($izin);
    $this->actingAs($this->admin);

    config(['app.version' => 'v2612.0.1']);
    $this->dir = storage_path('framework/testing/versi-' . uniqid());
    File::ensureDirectoryExists($this->dir . '/bootstrap/cache');
    File::put($this->dir . '/bootstrap/cache/build-info.json', json_encode([
        'version' => 'v2612.0.1',
        'commit' => 'abc1234def5678',
        'built_at' => '2026-12-21T03:00:00+00:00',
    ]));
    app()->instance(BuildInfoService::class, new BuildInfoService($this->dir));

    CacheKey::query()->delete();
});

afterEach(function () {
    File::deleteDirectory($this->dir);
});

it('menampilkan tab versi aplikasi di info sistem', function () {
    $this->get(route('setting.info-sistem'))
        ->assertOk()
        ->assertSee('Versi Aplikasi')
        ->assertSee('v2612.0.1')
        ->assertSee('abc1234')
        ->assertSee('21-12-2026 10:00:00')
        ->assertSee('Berkas identitas build');
});

it('menolak pengguna tanpa izin info sistem', function (string $nama) {
    $this->actingAs(User::factory()->create());

    $this->get(route($nama))
        ->assertForbidden()
        ->assertDontSee('abc1234');
})->with(['setting.info-sistem', 'setting.cache.index']);

it('menampilkan diagnosis cache di halaman cache', function () {
    CacheKey::create(['key' => 'artikel:api:1', 'prefix' => 'artikel:api', 'group' => 'artikel']);
    CacheKey::create(['key' => 'artikel:api:2', 'prefix' => 'artikel:api', 'group' => 'artikel']);

    $this->get(route('setting.cache.index'))
        ->assertOk()
        ->assertSee('Diagnosis Cache')
        ->assertSee('Config cache')
        ->assertSee('OPcache')
        ->assertSee('artikel:api')
        ->assertSee('abc1234')
        ->assertSee('Hapus Cache Kedaluwarsa');
});

it('halaman diagnosis cache tidak membocorkan nilai rahasia', function () {
    config([
        'cache.default' => 'file',
        'database.redis.cache.password' => 'rahasia-redis-123',
    ]);
    CacheKey::create(['key' => 'artikel:api:token-rahasia', 'prefix' => 'artikel:api']);

    $html = $this->get(route('setting.cache.index'))->assertOk()->getContent();

    expect($html)->not->toContain((string) config('app.key'))
        ->not->toContain('rahasia-redis-123')
        ->not->toContain('token-rahasia')
        ->not->toContain((string) config('cache.stores.file.path'));

    $passwordDb = (string) config('database.connections.' . config('database.default') . '.password');

    if ($passwordDb !== '') {
        expect($html)->not->toContain($passwordDb);
    }
});

it('halaman info sistem dan cache dilindungi izin info sistem', function (string $nama) {
    expect(Route::getRoutes()->getByName($nama)->gatherMiddleware())
        ->toContain('action_permission:access.setting.info_sistem');
})->with(['setting.info-sistem', 'setting.cache.index']);
