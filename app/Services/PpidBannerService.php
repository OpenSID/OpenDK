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

namespace App\Services;

use App\Models\PpidPengaturan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class PpidBannerService
{
    /**
     * Direktori banner di disk publik (storage/app/public/ppid/banner), dilayani lewat storage/.
     */
    public const DIRECTORY = 'ppid/banner';

    /**
     * Batas ukuran dalam KB. Validasi request tetap menjaga batas ini walau limit upload dimatikan admin.
     */
    public const MAX_SIZE_KB = 2048;

    public const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private FileUploadService $files) {}

    /**
     * Perbarui banner. Tanpa gambar baru, banner yang ada dipertahankan.
     * Gambar baru disimpan lewat FileUploadService, lalu berkas lama dihapus setelah nilai tersimpan.
     */
    public function update(?UploadedFile $banner): void
    {
        if (! $banner instanceof UploadedFile) {
            return;
        }

        $old = PpidPengaturan::getValue('banner', PpidPengaturan::BANNER_DEFAULT);
        $path = $this->files->uploadSecure($banner, self::DIRECTORY, self::ALLOWED_MIMES, self::MAX_SIZE_KB);

        PpidPengaturan::setValue('banner', 'storage/'.$path, 'Banner PPID');

        $this->deleteOld($old);
    }

    /**
     * Hapus banner lama hanya jika berada di DIRECTORY. Nilai yang keluar dari folder itu
     * (mis. mengandung "..") diabaikan.
     */
    protected function deleteOld(string $value): void
    {
        $prefix = 'storage/'.self::DIRECTORY.'/';
        if (! Str::startsWith($value, $prefix) || Str::contains($value, '..')) {
            return;
        }

        $this->files->delete(Str::after($value, 'storage/'));
    }
}
