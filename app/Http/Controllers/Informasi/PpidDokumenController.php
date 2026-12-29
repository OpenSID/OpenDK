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

namespace App\Http\Controllers\Informasi;

use App\Enums\PpidStatusEnum;
use App\Enums\PpidTipeDokumenEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\PpidDokumenRequest;
use App\Models\PpidDokumen;
use App\Models\PpidJenisDokumen;
use App\Services\PpidDokumenFileService;
use App\Traits\HandlesFileUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Yajra\DataTables\Facades\DataTables;

class PpidDokumenController extends Controller
{
    use HandlesFileUpload;

    /** Field yang boleh diisi dari form; field lain di request diabaikan. */
    private const FIELDS = [
        'judul',
        'jenis_dokumen_id',
        'tipe_dokumen',
        'file_path',
        'url',
        'ringkasan',
        'status',
        'tanggal_publikasi',
    ];

    public function __construct(private PpidDokumenFileService $files) {}

    public function index(): View
    {
        $page_title = 'Dokumen PPID';
        $page_description = 'Daftar Dokumen PPID';
        $jenis_dokumen = PpidJenisDokumen::aktif()->get();

        return view('ppid.dokumen.index', compact('page_title', 'page_description', 'jenis_dokumen'));
    }

    public function getData(Request $request): JsonResponse
    {
        $query = PpidDokumen::with('jenisDokumen');

        if ($request->filled('jenis_dokumen_id')) {
            $query->where('jenis_dokumen_id', $request->jenis_dokumen_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('tipe_dokumen')) {
            $query->where('tipe_dokumen', $request->tipe_dokumen);
        }
        if ($request->filled('tanggal_mulai') && $request->filled('tanggal_selesai')) {
            $query->whereBetween('tanggal_publikasi', [$request->tanggal_mulai, $request->tanggal_selesai]);
        }

        return DataTables::of($query)
            ->addColumn('aksi', function ($row) {
                $data['show_url'] = route('ppid.dokumen.show', $row->id);
                $data['edit_url'] = route('ppid.dokumen.edit', $row->id);
                $data['delete_url'] = route('ppid.dokumen.destroy', $row->id);

                if ($row->tipe_dokumen === PpidTipeDokumenEnum::File) {
                    $data['download_url'] = route('ppid.dokumen.download', $row->id);
                }

                return view('forms.aksi', $data);
            })
            ->editColumn('status', function ($row) {
                $badgeClass = $row->status === PpidStatusEnum::Terbit ? 'label-success' : 'label-danger';

                return "<span class=\"label {$badgeClass}\">".PpidStatusEnum::options()[$row->status].'</span>';
            })
            ->editColumn('tipe_dokumen', function ($row) {
                $badgeClass = $row->tipe_dokumen === PpidTipeDokumenEnum::File ? 'label-info' : 'label-warning';

                return "<span class=\"label {$badgeClass}\">".strtoupper($row->tipe_dokumen).'</span>';
            })
            ->editColumn('jenis_dokumen', function ($row) {
                return $row->jenisDokumen->nama ?? '-';
            })
            ->editColumn('tanggal_publikasi', function ($row) {
                return $row->tanggal_publikasi ? $row->tanggal_publikasi->format('d/m/Y') : '-';
            })
            ->filterColumn('tanggal_publikasi', function ($query, $keyword) {
                $query->whereRaw("DATE_FORMAT(tanggal_publikasi, '%d/%m/%Y') LIKE ?", ["%{$keyword}%"]);
            })
            ->rawColumns(['aksi', 'status', 'tipe_dokumen'])
            ->make(true);
    }

    public function create(): View
    {
        $page_title = 'Dokumen PPID';
        $page_description = 'Tambah Dokumen PPID';
        $jenis_dokumen = PpidJenisDokumen::aktif()->pluck('nama', 'id');
        $tipe_dokumen_options = PpidTipeDokumenEnum::options();
        $status_options = PpidStatusEnum::options();

        return view('ppid.dokumen.create', compact(
            'page_title',
            'page_description',
            'jenis_dokumen',
            'tipe_dokumen_options',
            'status_options'
        ));
    }

    public function store(PpidDokumenRequest $request): RedirectResponse
    {
        try {
            $input = $request->safe()->only(self::FIELDS);

            if ($input['tipe_dokumen'] === PpidTipeDokumenEnum::File) {
                $this->handleFileUpload($request, $input, 'file_path', PpidDokumenFileService::DIRECTORY);
                $input['url'] = null;
            } else {
                $input['file_path'] = null;
            }

            PpidDokumen::create($input);

            return redirect()->route('ppid.dokumen.index')
                ->with('success', 'Dokumen PPID berhasil ditambahkan!');
        } catch (\Exception $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'Dokumen PPID gagal ditambahkan!');
        }
    }

