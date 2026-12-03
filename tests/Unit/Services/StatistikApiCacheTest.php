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

    public function batch(array $requests): array
    {
        return $this->fetchStatistikBatch($requests);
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

it('batch: satu 429 tidak menggagalkan request lain dalam kelompok', function () {
    $history = [];
    $service = makeStatistikTestService([
        statistikJson([['id' => 1]]),
        new Response(429),
    ], $history);

    $hasil = $service->batch([
        'a' => statistikRequest(2026),
        'b' => statistikRequest(2025),
    ]);

    expect($hasil['a'])->toBe([['id' => 1]])
        ->and($hasil['b'])->toBeNull();
});

it('batch: mempertahankan urutan kunci seperti kiriman awal', function () {
    $history = [];
    $service = makeStatistikTestService([
        statistikJson([['id' => 'b']]),
        statistikJson([['id' => 'a']]),
    ], $history);

    $hasil = $service->batch([
        'z' => statistikRequest(2026),
        'a' => statistikRequest(2025),
    ]);

    expect(array_keys($hasil))->toBe(['z', 'a']);
});

// ---------------------------------------------------------------------------
// Langkah 2: cache hasil, jangan cache kegagalan, cadangan basi saat gagal
// ---------------------------------------------------------------------------

it('batch: hasil 200 disimpan sehingga kunjungan kedua tidak memanggil API', function () {
    $history = [];
    $service = makeStatistikTestService([
        statistikJson([['id' => 1]]),
    ], $history);

    $service->batch(['a' => statistikRequest(2026)]);
    $kedua = $service->batch(['a' => statistikRequest(2026)]);

    expect($kedua['a'])->toBe([['id' => 1]])
        ->and($history)->toHaveCount(1);
});

it('batch: 429 tidak disimpan, panggilan berikutnya mencoba API lagi', function () {
    $history = [];
    $service = makeStatistikTestService([
        new Response(429, ['Retry-After' => '0']),
        new Response(429, ['Retry-After' => '0']),
        statistikJson([['id' => 7]]),
    ], $history);

    $pertama = $service->batch(['a' => statistikRequest(2026)]);
    $kedua = $service->batch(['a' => statistikRequest(2026)]);

    expect($pertama['a'])->toBeNull()
        ->and($kedua['a'])->toBe([['id' => 7]])
        ->and($history)->toHaveCount(3);
});

it('batch: 200 dengan data kosong adalah jawaban sah, disimpan singkat, tidak menimpa cadangan', function () {
    $history = [];
    $service = makeStatistikTestService([
        statistikJson([]),
    ], $history);

    $pertama = $service->batch(['a' => statistikRequest(2026)]);
    $kedua = $service->batch(['a' => statistikRequest(2026)]);

    expect($pertama['a'])->toBe([])
        ->and($kedua['a'])->toBe([])
        ->and($history)->toHaveCount(1);
});

it('batch: TTL 0 mematikan cache sepenuhnya, termasuk cadangan basi', function () {
    config(['http.api_gabungan_cache_ttl' => 0]);

    $history = [];
    $service = makeStatistikTestService([
        statistikJson([['id' => 1]]),
        statistikJson([['id' => 2]]),
    ], $history);

    $service->batch(['a' => statistikRequest(2026)]);
    $kedua = $service->batch(['a' => statistikRequest(2026)]);

    expect($kedua['a'])->toBe([['id' => 2]])
        ->and($history)->toHaveCount(2);
});

it('batch: tanpa cadangan, kunci yang gagal bernilai null', function () {
    $history = [];
    $service = makeStatistikTestService([new Response(500)], $history);

    expect($service->batch(['a' => statistikRequest(2026)])['a'])->toBeNull();
});

it('batch: saat cache segar habis dan API menolak, memakai cadangan basi', function () {
    config(['http.api_gabungan_cache_ttl' => 10]);
    Carbon::setTestNow(Carbon::now());

    $history = [];
    $service = makeStatistikTestService([
        statistikJson([['id' => 'lama']]),
        new Response(429),
    ], $history);

    $service->batch(['a' => statistikRequest(2026)]);

    Carbon::setTestNow(Carbon::now()->addSeconds(11));
    $hasil = $service->batch(['a' => statistikRequest(2026)]);

    expect($hasil['a'])->toBe([['id' => 'lama']])
        ->and($history)->toHaveCount(2);
});

// ---------------------------------------------------------------------------
// Jalur A: apiCached untuk apiRequest (Laravel HTTP client)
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

it('chart penduduk: tahun yang gagal dilewati, tidak ditampilkan sebagai nol', function () {
    $history = [];
    $stack = HandlerStack::create(new MockHandler([
        statistikJson([['id' => 1, 'attributes' => ['jumlah' => 10]], ['id' => 2, 'attributes' => ['jumlah' => 12]]]),
        new Response(429),
    ]));
    $stack->push(Middleware::history($history));

    $rows = (new StatistikChartPendudukCacheTestService($stack))->chart('Semua', [2025, 2026]);

    expect($rows)->toBe([['year' => 2025, 'value_lk' => 10, 'value_pr' => 12]]);
});

it('chart penduduk: tahun dengan data kosong tampil sebagai nol', function () {
    $history = [];
    $stack = HandlerStack::create(new MockHandler([
        statistikJson([]),
        statistikJson([['id' => 1, 'attributes' => ['jumlah' => 5]], ['id' => 2, 'attributes' => ['jumlah' => 6]]]),
    ]));
    $stack->push(Middleware::history($history));

    $rows = (new StatistikChartPendudukCacheTestService($stack))->chart('Semua', [2025, 2026]);

    expect($rows)->toBe([
        ['year' => 2025, 'value_lk' => 0, 'value_pr' => 0],
        ['year' => 2026, 'value_lk' => 5, 'value_pr' => 6],
    ]);
});

it('chart penduduk: memetakan laki-laki dan perempuan per tahun dari hasil batch', function () {
    $history = [];
    $stack = HandlerStack::create(new MockHandler([
        statistikJson([['id' => 1, 'attributes' => ['jumlah' => 10]], ['id' => 2, 'attributes' => ['jumlah' => 12]]]),
        statistikJson([['id' => 1, 'attributes' => ['jumlah' => 20]], ['id' => 2, 'attributes' => ['jumlah' => 22]]]),
    ]));
    $stack->push(Middleware::history($history));

    $service = new StatistikChartPendudukCacheTestService($stack);
    $rows = $service->chart('Semua', [2025, 2026]);

    expect($rows)->toBe([
        ['year' => 2025, 'value_lk' => 10, 'value_pr' => 12],
        ['year' => 2026, 'value_lk' => 20, 'value_pr' => 22],
    ])->and($history)->toHaveCount(2);
});

// ---------------------------------------------------------------------------
// Runbook 6: retry 429 sekali (menghormati Retry-After), batas konkurensi,
// dan 5.1: single-flight agar permintaan bersamaan tidak memanggil API berulang.
// ---------------------------------------------------------------------------

it('batch: 429 dicoba ulang sekali lalu berhasil', function () {
    $history = [];
    $service = makeStatistikTestService([
        new Response(429, ['Retry-After' => '0']),
        statistikJson([['id' => 9]]),
    ], $history);

    $hasil = $service->batch(['a' => statistikRequest(2026)]);

    expect($hasil['a'])->toBe([['id' => 9]])
        ->and($history)->toHaveCount(2);
});

it('batch: 429 hanya dicoba ulang sekali, lalu menyerah', function () {
    $history = [];
    $service = makeStatistikTestService([
        new Response(429, ['Retry-After' => '0']),
        new Response(429, ['Retry-After' => '0']),
        statistikJson([['id' => 'tidak-terpakai']]),
    ], $history);

    $hasil = $service->batch(['a' => statistikRequest(2026)]);

    expect($hasil['a'])->toBeNull()
        ->and($history)->toHaveCount(2);
});

it('batch: konkurensi dibatasi, semua kunci tetap terambil', function () {
    config(['http.api_gabungan_konkurensi' => 2]);

    $history = [];
    $service = makeStatistikTestService([
        statistikJson([['id' => 1]]),
        statistikJson([['id' => 2]]),
        statistikJson([['id' => 3]]),
        statistikJson([['id' => 4]]),
        statistikJson([['id' => 5]]),
    ], $history);

    $hasil = $service->batch([
        'a' => statistikRequest(2021), 'b' => statistikRequest(2022), 'c' => statistikRequest(2023),
        'd' => statistikRequest(2024), 'e' => statistikRequest(2025),
    ]);

    expect($hasil)->toHaveCount(5)
        ->and($hasil['e'])->toBe([['id' => 5]])
        ->and($history)->toHaveCount(5);
});

it('batch: menghitung request dan kegagalan untuk pelacak', function () {
    \App\Support\StatistikFailureTracker::reset();

    $history = [];
    $service = makeStatistikTestService([
        statistikJson([['id' => 1]]),
        new Response(500),
    ], $history);

    $service->batch(['a' => statistikRequest(2026), 'b' => statistikRequest(2025)]);

    expect(\App\Support\StatistikFailureTracker::jumlahRequest())->toBe(2)
        ->and(\App\Support\StatistikFailureTracker::adaGagal())->toBeTrue();
});

it('batch: kunci yang sedang diambil permintaan lain tidak diambil ulang', function () {
    config(['http.api_gabungan_tunggu_ms' => 0]);

    $history = [];
    $service0 = makeStatistikTestService([], $history);
    $key = (new ReflectionMethod(BaseApiService::class, 'statistikCacheKey'))
        ->invoke($service0, '/api/v1/statistik-web/penduduk', statistikRequest(2026)['query']);
    Cache::put($key.':inflight', 1, 20);

    $history = [];
    $service = makeStatistikTestService([statistikJson([['id' => 'x']])], $history);
    $hasil = $service->batch(['a' => statistikRequest(2026)]);

    expect($hasil['a'])->toBeNull()
        ->and($history)->toHaveCount(0);
});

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
