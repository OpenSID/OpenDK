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

namespace Tests\Feature;

use App\Enums\PpidStatusEnum;
use App\Enums\PpidTipeDokumenEnum;
use App\Http\Middleware\CheckActionPermission;
use App\Models\PpidDokumen;
use App\Models\PpidJenisDokumen;
use App\Models\PpidPengaturan;
use App\Models\User;
use Database\Seeders\PpidSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

/*
 * Test untuk perbaikan dari review PR #1466 (fitur dokumen PPID).
 */
class PpidDokumenReviewFixesTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    /** @var list<string> */
    protected array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Cache::flush();

        $this->withoutMiddleware([RoleMiddleware::class, CheckActionPermission::class]);

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $file) {
            if (File::exists($file)) {
                File::delete($file);
            }
        }

        parent::tearDown();
    }

    public function test_download_melayani_file_dari_storage_tanpa_bergantung_pada_symlink_public(): void
    {
        $filePath = $this->makeStoredFile();

        $dokumen = PpidDokumen::create([
            'judul' => 'Dokumen download',
            'jenis_dokumen_id' => $this->makeJenis()->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::File,
            'file_path' => $filePath,
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
            'tanggal_publikasi' => now()->toDateString(),
        ]);

        $response = $this->get(route('ppid.dokumen.download', $dokumen));

        $response->assertOk();
        $response->assertHeader('content-disposition');
    }

    public function test_download_menolak_path_yang_keluar_dari_direktori_dokumen_ppid(): void
    {
        $dokumen = PpidDokumen::create([
            'judul' => 'Dokumen traversal',
            'jenis_dokumen_id' => $this->makeJenis()->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::File,
            'file_path' => 'storage/../../.env',
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
            'tanggal_publikasi' => now()->toDateString(),
        ]);

        $response = $this->get(route('ppid.dokumen.download', $dokumen));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_download_menolak_dokumen_bertipe_url(): void
    {
        $dokumen = PpidDokumen::create([
            'judul' => 'Dokumen URL',
            'jenis_dokumen_id' => $this->makeJenis()->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::Url,
            'url' => 'https://opendesa.id',
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
            'tanggal_publikasi' => now()->toDateString(),
        ]);

        $response = $this->get(route('ppid.dokumen.download', $dokumen));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_jumlah_dokumen_per_jenis_dihitung_dengan_benar(): void
    {
        $jenis = $this->makeJenis();

        foreach (range(1, 3) as $i) {
            PpidDokumen::create([
                'judul' => "Dokumen {$i}",
                'jenis_dokumen_id' => $jenis->id,
                'tipe_dokumen' => PpidTipeDokumenEnum::Url,
                'url' => 'https://opendesa.id',
                'status' => PpidStatusEnum::Terbit,
                'tanggal_publikasi' => '2026-12-01',
                'tanggal_publikasi' => now()->toDateString(),
            ]);
        }

        $response = $this->getJson(route('ppid.jenis-dokumen.getdata'));

        $response->assertOk();
        $row = collect($response->json('data'))->firstWhere('id', $jenis->id);
        expect($row['jumlah_dokumen'])->toBe(3);
    }

    public function test_seeder_pengaturan_menyimpan_opsi_sebagai_array_bukan_json_ganda(): void
    {
        $this->seed(PpidSeeder::class);

        $opsi = PpidPengaturan::getValue('memperoleh_informasi');

        expect($opsi)->toBeArray()
            ->and($opsi)->toContain('Dikirim melalui email');
    }

    public function test_validasi_upload_menolak_file_dengan_mime_tidak_sesuai(): void
    {
        // Isi teks tapi diberi nama dan MIME klien application/pdf: deteksi MIME dari isi file harus menolaknya.
        File::ensureDirectoryExists(storage_path('framework/testing'));
        $path = storage_path('framework/testing/'.uniqid().'.pdf');
        File::put($path, str_repeat('A', 64));
        $this->createdFiles[] = $path;
        $file = new UploadedFile($path, 'dokumen.pdf', 'application/pdf', null, true);

        $response = $this->post(route('ppid.dokumen.store'), [
            'judul' => 'Dokumen palsu',
            'jenis_dokumen_id' => $this->makeJenis()->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::File,
            'file_path' => $file,
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
        ]);

        $response->assertSessionHasErrors('file_path');
    }

    protected function makeJenis(): PpidJenisDokumen
    {
        return PpidJenisDokumen::create([
            'slug' => 'jenis-'.uniqid(),
            'nama' => 'Jenis '.uniqid(),
            'urutan' => 1,
            'status' => PpidStatusEnum::Aktif,
            'is_kunci' => false,
        ]);
    }

    /** Buat file fisik di storage/app/public/ppid/dokumen dan kembalikan path relatif "storage/...". */
    protected function makeStoredFile(string $name = 'dokumen-test.pdf'): string
    {
        $directory = storage_path('app/public/ppid/dokumen');
        File::ensureDirectoryExists($directory);

        $fullPath = $directory.'/'.uniqid().'-'.$name;
        File::put($fullPath, '%PDF-1.4 test');
        $this->createdFiles[] = $fullPath;

        return 'storage/ppid/dokumen/'.basename($fullPath);
    }
}
