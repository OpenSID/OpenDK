<?php

namespace App\Services;

use App\Models\SettingAplikasi;
use App\Support\OutboundHttp;
use App\Support\StatistikFailureTracker;
use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use Illuminate\Support\Collection;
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
     * Membaca hasil yang sudah ada di cache tanpa memanggil API. Null bila tidak ada atau kosong.
     *
     * @param  array<string, mixed>  $params
     *
     * @return array<int, array<string, mixed>>|null
     */
    protected function ambilCacheStatistik(string $endpoint, array $params): ?array
    {
        $hasil = Cache::get($this->statistikCacheKey($endpoint, $params));

        return is_array($hasil) && $hasil !== [] ? $hasil : null;
    }

    /**
     * Mengelompokkan item respons statistik berdasarkan attributes.$atribut.
     *
     * @param  array<int, array<string, mixed>>  $items
     *
     * @return Collection<int|string, Collection<int, array<string, mixed>>>
     */
    protected function kelompokPerAtribut(array $items, string $atribut): Collection
    {
        return collect($items)->groupBy(fn (array $item) => $item['attributes'][$atribut] ?? null);
    }

    protected function useDatabaseGabungan()
    {
        return ($this->settings['sinkronisasi_database_gabungan'] ?? null) === '1';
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
            // Cadangan berisi data: respons kosong dianggap gangguan sementara, bukan data yang hilang.
            $cadangan = Cache::get($key.':stale');
            if (is_array($cadangan) && $cadangan !== []) {
                StatistikFailureTracker::catatGagal();

                return $cadangan;
            }

            // Jawaban sah "tidak ada data": simpan singkat.
            $this->putStatistikCache($key, [], min($ttl, 300), false);

            return [];
        }

        $this->putStatistikCache($key, $data, $ttl);

        return $data;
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
        // filter[tahun] bisa berupa daftar ("2024,2025"); TTL historis hanya bila semua tahun sudah lampau.
        $tahun = array_map('intval', array_filter(explode(',', (string) ($query['filter[tahun]'] ?? ''))));
        $tahunTerbaru = $tahun === [] ? 0 : max($tahun);
        if ($tahunTerbaru > 0 && $tahunTerbaru < (int) date('Y')) {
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