    public function show(PpidDokumen $dokumen): View
    {
        $page_title = 'Dokumen PPID';
        $page_description = 'Detail Dokumen PPID';

        return view('ppid.dokumen.show', compact('page_title', 'page_description', 'dokumen'));
    }

    public function edit(PpidDokumen $dokumen): View
    {
        $page_title = 'Dokumen PPID';
        $page_description = 'Ubah Dokumen PPID';
        $jenis_dokumen = PpidJenisDokumen::aktif()->pluck('nama', 'id');
        $tipe_dokumen_options = PpidTipeDokumenEnum::options();
        $status_options = PpidStatusEnum::options();

        return view('ppid.dokumen.edit', compact(
            'page_title',
            'page_description',
            'dokumen',
            'jenis_dokumen',
            'tipe_dokumen_options',
            'status_options'
        ));
    }

    public function update(PpidDokumenRequest $request, PpidDokumen $dokumen): RedirectResponse
    {
        try {
            $input = $request->safe()->only(self::FIELDS);

            // Tipe URL: hapus berkas lama (bila ada) dan pastikan file_path kosong.
            if ($input['tipe_dokumen'] === PpidTipeDokumenEnum::Url) {
                if ($dokumen->tipe_dokumen === PpidTipeDokumenEnum::File) {
                    $this->files->delete($dokumen->file_path);
                }
                $input['file_path'] = null;
            }

            // Pindah dari URL ke FILE: kosongkan url.
            if ($dokumen->tipe_dokumen === PpidTipeDokumenEnum::Url && $input['tipe_dokumen'] === PpidTipeDokumenEnum::File) {
                $input['url'] = null;
            }

            if ($input['tipe_dokumen'] === PpidTipeDokumenEnum::File) {
                if ($request->hasFile('file_path')) {
                    // Ganti berkas: hapus yang lama sebelum mengunggah yang baru.
                    $this->files->delete($dokumen->file_path);
                    $this->handleFileUpload($request, $input, 'file_path', PpidDokumenFileService::DIRECTORY);
                    $input['url'] = null;
                } elseif (! empty($dokumen->file_path)) {
                    // Tanpa berkas baru, pertahankan berkas yang ada.
                    $input['file_path'] = $dokumen->file_path;
                }
            }

            $dokumen->update($input);

            return redirect()->route('ppid.dokumen.index')
                ->with('success', 'Dokumen PPID berhasil diubah!');
        } catch (\Exception $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'Dokumen PPID gagal diubah!');
        }
    }

    public function destroy(PpidDokumen $dokumen): RedirectResponse
    {
        try {
            $dokumen->delete();

            return redirect()->route('ppid.dokumen.index')
                ->with('success', 'Dokumen PPID berhasil dihapus!');
        } catch (\Exception $e) {
            report($e);

            return redirect()->route('ppid.dokumen.index')
                ->with('error', 'Dokumen PPID gagal dihapus!');
        }
    }

    /**
     * Unduh berkas dokumen PPID. Hanya untuk dokumen bertipe file yang berkasnya berada
     * di direktori dokumen PPID.
     */
    public function download(PpidDokumen $dokumen): BinaryFileResponse|RedirectResponse
    {
        try {
            if ($dokumen->tipe_dokumen !== PpidTipeDokumenEnum::File) {
                return back()->with('error', 'Dokumen ini bukan tipe file.');
            }

            if (empty($dokumen->file_path)) {
                return back()->with('error', 'File tidak ditemukan.');
            }

            $filePath = $this->files->resolve($dokumen->file_path);

            if ($filePath === null) {
                report(new \Exception("PPID Dokumen path tidak valid: {$dokumen->file_path}"));

                return back()->with('error', 'File tidak valid.');
            }

            if (! is_file($filePath)) {
                report(new \Exception("PPID Dokumen file not found: {$filePath}"));

                return back()->with('error', 'File tidak ditemukan atau telah dihapus.');
            }

            if (! is_readable($filePath)) {
                report(new \Exception("PPID Dokumen file not readable: {$filePath}"));

                return back()->with('error', 'File tidak dapat dibaca.');
            }

            return response()->download($filePath);
        } catch (\Exception $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan saat mengunduh file.');
        }
    }
}
