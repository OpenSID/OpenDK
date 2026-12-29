<?php

use App\Services\BuildInfoService;
use Illuminate\Support\Facades\File;

/*
|--------------------------------------------------------------------------
| opendk:build-info dan opendk:diagnosa-cache (#1883)
|--------------------------------------------------------------------------
|
| build-info mencatat versi, commit, dan waktu build saat deploy;
| diagnosa-cache menampilkan identitas build dan status cache di CLI.
|
*/

beforeEach(function () {
    config(['app.version' => 'v2612.0.1']);
    $this->dir = storage_path('framework/testing/build-cmd-' . uniqid());
    File::ensureDirectoryExists($this->dir);
    $this->service = new BuildInfoService($this->dir);
    app()->instance(BuildInfoService::class, $this->service);
});

afterEach(function () {
    File::deleteDirectory($this->dir);
});

it('menulis berkas identitas build dengan commit dari opsi', function () {
    $this->artisan('opendk:build-info', ['--commit' => 'ABC1234DEF'])
        ->expectsOutputToContain('v2612.0.1 (abc1234)')
        ->assertSuccessful();

    $data = json_decode(File::get($this->service->buildFilePath()), true);

    expect($data['version'])->toBe('v2612.0.1')
        ->and($data['commit'])->toBe('abc1234def')
        ->and($data['built_at'])->not->toBeEmpty()
        ->and($this->service->get()['source'])->toBe(BuildInfoService::SUMBER_BUILD);
});

it('mengambil commit dari .git bila opsi commit kosong', function () {
    File::ensureDirectoryExists($this->dir . '/.git');
    File::put($this->dir . '/.git/HEAD', str_repeat('ab', 20));

    $this->artisan('opendk:build-info')->assertSuccessful();

    expect(json_decode(File::get($this->service->buildFilePath()), true)['commit'])->toBe(str_repeat('ab', 20));
});

it('menolak nilai commit yang tidak valid', function () {
    $this->artisan('opendk:build-info', ['--commit' => 'abc; rm -rf /'])
        ->expectsOutputToContain('SHA heksadesimal')
        ->assertExitCode(2);

    expect(File::exists($this->service->buildFilePath()))->toBeFalse();
});

it('menghapus berkas identitas build dengan opsi hapus', function () {
    $this->artisan('opendk:build-info', ['--commit' => 'abc1234'])->assertSuccessful();
    $this->artisan('opendk:build-info', ['--hapus' => true])->assertSuccessful();

    expect(File::exists($this->service->buildFilePath()))->toBeFalse();
});

it('menampilkan diagnosis cache di CLI', function () {
    config(['cache.default' => 'array']);
    $this->artisan('opendk:build-info', ['--commit' => 'abc1234'])->assertSuccessful();

    $this->artisan('opendk:diagnosa-cache', ['--berkas' => true])
        ->expectsOutputToContain('abc1234')
        ->expectsOutputToContain('array / array')
        ->expectsOutputToContain('bukan driver file')
        ->assertSuccessful();
});
