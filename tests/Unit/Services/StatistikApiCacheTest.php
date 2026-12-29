<?php

use App\Models\SettingAplikasi;
use App\Services\BaseApiService;
use Carbon\Carbon;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Service uji: membuka method protected BaseApiService dan menyuntikkan handler Guzzle palsu.
 */
class StatistikApiCacheTestService extends BaseApiService
{
    public function __construct(HandlerStack $stack)
    {
        parent::__construct();
        $this->guzzleHandler = $stack;
    }

    public function cached(string $endpoint, array $params = []): mixed
    {
        return $this->apiCached($endpoint, $params);
    }
}

function makeStatistikTestService(array $responses, array &$history): StatistikApiCacheTestService
{
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));

    return new StatistikApiCacheTestService($stack);
}

function statistikJson(array $data): Response
{
    return new Response(200, ['Content-Type' => 'application/json'], json_encode(['data' => $data]));
}

function statistikRequest(int $tahun): array
{
    return [
        'endpoint' => '/api/v1/statistik-web/penduduk',
        'query' => ['filter[id]' => 'jenis-kelamin', 'filter[tahun]' => $tahun, 'filter[kode_kecamatan]' => '640106'],
    ];
}

beforeEach(function () {
    Cache::flush();

    SettingAplikasi::updateOrCreate(['key' => 'api_server_database_gabungan'], ['value' => 'http://localhost:8000']);
    SettingAplikasi::updateOrCreate(['key' => 'api_key_database_gabungan'], ['value' => 'test-api-key']);
    SettingAplikasi::updateOrCreate(['key' => 'sinkronisasi_database_gabungan'], ['value' => '1']);

    config([
        'http.api_gabungan_cache_ttl' => 3600,
        'http.api_gabungan_cache_ttl_historis' => 86400,
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

// ---------------------------------------------------------------------------
// Langkah 1: satu kegagalan tidak menggagalkan kelompok request
// ---------------------------------------------------------------------------

it('apiCached: hasil non-kosong disimpan dan tidak memanggil API lagi', function () {
    Http::fake([
        '*/api/v1/statistik-web/*' => Http::response(['data' => [['x' => 1]]], 200),
    ]);

    $history = [];
    $service = makeStatistikTestService([], $history);
    $service->cached('/api/v1/statistik-web/penduduk', ['filter[tahun]' => 2026]);
    $kedua = $service->cached('/api/v1/statistik-web/penduduk', ['filter[tahun]' => 2026]);

    expect($kedua)->toBe([['x' => 1]]);
    Http::assertSentCount(1);
});

it('apiCached: kegagalan tidak disimpan', function () {
    Http::fake([
        '*/api/v1/statistik-web/*' => Http::sequence()
            ->push(['message' => 'error'], 500)
            ->push(['data' => [['x' => 2]]], 200),
    ]);

    $history = [];
    $service = makeStatistikTestService([], $history);
    $pertama = $service->cached('/api/v1/statistik-web/penduduk', ['filter[tahun]' => 2026]);
    $kedua = $service->cached('/api/v1/statistik-web/penduduk', ['filter[tahun]' => 2026]);

    expect($pertama)->toBe([])
        ->and($kedua)->toBe([['x' => 2]]);
    Http::assertSentCount(2);
});

// ---------------------------------------------------------------------------
// Pemanggil nyata: chart penduduk per tahun memakai kelompok request ter-cache
// ---------------------------------------------------------------------------

class StatistikChartPendudukCacheTestService extends \App\Services\StatistikChartPendudukService
{
    public function __construct(HandlerStack $stack)
    {
        parent::__construct();
        $this->guzzleHandler = $stack;
    }
}

it('chart penduduk: respons group_by gagal (429) tidak menampilkan nol palsu', function () {
    Http::fake([
        '*/api/v1/statistik-web/*' => Http::response([], 429),
    ]);

    $rows = (new StatistikChartPendudukCacheTestService(HandlerStack::create()))->chart('Semua', [2025, 2026]);

    expect($rows)->toBe([]);
});

it('chart penduduk: tahun tanpa data dalam respons tampil sebagai nol', function () {
    Http::fake([
        '*/api/v1/statistik-web/*' => Http::response(['data' => [
            ['id' => 1, 'attributes' => ['jumlah' => 5, 'tahun' => 2026]],
            ['id' => 2, 'attributes' => ['jumlah' => 6, 'tahun' => 2026]],
        ]], 200),
    ]);

    $rows = (new StatistikChartPendudukCacheTestService(HandlerStack::create()))->chart('Semua', [2025, 2026]);

    expect($rows)->toBe([
        ['year' => 2025, 'value_lk' => 0, 'value_pr' => 0],
        ['year' => 2026, 'value_lk' => 5, 'value_pr' => 6],
    ]);
});

it('chart penduduk: satu request group_by=tahun untuk semua tahun dalam batas 30', function () {
    Http::fake([
        '*/api/v1/statistik-web/*' => Http::response(['data' => [
            ['id' => 1, 'attributes' => ['jumlah' => 10, 'tahun' => 2025]],
            ['id' => 2, 'attributes' => ['jumlah' => 12, 'tahun' => 2025]],
            ['id' => 1, 'attributes' => ['jumlah' => 20, 'tahun' => 2026]],
            ['id' => 2, 'attributes' => ['jumlah' => 22, 'tahun' => 2026]],
        ]], 200),
    ]);

    $rows = (new StatistikChartPendudukCacheTestService(HandlerStack::create()))->chart('Semua', [2025, 2026]);

    expect($rows)->toBe([
        ['year' => 2025, 'value_lk' => 10, 'value_pr' => 12],
        ['year' => 2026, 'value_lk' => 20, 'value_pr' => 22],
    ]);

    Http::assertSentCount(1);
    Http::assertSent(function ($request) {
        $url = urldecode($request->url());

        return str_contains($url, 'filter[group_by]=tahun') && str_contains($url, 'filter[tahun]=2025,2026');
    });
});

// ---------------------------------------------------------------------------
// Runbook 6: retry 429 sekali (menghormati Retry-After), batas konkurensi,
// dan 5.1: single-flight agar permintaan bersamaan tidak memanggil API berulang.
// ---------------------------------------------------------------------------

it('apiCached: 429 dicoba ulang sekali lalu berhasil', function () {
    Http::fake([
        '*/api/v1/statistik-web/*' => Http::sequence()
            ->push(['message' => 'slow down'], 429, ['Retry-After' => '0'])
            ->push(['data' => [['x' => 3]]], 200),
    ]);

    $history = [];
    $service = makeStatistikTestService([], $history);
    $hasil = $service->cached('/api/v1/statistik-web/penduduk', ['filter[tahun]' => 2026]);

    expect($hasil)->toBe([['x' => 3]]);
    Http::assertSentCount(2);
});

it('apiCached: data kosong yang sah dianggap sukses dan disimpan singkat', function () {
    Http::fake([
        '*/api/v1/statistik-web/*' => Http::response(['data' => []], 200),
    ]);

    \App\Support\StatistikFailureTracker::reset();
    $history = [];
    $service = makeStatistikTestService([], $history);
    $pertama = $service->cached('/api/v1/statistik-web/penduduk', ['filter[tahun]' => 2026]);
    $kedua = $service->cached('/api/v1/statistik-web/penduduk', ['filter[tahun]' => 2026]);

    expect($pertama)->toBe([])
        ->and($kedua)->toBe([])
        ->and(\App\Support\StatistikFailureTracker::adaGagal())->toBeFalse();
    Http::assertSentCount(1);
});

it('apiCached: 200 kosong saat cadangan berisi data tidak menimpa cadangan dan dihitung gagal', function () {
    Http::fake([
        '*/api/v1/statistik-web/*' => Http::sequence()
            ->push(['data' => [['x' => 4]]], 200)
            ->push(['data' => []], 200),
    ]);

    \App\Support\StatistikFailureTracker::reset();
    $history = [];
    $service = makeStatistikTestService([], $history);
    $endpoint = '/api/v1/statistik-web/penduduk';
    $params = ['filter[tahun]' => 2026];
    $service->cached($endpoint, $params);

    // Simulasikan kunci utama sudah kedaluwarsa, tinggal cadangan basi.
    $key = (new ReflectionMethod(BaseApiService::class, 'statistikCacheKey'))
        ->invoke($service, $endpoint, $params);
    Cache::forget($key);

    $kedua = $service->cached($endpoint, $params);

    expect($kedua)->toBe([['x' => 4]])
        ->and(\App\Support\StatistikFailureTracker::adaGagal())->toBeTrue();
});
