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

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DokumenDesaRequest;
use App\Models\DokumenDesa;
use App\Services\FileUploadService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DokumenDesaController extends Controller
{
    /** MIME dokumen yang diterima sinkronisasi dokumen desa. */
    public const ALLOWED_MIMES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.oasis.opendocument.text',
        'application/vnd.oasis.opendocument.spreadsheet',
    ];

    /** Batas ukuran file dalam KB (10 MB). */
    public const MAX_SIZE_KB = 10240;

    /**
     * Sinkronisasi dokumen desa dari OpenSID (multipart).
     *
     * Satu dokumen per request. Mengirim ulang desa_id + id_dokumen_desa
     * yang sama menimpa file dan metadata dokumen sebelumnya.
     * Dokumen hanya dapat dilihat admin kecamatan, tidak tampil publik.
     *
     * @group OpenSID Integration
     *
     * @bodyParam desa_id string required Kode desa. Example: 33.24.03.2008
     * @bodyParam id_dokumen_desa integer required ID dokumen di OpenSID. Example: 1
     * @bodyParam judul string required Judul dokumen. Example: Informasi Publik 2027
     * @bodyParam jenis string required Jenis dokumen: informasi_publik, perdes, perkades, laporan, lainnya. Example: informasi_publik
     * @bodyParam tahun integer Tahun dokumen. Example: 2027
     * @bodyParam keterangan string Keterangan tambahan. Example: Dokumen informasi publik tahun 2027
     * @bodyParam file file required File dokumen pdf/doc/docx/xls/xlsx/odt/ods maks 10 MB. Example: null
     *
     * @response {
     *   "status": "success",
     *   "message": "Dokumen desa berhasil disimpan",
     *   "data": {"id": 1, "desa_id": "33.24.03.2008", "id_dokumen_desa": 1, "diperbarui": false}
     * }
     */
    public function store(DokumenDesaRequest $request, FileUploadService $fileUploadService)
    {
        $file = $request->file('file');
        $desaId = $request->input('desa_id');

        try {
            // Disk private (local): file tidak dapat diakses lewat URL publik
            $path = $fileUploadService->uploadSecure(
                $file,
                'dokumen_desa/' . $desaId,
                self::ALLOWED_MIMES,
                self::MAX_SIZE_KB,
                'local'
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status'  => 'danger',
                'message' => $e->getMessage(),
                'errors'  => ['file' => [$e->getMessage()]],
            ], 422);
        }

        try {
            $dokumen = DB::transaction(function () use ($request, $file, $desaId, $path) {
                $lama = DokumenDesa::where('desa_id', $desaId)
                    ->where('id_dokumen_desa', $request->input('id_dokumen_desa'))
                    ->lockForUpdate()
                    ->first();

                $dokumen = DokumenDesa::updateOrCreate(
                    [
                        'desa_id'         => $desaId,
                        'id_dokumen_desa' => $request->input('id_dokumen_desa'),
                    ],
                    [
                        'judul'          => $request->input('judul'),
                        'jenis'          => $request->input('jenis'),
                        'tahun'          => $request->input('tahun'),
                        'keterangan'     => $request->input('keterangan'),
                        'nama_file'      => basename($path),
                        'nama_file_asli' => $file->getClientOriginalName(),
                        'mime_type'      => $file->getMimeType(),
                        'ukuran'         => $file->getSize(),
                        'imported_at'    => now(),
                    ]
                );

                // File lama baru dihapus setelah baris menunjuk file baru
                if ($lama && $lama->nama_file !== $dokumen->nama_file) {
                    Storage::disk('local')->delete('dokumen_desa/' . $desaId . '/' . $lama->nama_file);
                }

                $dokumen->diperbarui = $lama !== null;

                return $dokumen;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            Log::error('Sinkronisasi dokumen desa gagal', [
                'error'   => $e->getMessage(),
                'desa_id' => $desaId,
            ]);

            return response()->json([
                'status'  => 'danger',
                'message' => 'Dokumen desa gagal disimpan. Periksa log OpenDK untuk detail kesalahan.',
            ], 500);
        }

        return response()->json([
            'status'  => 'success',
            'message' => $dokumen->diperbarui ? 'Dokumen desa berhasil diperbarui' : 'Dokumen desa berhasil disimpan',
            'data'    => [
                'id'              => $dokumen->id,
                'desa_id'         => $dokumen->desa_id,
                'id_dokumen_desa' => (int) $dokumen->id_dokumen_desa,
                'diperbarui'      => (bool) $dokumen->diperbarui,
            ],
        ], $dokumen->diperbarui ? 200 : 201);
    }
}
