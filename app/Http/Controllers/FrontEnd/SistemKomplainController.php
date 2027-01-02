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

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\FrontEndController;
use App\Http\Requests\FrontEnd\SistemKomplainRequest;
use App\Models\JawabKomplain;
use App\Models\Komplain;
use App\Models\Penduduk;
use App\Services\PendudukService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class SistemKomplainController extends FrontEndController
{
    public function index()
    {
        $page_title = 'SIKEMA';
        $page_description = 'Sistem Keluhan Masyarakat';

        $komplains = Komplain::with('kategori_komplain')
            ->where('status', '<>', 'DITOLAK')
            ->where('status', '<>', 'REVIEW')
            ->orderBy('created_at', 'desc')->paginate(10);

        return view('pages.komplain.index', compact('page_title', 'page_description', 'komplains'));
    }

    // TODO : Cek digunakan dimana ?
    public function indexKategori($slug)
    {
        $page_title = 'SIKEMA';
        $page_description = 'Sistem Keluhan Masyarakat';
        $komplains = Komplain::where('kategori', '=', $slug)->orderBy('created_at', 'desc')->paginate(10);

        return view('pages.komplain.index', compact('page_title', 'page_description', 'komplains'));
    }

    // TODO : Cek digunakan dimana ?
    public function indexSukses()
    {
        $page_title = 'SIKEMA';
        $page_description = 'Sistem Keluhan Masyarakat';
        $komplains = Komplain::where('status', '=', 'Selesai')->orderBy('created_at', 'desc')->paginate(10);

        return view('pages.komplain.index', compact('page_title', 'page_description', 'komplains'));
    }

    public function kirim()
    {
        $page_title = 'Kirim Keluhan';
        $page_description = 'Kirim Keluhan Baru';

        return view('pages.komplain.kirim', compact('page_title', 'page_description'));
    }

    public function tracking(Request $request)
    {
        try {
            $komplain = Komplain::where('komplain_id', '=', $request->post('tracking_id'))->firstOrFail();
            return redirect()->route('sistem-komplain.komplain', $komplain->slug);
        } catch (\Exception $e) {
            Log::error('Komplain tracking failed', [
                'error' => $e->getMessage(),
                'tracking_id' => $request->post('tracking_id'),
            ]);

            return back()->with('warning', 'Komplain tidak ditemukan!');
        }
    }

    public function store(SistemKomplainRequest $request)
    {
        try {
            $komplain = new Komplain($request->all());

            $penduduk = $this->isDatabaseGabungan()
                ? (new PendudukService)->cekPendudukNikTanggalLahir($request->input('nik'), $request->input('tanggal_lahir'))
                : Penduduk::where('nik', $komplain->nik)->first();
    
            $komplain->komplain_id = Komplain::generateID();
            $komplain->slug = str_slug($komplain->judul) . '-' . $komplain->komplain_id;
            $komplain->status = 'REVIEW';
            $komplain->dilihat = 0;
            $komplain->nama = $penduduk['nama'] ?? null;

            // memasukkan data dari api database gabungan ke detail_penduduk
            $komplain->detail_penduduk = $penduduk ? json_encode($penduduk->attributesToArray()) : null;

            // Save if lampiran available
            if ($request->hasFile('lampiran1')) {
                $lampiran1 = $request->file('lampiran1');

                // Use FileUploadService for secure file upload
                $fileUploadService = new \App\Services\FileUploadService();

                // Define allowed MIME types for image uploads
                $allowedMimes = \App\Services\FileUploadService::getAllowedMimes('image');

                // Upload file securely
                $path = $fileUploadService->uploadSecure($lampiran1, 'komplain/' . $komplain->komplain_id . '/', $allowedMimes);
                $komplain->lampiran1 = 'storage/' . $path;
            }

            if ($request->hasFile('lampiran2')) {
                $lampiran2 = $request->file('lampiran2');

                // Use FileUploadService for secure file upload
                $fileUploadService = new \App\Services\FileUploadService();

                // Define allowed MIME types for image uploads
                $allowedMimes = \App\Services\FileUploadService::getAllowedMimes('image');

                // Upload file securely
                $path = $fileUploadService->uploadSecure($lampiran2, 'komplain/' . $komplain->komplain_id . '/', $allowedMimes);
                $komplain->lampiran2 = 'storage/' . $path;
            }

            if ($request->hasFile('lampiran3')) {
                $lampiran3 = $request->file('lampiran3');

                // Use FileUploadService for secure file upload
                $fileUploadService = new \App\Services\FileUploadService();

                // Define allowed MIME types for image uploads
                $allowedMimes = \App\Services\FileUploadService::getAllowedMimes('image');

                // Upload file securely
                $path = $fileUploadService->uploadSecure($lampiran3, 'komplain/' . $komplain->komplain_id . '/', $allowedMimes);
                $komplain->lampiran3 = 'storage/' . $path;
            }

            if ($request->hasFile('lampiran4')) {
                $lampiran4 = $request->file('lampiran4');

                // Use FileUploadService for secure file upload
                $fileUploadService = new \App\Services\FileUploadService();

                // Define allowed MIME types for image uploads
                $allowedMimes = \App\Services\FileUploadService::getAllowedMimes('image');

                // Upload file securely
                $path = $fileUploadService->uploadSecure($lampiran4, 'komplain/' . $komplain->komplain_id . '/', $allowedMimes);
                $komplain->lampiran4 = 'storage/' . $path;
            }

            $komplain->save();
        } catch (\Exception $e) {
            Log::error('Komplain store failed', [
                'error' => $e->getMessage(),
                'nik' => $request->input('nik'),
            ]);

            return back()->withInput()->with('error', 'Komplain gagal dikirim!');
        }

        return redirect()->route('sistem-komplain.index')
            ->with('success', 'Komplain berhasil dikirim. Tunggu Admin untuk di review terlebih dahulu!')
            ->with('komplain_tracking_id', $komplain->komplain_id);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  slug
     *
     * @return Response
     */
    public function show($slug)
    {
        try {
            $komplain = Komplain::where('slug', '=', $slug)->firstOrFail();
        } catch (ModelNotFoundException $e) {
            abort(404);
        } catch (\Exception $e) {
            Log::error('Komplain show failed', [
                'error' => $e->getMessage(),
                'slug' => $slug,
            ]);

            return back()->withInput()->with('error', $e);
        }

        $page_title = 'Laporan';
        $page_description = 'Detail Laporan : ' . $komplain->judul;

        return view('pages.komplain.show', compact('page_title', 'page_description', 'komplain'));
    }

    public function kepuasan(Request $request, $slug)
    {
        $request->validate([
            'nilai_kepuasan' => 'required|integer|between:1,5',
        ], [
            'nilai_kepuasan.required' => 'Penilaian kepuasan harus dipilih.',
            'nilai_kepuasan.between' => 'Penilaian kepuasan harus bernilai 1 sampai 5.',
        ]);

        $komplain = Komplain::where('slug', '=', $slug)->firstOrFail();

        // Penilaian kepuasan (issue #501) hanya untuk komplain yang sudah selesai.
        if ($komplain->status !== 'SELESAI') {
            return back()->with('error', 'Penilaian kepuasan hanya dapat diberikan untuk komplain yang sudah selesai.');
        }

        if ($komplain->nilai_kepuasan !== null) {
            return back()->with('error', 'Komplain ini sudah diberi penilaian kepuasan. Terima kasih atas penilaian Anda.');
        }

        $komplain->update(['nilai_kepuasan' => (int) $request->input('nilai_kepuasan')]);

        return back()->with('success', 'Terima kasih atas penilaian kepuasan Anda.');
    }

    public function reply(Request $request, $id)
    {
        if (request()->ajax()) {
            try {
                $jawab = new JawabKomplain();
                $user = auth()->user();

                if (isset($user) && $user->can('access.admin_komplain')) {
                    request()->validate([
                        'jawaban' => 'required',
                    ]);
                    $jawab->fill($request->all());
                    $jawab->penjawab = 'Admin';
                } else {
                    request()->validate([
                        'jawaban' => 'required',
                        'nik' => 'required|numeric|nik_exists:' . $request->input('tanggal_lahir'),
                        'tanggal_lahir' => 'password_exists:' . $request->input('nik'),
                    ], [
                        'nik_exists' => 'NIK tidak ditemukan atau NIK dan Tanggal Lahir tidak sesuai.',
                        'password_exists' => 'NIK dan Tanggal Lahir tidak sesuai.',
                    ]);

                    $jawab->fill($request->all());
                    $jawab->penjawab = $request->input('nik');
                }

                $jawab->komplain_id = $id;

                $jawab->save();
                $response = [
                    'status' => 'success',
                    'msg' => 'Jawaban  berhasil disimpan!',
                ];

                return response()->json($response);
            } catch (\Exception $e) {
                Log::error('Komplain reply failed', [
                    'error' => $e->getMessage(),
                    'komplain_id' => $id,
                ]);
                $response = [
                    'status' => 'error',
                    'msg' => 'Jawaban  gagal disimpan!',
                ];

                return response()->json($response);
            }
        } else {
            return response('You not allowed!', 304);
        }
    }

    public function getJawabans(Request $request)
    {
        $jawabans = JawabKomplain::where('komplain_id', $request->input('id'))->orderBy('id', 'desc')->get();
        $komplain = Komplain::where('komplain_id', $request->input('id'))->get()[0];

        return view('pages.komplain.jawabans', compact('jawabans', 'komplain'))->render();
    }
}
