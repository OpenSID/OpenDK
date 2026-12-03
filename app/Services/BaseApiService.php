<?php

namespace App\Services;

use App\Support\OutboundHttp;
use App\Support\StatistikFailureTracker;
use App\Models\SettingAplikasi;
use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Utils;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BaseApiService
{
    protected $settings;

    /**
     * Handler Guzzle opsional, hanya untuk pengujian (mock).
     */
    protected ?HandlerStack $guzzleHandler = null;

    protected $useDatabaseGabungan;

    protected $header;

    protected $baseUrl;

    protected $kodeKecamatan;

    private $fullResponse = false;

    public function __construct()
    {
        $this->settings = SettingAplikasi::whereIn('key', ['api_server_database_gabungan', 'api_key_database_gabungan', 'sinkronisasi_database_gabungan'])->pluck('value', 'key');

        // Allow mock via config for testing
        if (config()->has('api_server_database_gabungan')) {
            $this->settings['api_server_database_gabungan'] = config('api_server_database_gabungan');
        }
        if (config()->has('api_key_database_gabungan')) {
            $this->settings['api_key_database_gabungan'] = config('api_key_database_gabungan');
        }
        if (config()->has('sinkronisasi_database_gabungan')) {
            $this->settings['sinkronisasi_database_gabungan'] = config('sinkronisasi_database_gabungan');
        }

        $this->useDatabaseGabungan = $this->useDatabaseGabungan();
        $this->header = [
            'Accept' => 'application/ld+json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . ($this->settings['api_key_database_gabungan'] ?? ''),
        ];
        $this->baseUrl = !empty($this->settings['api_server_database_gabungan']) ? $this->settings['api_server_database_gabungan'] : 'http://localhost';
        $this->kodeKecamatan = str_replace('.','',config('profil.kecamatan_id'));
    }

    /**
     * General API Call Method.
     */
    protected function apiRequest(string $endpoint, array $params = [], string $method = 'GET')
    {
        try {
            // Buat permintaan API dengan Header dan Parameter
            $response = OutboundHttp::client()->withHeaders($this->header)->{$this->resolveMethod($method)}($this->baseUrl . $endpoint, $params);
            session()->forget('error_api');

            // Jika response gagal (non-2xx), kembalikan array kosong
            if (!$response->successful()) {
                return [];
            }

            $jsonResponse = $response->json();

            if($this->isFullResponse()) {
                // Jika full response, kembalikan seluruh response
                return $jsonResponse;
            }

            // Return JSON hasil, cek apakah ada key 'data', jika tidak ada kembalikan seluruh response
            if (array_key_exists('data', $jsonResponse)) {
                return $jsonResponse['data'];
            }

            return $jsonResponse;
        } catch (\Exception $e) {
            if (app()->environment('testing')) {
                throw $e;
            }
            session()->flash('error_api', 'Gagal mendapatkan data'. $e->getMessage());
            Log::error('Failed get data in '.__FILE__.' function '.__METHOD__.' '. $e->getMessage());
        }
        return [];
    }

    /**
     * General API Call Method.
     */
    protected function apiRequestLengkap(string $endpoint, array $params = [])
    {
        $this->setFullResponse(true);
        return $this->apiRequest($endpoint, $params);
    }

    /**
     * General API Call Method with POST.
     */
    protected function apiRequestPost(string $endpoint, array $params = [])
    {
        return $this->apiRequest($endpoint, $params, 'POST');
    }

    /**
     * Panggilan API statistik dengan cache hasil (jalur Laravel HTTP client).
     * - 200 dengan data: disimpan dengan TTL.
     * - 200 dengan data kosong: jawaban sah, disimpan singkat.
     * - gagal (non-2xx, koneksi, bentuk tidak valid): tidak disimpan, pakai cadangan basi.
     */
    protected function apiCached(string $endpoint, array $params = [], ?int $ttl = null)
    {
        $ttl ??= $this->statistikCacheTtl($params);
        $key = $this->statistikCacheKey($endpoint, $params);

        if (($hit = Cache::get($key)) !== null) {
            return $hit;
        }

        try {
            return Cache::lock($key.':lock', 20)->block(5, function () use ($endpoint, $params, $ttl, $key) {
                if (($hit = Cache::get($key)) !== null) {
                    return $hit;
                }

                return $this->simpanHasilStatistik($key, $this->statistikGet($endpoint, $params), $ttl) ?? [];
            });
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
            // Permintaan lain mungkin sudah selesai saat kita menunggu lock.
            StatistikFailureTracker::catatGagal();

            return Cache::get($key) ?? Cache::get($key.':stale', []);
        }
    }

    /**
     * Mengambil beberapa endpoint statistik sekaligus dengan cache, batas konkurensi,
     * retry 429 sekali, dan single-flight per kunci.
     *
     * @param  array<int|string, array{endpoint: string, query: array}>  $requests
     * @return array<int|string, array|null> data per kunci; null bila gagal dan belum pernah berhasil
     */
    protected function fetchStatistikBatch(array $requests): array
    {
        $hasil = [];
        $ambil = [];
        $tunggu = [];

        foreach ($requests as $k => $r) {
            $key = $this->statistikCacheKey($r['endpoint'], $r['query']);
            if (($hit = Cache::get($key)) !== null) {
                $hasil[$k] = $hit;
            } elseif (Cache::add($key.':inflight', 1, 20)) {
                $ambil[$k] = $r;
            } else {
                $tunggu[$k] = $r; // sudah diambil permintaan lain
            }
        }

        try {
            foreach ($this->statistikFetchMany($ambil) as $k => $data) {
                $key = $this->statistikCacheKey($ambil[$k]['endpoint'], $ambil[$k]['query']);
                $hasil[$k] = $this->simpanHasilStatistik($key, $data, $this->statistikCacheTtl($ambil[$k]['query']));
            }
        } finally {
            foreach ($ambil as $r) {
                Cache::forget($this->statistikCacheKey($r['endpoint'], $r['query']).':inflight');
            }
        }

        foreach ($this->tungguKunciStatistik($tunggu) as $k => $data) {
            $hasil[$k] = $data;
        }

        $urut = [];
        foreach (array_keys($requests) as $k) {
            $urut[$k] = $hasil[$k] ?? null;
        }

        return $urut;
    }

    /**
     * Menyimpan hasil satu kunci dan mengembalikan nilai yang dipakai tampilan. null = gagal.
     */
    private function simpanHasilStatistik(string $key, ?array $data, int $ttl): ?array
    {
        if ($data === null) {
            StatistikFailureTracker::catatGagal();

            return Cache::get($key.':stale');
        }

        if ($data === []) {
            // Jawaban sah "tidak ada data": simpan singkat dan jangan timpa cadangan yang berisi data.
            $this->putStatistikCache($key, [], min($ttl, 300), false);

            return [];
        }

        $this->putStatistikCache($key, $data, $ttl);

        return $data;
    }

    /**
     * Menunggu kunci yang sedang diambil permintaan lain. Setelah batas waktu, pakai cadangan.
     */
    private function tungguKunciStatistik(array $tunggu): array
    {
        $batas = microtime(true) + ((int) config('http.api_gabungan_tunggu_ms', 5000)) / 1000;
        $hasil = [];
        $sisa = $tunggu;

        while ($sisa) {
            foreach ($sisa as $k => $r) {
                $hit = Cache::get($this->statistikCacheKey($r['endpoint'], $r['query']));
                if ($hit !== null) {
                    $hasil[$k] = $hit;
                    unset($sisa[$k]);
                }
            }
            if (!$sisa || microtime(true) >= $batas) {
                break;
            }
            usleep(200000);
        }

        foreach ($sisa as $k => $r) {
            StatistikFailureTracker::catatGagal();
            $hasil[$k] = Cache::get($this->statistikCacheKey($r['endpoint'], $r['query']).':stale');
        }

        return $hasil;
    }

    /**
     * Mengambil banyak kunci dengan batas konkurensi. Kunci yang kena 429 dicoba sekali lagi
     * setelah jeda (Retry-After bila ada, jika tidak jitter 300–800 ms).
     *
     * @return array<int|string, array|null>
     */
    private function statistikFetchMany(array $requests): array
    {
        if ($requests === []) {
            return [];
        }

        $konkurensi = max(1, (int) config('http.api_gabungan_konkurensi', 5));
        $hasil = [];
        $ulang = [];
        $jeda = null;

        foreach (array_chunk($requests, $konkurensi, true) as $potongan) {
            foreach ($this->statistikSettle($potongan) as $k => [$data, $status, $retryAfter]) {
                if ($status === 429) {
                    $ulang[$k] = $requests[$k];
                    $jeda ??= $this->statistikDelayMs($retryAfter);
                } else {
                    $hasil[$k] = $data;
                }
            }
        }

        if ($ulang !== []) {
            usleep($jeda * 1000);
            foreach (array_chunk($ulang, $konkurensi, true) as $potongan) {
                foreach ($this->statistikSettle($potongan) as $k => [$data]) {
                    $hasil[$k] = $data; // 429 lagi: menyerah, pakai cadangan
                }
            }
        }

        return $hasil;
    }

    /**
     * @return array<int|string, array{0: array|null, 1: int, 2: string}> data, status, Retry-After
     */
    private function statistikSettle(array $requests): array
    {
        $client = $this->statistikClient();
        $promises = [];
        foreach ($requests as $k => $r) {
            $promises[$k] = $client->getAsync($r['endpoint'], ['query' => $r['query']]);
        }
        StatistikFailureTracker::catatRequest(count($promises));

        $hasil = [];
        foreach (Utils::settle($promises)->wait() as $k => $res) {
            if (($res['state'] ?? null) !== 'fulfilled') {
                $hasil[$k] = [null, 0, ''];
                continue;
            }
            $respons = $res['value'];
            $status = $respons->getStatusCode();
            $data = $status === 200 ? $this->extractStatistikData(json_decode((string) $respons->getBody(), true)) : null;
            $hasil[$k] = [$data, $status, $respons->getHeaderLine('Retry-After')];
        }

        return $hasil;
    }

    /**
     * GET satu endpoint statistik untuk apiCached, dengan satu retry bila 429.
     */
    private function statistikGet(string $endpoint, array $params): ?array
    {
        $url = $this->baseUrl.$endpoint;

        try {
            $respons = OutboundHttp::client()->withHeaders($this->header)->get($url, $params);
            StatistikFailureTracker::catatRequest();

            if ($respons->status() === 429) {
                usleep($this->statistikDelayMs((string) $respons->header('Retry-After')) * 1000);
                $respons = OutboundHttp::client()->withHeaders($this->header)->get($url, $params);
                StatistikFailureTracker::catatRequest();
            }
        } catch (\Throwable $e) {
            Log::warning('Statistik API gagal dihubungi', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);

            return null;
        }

        return $respons->successful() ? $this->extractStatistikData($respons->json()) : null;
    }

    private function statistikDelayMs(string $retryAfter): int
    {
        if ($retryAfter !== '' && ctype_digit($retryAfter)) {
            return min((int) $retryAfter * 1000, 3000);
        }

        return random_int(300, 800);
    }

    private function extractStatistikData($json): ?array
    {
        if (!is_array($json) || !isset($json['data']) || !is_array($json['data'])) {
            return null;
        }

        return $json['data'];
    }

    private function statistikClient(): Client
    {
        $options = OutboundHttp::guzzleOptions([
            'base_uri' => $this->baseUrl,
            'headers' => $this->header,
            'http_errors' => false,
        ]);

        if ($this->guzzleHandler !== null) {
            $options['handler'] = $this->guzzleHandler;
        }

        return new Client($options);
    }

    private function statistikCacheTtl(array $query): int
    {
        $tahun = (int) ($query['filter[tahun]'] ?? 0);
        if ($tahun > 0 && $tahun < (int) date('Y')) {
            return (int) config('http.api_gabungan_cache_ttl_historis', 86400);
        }

        return (int) config('http.api_gabungan_cache_ttl', 3600);
    }

    private function statistikCacheKey(string $endpoint, array $query): string
    {
        ksort($query);

        // API key ikut dalam kunci agar data tidak tercampur saat kunci berubah.
        return 'apigab:'.md5($this->baseUrl.'|'.($this->header['Authorization'] ?? '').'|'.$endpoint.'|'.json_encode($query));
    }

    private function putStatistikCache(string $key, array $data, int $ttl, bool $simpanCadangan = true): void
    {
        if ($ttl <= 0) {
            return; // cache dimatikan lewat konfigurasi
        }
        Cache::put($key, $data, $ttl);
        if ($simpanCadangan) {
            Cache::put($key.':stale', $data, 7 * 86400);
        }
    }

    protected function useDatabaseGabungan()
    {
        return ($this->settings['sinkronisasi_database_gabungan'] ?? null) === '1';
    }

    private function resolveMethod(string $method): string
    {
        return strtolower($method);
    }

    private function setFullResponse(bool $fullResponse)
    {
        $this->fullResponse = $fullResponse;
    }

    private function isFullResponse()
    {
        return $this->fullResponse;
    }
}
