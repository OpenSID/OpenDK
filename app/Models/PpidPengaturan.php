<?php

/*
 * File ini bagian dari:
 *
 * OpenDK
 *
 * Aplikasi dan source code ini dirilis berdasarkan lisensi GPL V3
 *
 * Hak Cipta 2017 - 2024 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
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
 * @copyright  Hak Cipta 2017 - 2024 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license    http://www.gnu.org/licenses/gpl.html    GPL V3
 * @link       https://github.com/OpenSID/opendk
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class PpidPengaturan extends Model
{
    use SoftDeletes;

    public const BANNER_DEFAULT = 'default-ppid-banner.jpg';

    protected $table = 'das_ppid_pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
        'keterangan',
    ];

    protected $casts = [
        'nilai' => 'array',
    ];

    /**
     * Semua pengaturan PPID beserta nilai default bila belum tersimpan.
     */
    public static function getAll(): array
    {
        return [
            'banner' => static::getValue('banner', self::BANNER_DEFAULT),
            'memperoleh_informasi' => static::getValue('memperoleh_informasi', [
                'Mengambil informasi di kantor desa (hardcopy)',
                'Dikirim melalui email',
                'Melalui Whatsapp pengguna (Softcopy)',
            ]),
            'alasan_keberatan' => static::getValue('alasan_keberatan', [
                'Permohonan Informasi ditolak',
                'Informasi berkala tidak tersedia',
                'Permintaan informasi ditanggapi tidak sebagaimana yang diminta',
                'Permintaan informasi tidak dipenuhi',
                'Biaya yang dikenakan tidak wajar',
                'Informasi disampaikan melebihi jangka waktu yang ditentukan',
            ]),
            'salinan_informasi' => static::getValue('salinan_informasi', [
                'Mengambil Langsung',
                'Email',
                'Faksimili',
                'Kurir',
                'Pos',
            ]),
        ];
    }

    /**
     * Simpan opsi pengaturan dari form. Opsi yang tidak dikirim disimpan sebagai daftar kosong.
     * Banner ditangani PpidBannerService.
     */
    public static function saveAll(array $input): void
    {
        static::setValue('memperoleh_informasi', $input['memperoleh_informasi'] ?? [], 'Opsi memperoleh informasi');
        static::setValue('alasan_keberatan', $input['alasan_keberatan'] ?? [], 'Opsi pemohonan keberatan');
        static::setValue('salinan_informasi', $input['salinan_informasi'] ?? [], 'Opsi salinan informasi');
    }

    /**
     * Get value by key.
     */
    public static function getValue(string $key, $default = null)
    {
        $cacheKey = static::cacheKey($key);

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        // Hanya nilai yang ditemukan yang di-cache. Ketiadaan baris tidak di-cache, agar data
        // yang baru masuk lewat migrasi atau seeder langsung terbaca.
        $setting = static::where('kunci', $key)->first();

        if (! $setting) {
            return $default;
        }

        Cache::put($cacheKey, $setting->nilai, now()->addHour());

        return $setting->nilai;
    }

    /**
     * Hapus cache nilai untuk kunci tertentu. Dipanggil setelah setiap penulisan, termasuk dari seeder.
     */
    public static function forgetCache(string $key): void
    {
        Cache::forget(static::cacheKey($key));
    }

    /**
     * Set value by key.
     */
    public static function setValue(string $key, $value, ?string $keterangan = null): void
    {
        $setting = static::where('kunci', $key)->first();

        if ($setting) {
            $setting->update([
                'nilai' => $value,
                'keterangan' => $keterangan,
            ]);
        } else {
            static::create([
                'kunci' => $key,
                'nilai' => $value,
                'keterangan' => $keterangan,
            ]);
        }

        static::forgetCache($key);
    }

    protected static function cacheKey(string $key): string
    {
        return "ppid.pengaturan.{$key}";
    }
}
