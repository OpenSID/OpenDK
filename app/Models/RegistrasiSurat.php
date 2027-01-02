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

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class RegistrasiSurat extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    /** Status permintaan nomor registrasi surat. */
    public const STATUS = [
        self::STATUS_MENUNGGU  => 'Menunggu',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_DITOLAK   => 'Ditolak',
    ];

    protected $table = 'das_registrasi_surat';

    protected $fillable = [
        'desa_id',
        'id_surat_desa',
        'judul',
        'jenis_surat',
        'tanggal_surat',
        'keterangan',
        'nama_file',
        'nama_file_asli',
        'mime_type',
        'ukuran',
        'status',
        'nomor_registrasi',
        'tahun',
        'urutan',
        'alasan_tolak',
        'diproses_oleh',
        'diproses_pada',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'ukuran'        => 'integer',
        'tahun'         => 'integer',
        'urutan'        => 'integer',
        'diproses_pada' => 'datetime',
    ];

    public function desa()
    {
        return $this->hasOne(DataDesa::class, 'desa_id', 'desa_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /**
     * Format nomor registrasi kecamatan, urut per tahun kalender.
     * Urutan dan tahun disimpan terpisah agar format dapat diubah
     * kelak tanpa migrasi data.
     */
    public static function formatNomor(int $urutan, int $tahun): string
    {
        return sprintf('REG/%03d/%d', $urutan, $tahun);
    }

    /**
     * Setujui permintaan dan terbitkan nomor registrasi berikutnya.
     *
     * Nomor diterbitkan dalam transaksi dengan lock baris agar dua
     * persetujuan bersamaan tidak mendapat urutan yang sama; unique
     * (tahun, urutan) menjadi pengaman terakhir dan dicoba ulang.
     * Nomor yang sudah terbit tidak dipakai ulang.
     *
     * @throws \DomainException bila status bukan menunggu
     */
    public function setujuiOleh(int $userId): string
    {
        $percobaan = 0;

        while (true) {
            try {
                return DB::transaction(function () use ($userId) {
                    $registrasi = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

                    if ($registrasi->status !== self::STATUS_MENUNGGU) {
                        throw new \DomainException('Permintaan nomor registrasi sudah diproses.');
                    }

                    $tahun  = (int) now()->format('Y');
                    $urutan = (int) static::where('tahun', $tahun)->lockForUpdate()->max('urutan') + 1;

                    $registrasi->update([
                        'status'           => self::STATUS_DISETUJUI,
                        'tahun'            => $tahun,
                        'urutan'           => $urutan,
                        'nomor_registrasi' => self::formatNomor($urutan, $tahun),
                        'diproses_oleh'    => $userId,
                        'diproses_pada'    => now(),
                    ]);

                    $this->refresh();

                    return $registrasi->nomor_registrasi;
                });
            } catch (QueryException $e) {
                // Urutan keburu diambil persetujuan lain; hitung ulang
                if (++$percobaan >= 3 || ! $this->isUniqueViolation($e)) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Tolak permintaan dengan alasan wajib. Desa dapat mengajukan
     * ulang id yang sama; alasan penolakan tetap tersimpan sebagai
     * riwayat sampai keputusan berikutnya.
     *
     * @throws \DomainException bila status bukan menunggu
     */
    public function tolakOleh(int $userId, string $alasan): void
    {
        DB::transaction(function () use ($userId, $alasan) {
            $registrasi = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($registrasi->status !== self::STATUS_MENUNGGU) {
                throw new \DomainException('Permintaan nomor registrasi sudah diproses.');
            }

            $registrasi->update([
                'status'        => self::STATUS_DITOLAK,
                'alasan_tolak'  => $alasan,
                'diproses_oleh' => $userId,
                'diproses_pada' => now(),
            ]);

            $this->refresh();
        });
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        return in_array((string) $e->getCode(), ['23000', '23505'], true);
    }
}
