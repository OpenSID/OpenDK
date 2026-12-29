<?php

use Illuminate\Support\Facades\Http;

/*
|--------------------------------------------------------------------------
| opendk:cek-aset (#1883)
|--------------------------------------------------------------------------
|
| Pemeriksaan pasca-deploy: HTML beranda harus merujuk aset yang ada di
| manifest rilis, dan semua aset di manifest harus dapat diunduh.
|
*/

beforeEach(function () {
    $manifest = json_decode(file_get_contents(public_path('themes/opendk/default/build/manifest.json')), true);
    $this->cssTema = $manifest['themes/opendk/default/resources/css/custom.css']['file'];
    $this->base = 'http://opendk.uji';
});

function berandaDenganAset(string $href): string
{
    return '<html><head><link rel="stylesheet" href="' . $href . '"></head><body></body></html>';
}

it('lulus bila HTML beranda merujuk aset terbaru dan semua aset tersedia', function () {
    Http::fake([
        $this->base . '/' => Http::response(berandaDenganAset("{$this->base}/themes/opendk/default/build/{$this->cssTema}")),
        $this->base . '/*' => Http::response('', 200),
    ]);

    $this->artisan('opendk:cek-aset', ['--url' => $this->base])
        ->expectsOutputToContain('Aset sesuai rilis')
        ->assertSuccessful();

    Http::assertSent(fn ($request) => $request->method() === 'HEAD'
        && str_ends_with($request->url(), '/themes/opendk/default/build/' . $this->cssTema));
    Http::assertSent(fn ($request) => $request->method() === 'HEAD'
        && str_contains($request->url(), '/build/assets/admin-'));
});

it('gagal bila HTML beranda masih merujuk aset lama', function () {
    Http::fake([
        $this->base . '/' => Http::response(berandaDenganAset('/themes/opendk/default/build/assets/custom-LAMA1234.css')),
        $this->base . '/*' => Http::response('', 200),
    ]);

    $this->artisan('opendk:cek-aset', ['--url' => $this->base])
        ->expectsOutputToContain('Aset basi')
        ->assertFailed();
});

it('gagal bila ada aset manifest yang tidak dapat diunduh', function () {
    Http::fake([
        $this->base . '/' => Http::response(berandaDenganAset("/themes/opendk/default/build/{$this->cssTema}")),
        $this->base . '/build/*' => Http::response('', 404),
        $this->base . '/*' => Http::response('', 200),
    ]);

    $this->artisan('opendk:cek-aset', ['--url' => $this->base])
        ->expectsOutputToContain('Aset tidak dapat diunduh (404)')
        ->assertFailed();
});

it('gagal bila beranda tidak dapat dimuat', function () {
    Http::fake([
        $this->base . '/' => Http::response('error', 500),
        $this->base . '/*' => Http::response('', 200),
    ]);

    $this->artisan('opendk:cek-aset', ['--url' => $this->base])
        ->expectsOutputToContain('Beranda tidak dapat dimuat (500)')
        ->assertFailed();
});

it('menolak URL yang bukan http atau https', function () {
    Http::fake();

    $this->artisan('opendk:cek-aset', ['--url' => 'file:///etc/passwd'])
        ->expectsOutputToContain('URL tidak valid')
        ->assertExitCode(2);

    Http::assertNothingSent();
});
