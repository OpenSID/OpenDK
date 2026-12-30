<?php

/*
 * File ini bagian dari:
 *
 * OpenDK
 *
 * Aplikasi dan source code ini dirilis berdasarkan lisensi GPL V3
 *
 * Hak Cipta 2017 - 2025 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 *
 * Dengan ini diberikan izin, secara gratis, kepada siapa pun yang mendapatkan salinan
 * dari perangkat lunak ini dan file dokumentasi terkait ("Aplikasi Ini"), untuk diperlakukan
 * tanpa batasan, termasuk hak untuk menggunakan, menyalin, mengubah dan/atau mendistribusikan,
 * asal tunduk pada syarat berikut:
 *
 * Pemberitahuan hak cipta di atas dan pemberitahuan izin ini harus disertakan dalam
 * setiap salinan atau bagian penting Aplikasi Ini. Barang siapa yang menghapus atau menghilangkan
 * pemberitahuan ini melanggar ketentuan lisensi Aplikasi Ini.
 *
 * PERANGKAT LUNAK INI DISEDIAKAN "SEBAGAIMANA ADANYA", TANPA JAMINAN APA PUN, BAIK TERSURAT MAUPUN
 * TERSIRAT. PENULIS ATAU PEMEGANG HAK CIPTA SAMA SEKALI TIDAK BERTANGGUNG JAWAB ATAS KLAIM, KERUSAKAN ATAU
 * KEWAJIBAN APAPUN ATAS PENGGUNAAN ATAU LAINNYA TERKAIT APLIKASI INI.
 *
 * @package    OpenDK
 * @author     Tim Pengembang OpenDesa
 * @copyright  Hak Cipta 2017 - 2025 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license    http://www.gnu.org/licenses/gpl.html    GPL V3
 * @link       https://github.com/OpenSID/opendk
 */

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class CekAset extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'opendk:cek-aset
                            {--url= : URL dasar instalasi yang diperiksa; default APP_URL}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Periksa pasca-deploy bahwa HTML beranda merujuk aset build terbaru dan semua aset di manifest dapat diunduh';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $base = rtrim((string) ($this->option('url') ?: config('app.url')), '/');
        $scheme = parse_url($base, PHP_URL_SCHEME);

        if (filter_var($base, FILTER_VALIDATE_URL) === false || ! in_array($scheme, ['http', 'https'], true)) {
            $this->error('URL tidak valid; gunakan --url=http(s)://alamat-instalasi.');

            return self::INVALID;
        }

        $manifests = $this->manifests();

        if ($manifests === []) {
            $this->error('Tidak ada manifest build di public/. Jalankan build aset terlebih dulu.');

            return self::FAILURE;
        }

        $masalah = [];
        $diperiksa = [];

        // 1. HTML beranda harus merujuk berkas yang tercantum di manifest rilis ini.
        $beranda = $this->request('get', $base . '/');

        if ($beranda === null || ! $beranda->successful()) {
            $masalah[] = 'Beranda tidak dapat dimuat (' . ($beranda?->status() ?? 'tidak terhubung') . "): {$base}/";
        } else {
            $asetHtml = $this->assetUrls($beranda->body(), $base);

            if ($asetHtml === []) {
                $this->line('Beranda tidak memuat aset ber-hash (tema aktif tidak memakai build Vite).');
            }

            foreach ($asetHtml as $url => [$direktori, $berkas]) {
                if (! isset($manifests[$direktori])) {
                    $masalah[] = "Manifest {$direktori} tidak ditemukan untuk aset: {$url}";
                } elseif (! isset($manifests[$direktori][$berkas])) {
                    $masalah[] = "Aset basi (tidak ada di manifest rilis): {$url}";
                } else {
                    $diperiksa[$url] = true;
                }
            }
        }

        // 2. Semua berkas di manifest (admin dan tema) harus tersaji. HTML admin hanya
        //    bisa diambil setelah login, jadi aset admin diperiksa langsung dari manifest.
        foreach ($manifests as $direktori => $berkas) {
            foreach (array_keys($berkas) as $file) {
                $diperiksa["{$base}/{$direktori}/{$file}"] = true;
            }
        }

        foreach (array_keys($diperiksa) as $url) {
            $response = $this->request('head', $url);

            if ($response?->status() === 405) {
                $response = $this->request('get', $url);
            }

            if ($response === null || ! $response->successful()) {
                $masalah[] = 'Aset tidak dapat diunduh (' . ($response?->status() ?? 'tidak terhubung') . "): {$url}";
            }
        }

        if ($masalah !== []) {
            foreach ($masalah as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $this->info('Aset sesuai rilis: ' . count($diperiksa) . ' berkas diperiksa.');

        return self::SUCCESS;
    }

    /**
     * Berkas per direktori build, misalnya ['build' => ['assets/admin-x.js' => true], ...].
     *
     * @return array<string, array<string, bool>>
     */
    protected function manifests(): array
    {
        $paths = array_merge(
            [public_path('build/manifest.json')],
            glob(public_path('themes/*/*/build/manifest.json')) ?: []
        );

        $hasil = [];

        foreach ($paths as $path) {
            if (! is_file($path)) {
                continue;
            }

            $manifest = json_decode((string) file_get_contents($path), true);

            if (! is_array($manifest)) {
                continue;
            }

            $direktori = str_replace('\\', '/', substr(dirname($path), strlen(public_path()) + 1));
            $berkas = [];

            foreach ($manifest as $entri) {
                foreach (array_merge([$entri['file'] ?? null], $entri['css'] ?? [], $entri['assets'] ?? []) as $file) {
                    if (is_string($file) && $file !== '') {
                        $berkas[$file] = true;
                    }
                }
            }

            $hasil[$direktori] = $berkas;
        }

        return $hasil;
    }

    /**
     * URL aset build di HTML beserta direktori build dan nama berkasnya.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    protected function assetUrls(string $html, string $base): array
    {
        preg_match_all('/(?:src|href)\s*=\s*["\']([^"\']+)["\']/i', $html, $cocok);

        $hasil = [];

        foreach ($cocok[1] as $url) {
            $path = parse_url(html_entity_decode($url), PHP_URL_PATH);

            if (! is_string($path) || preg_match('#/((?:themes/[^/]+/[^/]+/)?build)/(assets/[^/]+)$#', $path, $bagian) !== 1) {
                continue;
            }

            $hasil[$this->absolute($url, $base)] = [$bagian[1], $bagian[2]];
        }

        return $hasil;
    }

    protected function absolute(string $url, string $base): string
    {
        $url = html_entity_decode($url);

        if (preg_match('#^https?://#i', $url) === 1) {
            return $url;
        }

        $scheme = parse_url($base, PHP_URL_SCHEME);
        $host = parse_url($base, PHP_URL_HOST);
        $port = parse_url($base, PHP_URL_PORT);
        $origin = "{$scheme}://{$host}" . ($port ? ":{$port}" : '');

        if (str_starts_with($url, '//')) {
            return "{$scheme}:{$url}";
        }

        return str_starts_with($url, '/') ? $origin . $url : "{$base}/{$url}";
    }

    protected function request(string $method, string $url): ?Response
    {
        try {
            return Http::timeout(15)->{$method}($url);
        } catch (Throwable) {
            return null;
        }
    }
}
