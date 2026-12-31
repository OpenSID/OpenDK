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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PpidJenisDokumen extends Model
{
    use SoftDeletes;

    protected $table = 'das_ppid_jenis_dokumen';

    protected $fillable = [
        'slug',
        'nama',
        'urutan',
        'status',
        'is_kunci',
    ];

    protected $casts = [
        'is_kunci' => 'boolean',
    ];

    public function dokumen()
    {
        return $this->hasMany(PpidDokumen::class, 'jenis_dokumen_id');
    }

    /**
     * Buat jenis dokumen baru. Slug dibuat dari nama bila kosong; urutan default di akhir daftar.
     */
    public static function createFromInput(array $input): self
    {
        if (empty($input['slug'])) {
            $input['slug'] = Str::slug($input['nama']);
        }

        $input['urutan'] = $input['urutan'] ?? ((int) static::max('urutan') + 1);

        return static::create($input);
    }

    /**
     * Perbarui jenis dokumen. Slug tidak dapat diubah saat jenis dikunci.
     */
    public function updateFromInput(array $input): bool
    {
        if ($this->is_kunci) {
            unset($input['slug']);
        }

        return $this->update($input);
    }

    /**
     * Jenis yang dikunci tidak dapat dihapus.
     */
    public function isDeletable(): bool
    {
        return ! $this->is_kunci;
    }

    /**
     * Balik status kunci.
     */
    public function toggleKunci(): bool
    {
        return $this->update(['is_kunci' => ! $this->is_kunci]);
    }

    /**
     * Atur ulang urutan jenis dokumen sesuai urutan id yang diterima (mulai dari 1), dalam satu transaksi.
     */
    public static function reorder(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            foreach (array_values($ids) as $index => $id) {
                static::where('id', $id)->update(['urutan' => $index + 1]);
            }
        });
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    public function scopeTidakAktif($query)
    {
        return $query->where('status', 'tidak_aktif');
    }

    public function scopeTerkunci($query)
    {
        return $query->where('is_kunci', true);
    }

    public function scopeTidakTerkunci($query)
    {
        return $query->where('is_kunci', false);
    }

    public function scopeUrut($query)
    {
        return $query->orderBy('urutan');
    }
}
