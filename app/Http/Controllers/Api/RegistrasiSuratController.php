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
use App\Http\Requests\RegistrasiSuratRequest;
use App\Models\RegistrasiSurat;
use App\Rules\CekDesa;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class RegistrasiSuratController extends Controller
{
    /** Batas ukuran draft surat dalam KB (2 MB). */
    public const MAX_SIZE_KB = 2048;

    /**
     * Permintaan nomor registrasi surat dari OpenSID (multipart).
     *
     * Desa mengirim draft surat sebelum dicetak; petugas kecamatan
     * menyetujui atau menolak di menu Layanan Surat > Registrasi Surat.
     * Mengirim ulang desa_id + id_surat_desa yang sama saat masih
     * menunggu memperbarui permintaan, sesudah ditolak mengajukan ulang,
     * dan sesudah disetujui ditolak 409 agar nomor tidak berubah.
     *
     * @group OpenSID Integration
     *
     * @bodyParam desa_id string required Kode desa. Example: 33.24.03.2008
     * @bodyParam id_surat_desa integer required ID surat/draft di OpenSID. Example: 1
     * @bodyParam judul string required Judul surat. Example: Surat Keterangan Domisili
     * @bodyParam jenis_surat string required Jenis surat. Example: Surat Keterangan
     * @bodyParam tanggal_surat date required Tanggal surat (Y-m-d). Example: 2027-01-02
     * @bodyParam keterangan string Keterangan tambahan. Example: Untuk keperluan administrasi
     * @bodyParam file file Draft surat PDF maks 2 MB (opsional). Example: null
     *
     * @response {
     *   "status": "success",
     *   "message": "Permintaan nomor registrasi berhasil disimpan",
     *   "data": {"id": 1, "desa_id": "33.24.03.2008", "id_surat_desa": 1, "status": "menunggu", "nomor_registrasi": null, "diperbarui": false}
     * }
     */
    public function store(RegistrasiSuratRequest $request, FileUploadService $fileUploadService)
    {
        $desaId = $request->input('desa_id');
        $file   = $request->file('file');

        $lama = RegistrasiSurat::where('desa_id', $desaId)
            ->where('id_surat_desa', $request->input('id_surat_desa'))
            ->first();

        if ($lama && $lama->status === RegistrasiSurat::STATUS_DISETUJUI) {
            return $this->sudahDisetujui($lama);
        }

        $path = null;
        if ($file) {
            try {
                // Disk private (local): draft tidak dapat diakses lewat URL publik
                $path = $fileUploadService->uploadSecure(
                    $file,
                    'registrasi_surat/' . $desaId,
                    ['application/pdf'],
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
        }

        try {
            $hasil = DB::transaction(function () use ($request, $file, $desaId, $path) {
                $lama = RegistrasiSurat::where('desa_id', $desaId)
                    ->where('id_surat_desa', $request->input('id_surat_desa'))
                    ->lockForUpdate()
                    ->first();

                if ($lama && $lama->status === RegistrasiSurat::STATUS_DISETUJUI) {
                    return ['konflik' => $lama];
                }

                $data = [
                    'judul'         => $request->input('judul'),
                    'jenis_surat'   => $request->input('jenis_surat'),
                    'tanggal_surat' => $request->input('tanggal_surat'),
                    'keterangan'    => $request->input('keterangan'),
                    // Kirim ulang saat menunggu memperbarui, sesudah
                    // ditolak mengajukan ulang kembali menunggu
                    'status'        => RegistrasiSurat::STATUS_MENUNGGU,
                    'diproses_oleh' => null,
                    'diproses_pada' => null,
                ];

                // Tanpa file baru draft lama dipertahankan; alasan
                // penolakan lama juga tetap tersimpan sebagai riwayat
                if ($path) {
                    $data['nama_file']      = basename($path);
                    $data['nama_file_asli'] = $file->getClientOriginalName();
                    $data['mime_type']      = $file->getMimeType();
                    $data['ukuran']         = $file->getSize();
                }

                $registrasi = RegistrasiSurat::updateOrCreate(
                    [
                        'desa_id'       => $desaId,
                        'id_surat_desa' => $request->input('id_surat_desa'),
                    ],
                    $data
                );

                // Draft lama baru dihapus setelah baris menunjuk file baru
                if ($path && $lama && $lama->nama_file && $lama->nama_file !== $registrasi->nama_file) {
                    Storage::disk('local')->delete('registrasi_surat/' . $desaId . '/' . $lama->nama_file);
                }

                return ['registrasi' => $registrasi, 'diperbarui' => $lama !== null];
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            Log::error('Permintaan nomor registrasi surat gagal', [
                'error'   => $e->getMessage(),
                'desa_id' => $desaId,
            ]);

            return response()->json([
                'status'  => 'danger',
                'message' => 'Permintaan nomor registrasi gagal disimpan. Periksa log OpenDK untuk detail kesalahan.',
            ], 500);
        }

        if (isset($hasil['konflik'])) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            return $this->sudahDisetujui($hasil['konflik']);
        }

        $registrasi = $hasil['registrasi'];

        return response()->json([
            'status'  => 'success',
            'message' => $hasil['diperbarui'] ? 'Permintaan nomor registrasi berhasil diperbarui' : 'Permintaan nomor registrasi berhasil disimpan',
            'data'    => $this->dataRespons($registrasi) + ['diperbarui' => $hasil['diperbarui']],
        ], $hasil['diperbarui'] ? 200 : 201);
    }

    /**
     * Ambil status dan nomor registrasi surat milik desa.
     *
     * @group OpenSID Integration
     *
     * @queryParam desa_id string required Kode desa. Example: 33.24.03.2008
     * @queryParam id_surat_desa integer required ID surat/draft di OpenSID. Example: 1
     *
     * @response {
     *   "status": "success",
     *   "message": "Status nomor registrasi ditemukan",
     *   "data": {"id": 1, "desa_id": "33.24.03.2008", "id_surat_desa": 1, "status": "disetujui", "nomor_registrasi": "REG/001/2027", "alasan_tolak": null}
     * }
     */
    public function show(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'desa_id'       => ['required', 'string', new CekDesa()],
            'id_surat_desa' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'danger',
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Ter-scope desa_id: desa lain tidak dapat membaca permintaan desa ini
        $registrasi = RegistrasiSurat::where('desa_id', $request->input('desa_id'))
            ->where('id_surat_desa', $request->input('id_surat_desa'))
            ->first();

        if (! $registrasi) {
            return response()->json([
                'status'  => 'danger',
                'message' => 'Permintaan nomor registrasi tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Status nomor registrasi ditemukan',
            'data'    => $this->dataRespons($registrasi),
        ]);
    }

    private function sudahDisetujui(RegistrasiSurat $registrasi)
    {
        return response()->json([
            'status'  => 'danger',
            'message' => 'Permintaan nomor registrasi sudah disetujui dan tidak dapat diubah',
            'data'    => $this->dataRespons($registrasi),
        ], 409);
    }

    private function dataRespons(RegistrasiSurat $registrasi): array
    {
        return [
            'id'               => $registrasi->id,
            'desa_id'          => $registrasi->desa_id,
            'id_surat_desa'    => (int) $registrasi->id_surat_desa,
            'status'           => $registrasi->status,
            'nomor_registrasi' => $registrasi->nomor_registrasi,
            // Alasan hanya dikirim saat status ditolak; riwayat alasan
            // lama tetap tersimpan di database sesudah pengajuan ulang
            'alasan_tolak'     => $registrasi->status === RegistrasiSurat::STATUS_DITOLAK
                ? $registrasi->alasan_tolak
                : null,
        ];
    }
}
