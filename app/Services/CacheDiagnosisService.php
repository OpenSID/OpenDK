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

namespace App\Services;

use App\Models\CacheKey;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

/**
 * Ringkasan status cache untuk halaman Pengaturan > Cache dan command opendk:diagnosa-cache.
 *
 * Hanya nama driver dan angka agregat yang dikembalikan: tidak ada kredensial,
 * host, path server, maupun nama kunci cache mentah.
 */
class CacheDiagnosisService
{
    public const BATAS_SEBARAN = 50;

    public function get(): array
    {
        return [
            'driver' => $this->driver(),
            'framework' => $this->frameworkCache(),
            'opcache' => $this->opcache(),
            'cache_keys' => $this->cacheKeys(),
        ];
    }

    /**
     * @return array{store: string, driver: ?string}
     */
    public function driver(): array
    {
        $store = (string) config('cache.default');

        return [
            'store' => $store,
            'driver' => config("cache.stores.{$store}.driver"),
        ];
    }

    /**
     * @return array{config: bool, route: bool, event: bool}
     */
    public function frameworkCache(): array
    {
        return [
            'config' => app()->configurationIsCached(),
            'route' => app()->routesAreCached(),
            'event' => app()->eventsAreCached(),
        ];
    }

    /**
     * @return array{tersedia: bool, aktif: bool, skrip?: int, hits?: int, misses?: int, memori_terpakai?: int}
     */
    public function opcache(): array
    {
        if (! function_exists('opcache_get_status')) {
            return ['tersedia' => false, 'aktif' => false];
        }

        // false = tanpa daftar skrip, sehingga path berkas server tidak ikut terbaca.
        $status = @opcache_get_status(false);

        if (! is_array($status) || empty($status['opcache_enabled'])) {
            return ['tersedia' => true, 'aktif' => false];
        }

        return [
            'tersedia' => true,
            'aktif' => true,
            'skrip' => (int) ($status['opcache_statistics']['num_cached_scripts'] ?? 0),
            'hits' => (int) ($status['opcache_statistics']['hits'] ?? 0),
            'misses' => (int) ($status['opcache_statistics']['misses'] ?? 0),
            'memori_terpakai' => (int) ($status['memory_usage']['used_memory'] ?? 0),
        ];
    }

    /**
     * Ringkasan tabel cache_keys: total, tertua/terbaru, dan sebaran per prefix dan per group.
     */
    public function cacheKeys(): array
    {
        $ringkasan = CacheKey::query()
            ->selectRaw('count(*) as total, min(created_at) as tertua, max(created_at) as terbaru')
            ->toBase()
            ->first();

        return [
            'total' => (int) ($ringkasan->total ?? 0),
            'tertua' => $this->toCarbon($ringkasan->tertua ?? null),
            'terbaru' => $this->toCarbon($ringkasan->terbaru ?? null),
            'per_prefix' => $this->sebaran('prefix'),
            'per_group' => $this->sebaran('group'),
        ];
    }

    /**
     * Jumlah berkas di direktori store cache file; null bila driver bukan file.
     * Bisa lambat untuk cache besar, jadi hanya dipakai dari command.
     */
    public function jumlahBerkasCache(): ?int
    {
        $store = config('cache.default');

        if (config("cache.stores.{$store}.driver") !== 'file') {
            return null;
        }

        $path = config("cache.stores.{$store}.path");

        return is_dir($path) ? count(File::allFiles($path)) : 0;
    }

    /**
     * @return array<int, array{nama: ?string, jumlah: int, tertua: ?Carbon, terbaru: ?Carbon}>
     */
    protected function sebaran(string $kolom): array
    {
        return CacheKey::query()
            ->select("{$kolom} as nama")
            ->selectRaw('count(*) as jumlah, min(created_at) as tertua, max(created_at) as terbaru')
            ->groupBy($kolom)
            ->orderByDesc('jumlah')
            ->limit(self::BATAS_SEBARAN)
            ->toBase()
            ->get()
            ->map(fn ($baris) => [
                'nama' => $baris->nama,
                'jumlah' => (int) $baris->jumlah,
                'tertua' => $this->toCarbon($baris->tertua),
                'terbaru' => $this->toCarbon($baris->terbaru),
            ])
            ->all();
    }

    protected function toCarbon(mixed $value): ?Carbon
    {
        return $value ? Carbon::parse($value) : null;
    }
}
