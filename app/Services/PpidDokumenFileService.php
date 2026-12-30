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

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Mengelola berkas fisik dokumen PPID.
 *
 * Berkas baru disimpan di disk privat (storage/app/ppid/dokumen) sehingga tidak bisa diakses
 * langsung lewat URL publik; berkas hanya dilayani lewat route yang dibatasi peran.
 * Path tersimpan berbentuk "ppid/dokumen/{nama}". Path lama "storage/ppid/dokumen/{nama}"
 * (disk publik) tetap didukung agar data yang sudah ada tetap bisa diunduh.
 */
class PpidDokumenFileService
{
    public const DIRECTORY = 'ppid/dokumen';

    /**
     * Simpan berkas unggahan ke disk privat dan kembalikan path tersimpan.
     */
    public function store(UploadedFile $file): string
    {
        return $file->storeAs(self::DIRECTORY, $file->hashName(), 'local');
    }

    /**
     * Ubah path tersimpan menjadi path absolut. Mengembalikan null bila path kosong,
     * tidak berawalan dengan direktori dokumen PPID, keluar dari direktori itu, atau tidak ada.
     */
    public function resolve(?string $filePath): ?string
    {
        if (empty($filePath)) {
            return null;
        }

        foreach ($this->roots() as $prefix => $root) {
            if (! Str::startsWith($filePath, $prefix)) {
                continue;
            }

            $baseDirectory = realpath($root);
            if ($baseDirectory === false) {
                return null;
            }

            $candidate = realpath($root.'/'.Str::after($filePath, $prefix));
            if ($candidate === false || ! Str::startsWith($candidate, $baseDirectory.DIRECTORY_SEPARATOR)) {
                return null;
            }

            return $candidate;
        }

        return null;
    }

    /**
     * Hapus berkas fisik bila ada dan berada di direktori dokumen PPID.
     */
    public function delete(?string $filePath): void
    {
        $resolved = $this->resolve($filePath);

        if ($resolved !== null && File::exists($resolved)) {
            File::delete($resolved);
        }
    }

    /**
     * Awalan path tersimpan => direktori akar di disk.
     *
     * @return array<string, string>
     */
    protected function roots(): array
    {
        return [
            self::DIRECTORY.'/' => storage_path('app/'.self::DIRECTORY),
            'storage/'.self::DIRECTORY.'/' => storage_path('app/public/'.self::DIRECTORY),
        ];
    }
}
