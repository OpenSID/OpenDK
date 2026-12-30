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
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

/*
 * Test untuk sisa temuan review PR #1466 (fitur dokumen PPID).
 */
class PpidReviewRemainingFixesTest extends TestCase
{
    use DatabaseTransactions;

    /** @var list<string> */
    protected array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Cache::flush();

        $this->withoutMiddleware([RoleMiddleware::class, CheckActionPermission::class]);
        $this->actingAs(User::factory()->create());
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

    public function test_store_dokumen_tidak_menerima_field_di_luar_form(): void
    {
        $jenis = $this->makeJenis();

        $this->post(route('ppid.dokumen.store'), [
            'id' => 987654,
            'created_at' => '2020-01-01 00:00:00',
            'judul' => 'Dokumen aman',
            'jenis_dokumen_id' => $jenis->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::Url,
            'url' => 'https://opendesa.id',
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
        ]);

        $dokumen = PpidDokumen::where('judul', 'Dokumen aman')->first();
        expect($dokumen)->not->toBeNull()
            ->and($dokumen->id)->not->toBe(987654)
            ->and($dokumen->created_at->year)->not->toBe(2020);
    }

    public function test_reorder_jenis_dokumen_mengatur_urutan_sesuai_urutan_request(): void
    {
        $a = $this->makeJenis(['urutan' => 1]);
        $b = $this->makeJenis(['urutan' => 2]);

        $this->postJson(route('ppid.jenis-dokumen.reorder'), ['order' => [$b->id, $a->id]])
            ->assertOk()
            ->assertJson(['success' => true]);

        expect($b->fresh()->urutan)->toBe(1)
            ->and($a->fresh()->urutan)->toBe(2);
    }

    public function test_toggle_kunci_membalik_status_kunci(): void
    {
        $jenis = $this->makeJenis(['is_kunci' => false]);

        $this->post(route('ppid.jenis-dokumen.toggle-kunci', $jenis))->assertRedirect();

        expect($jenis->fresh()->is_kunci)->toBeTrue();
    }

    public function test_jenis_dokumen_terkunci_tidak_dapat_dihapus(): void
    {
        $jenis = $this->makeJenis(['is_kunci' => true]);

        $this->delete(route('ppid.jenis-dokumen.destroy', $jenis))
            ->assertRedirect()
            ->assertSessionHas('error');

        expect(PpidJenisDokumen::find($jenis->id))->not->toBeNull();
    }

    public function test_update_pengaturan_menyimpan_opsi_dan_bisa_dibaca_ulang(): void
    {
        $this->post(route('ppid.pengaturan.update'), [
            'memperoleh_informasi' => ['Via WhatsApp'],
            'alasan_keberatan' => ['Alasan A'],
            'salinan_informasi' => ['Email', 'Pos'],
        ])->assertRedirect();

        expect(PpidPengaturan::getValue('memperoleh_informasi'))->toBe(['Via WhatsApp'])
            ->and(PpidPengaturan::getValue('salinan_informasi'))->toBe(['Email', 'Pos']);
    }

    public function test_update_ke_tipe_url_mengosongkan_file_path_dan_menghapus_berkas_lama(): void
    {
        $dir = storage_path('app/public/ppid/dokumen');
        File::ensureDirectoryExists($dir);
        $name = 'lama-'.uniqid().'.pdf';
        File::put($dir.'/'.$name, '%PDF');

        $dokumen = PpidDokumen::create([
            'judul' => 'Pindah ke URL',
            'jenis_dokumen_id' => $this->makeJenis()->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::File,
            'file_path' => 'storage/ppid/dokumen/'.$name,
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
            'tanggal_publikasi' => now()->toDateString(),
        ]);

        $this->put(route('ppid.dokumen.update', $dokumen), [
            'judul' => 'Pindah ke URL',
            'jenis_dokumen_id' => $dokumen->jenis_dokumen_id,
            'tipe_dokumen' => PpidTipeDokumenEnum::Url,
            'url' => 'https://opendesa.id',
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
        ])->assertRedirect();

        $fresh = $dokumen->fresh();
        expect($fresh->tipe_dokumen)->toBe(PpidTipeDokumenEnum::Url)
            ->and($fresh->file_path)->toBeNull()
            ->and(File::exists($dir.'/'.$name))->toBeFalse();
    }

    public function test_halaman_index_dan_pengaturan_dapat_dirender(): void
    {
        $this->get(route('ppid.dokumen.index'))->assertOk();
        $this->get(route('ppid.jenis-dokumen.index'))->assertOk();
        $this->get(route('ppid.pengaturan.index'))->assertOk();
        $jenis = $this->makeJenis();
        $dokumen = PpidDokumen::create([
            'judul' => 'Smoke',
            'jenis_dokumen_id' => $jenis->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::Url,
            'url' => 'https://opendesa.id',
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
            'tanggal_publikasi' => now()->toDateString(),
        ]);

        $this->get(route('ppid.dokumen.create'))->assertOk();
        $this->get(route('ppid.dokumen.show', $dokumen))->assertOk();
        $this->get(route('ppid.dokumen.edit', $dokumen))->assertOk();
        $this->get(route('ppid.jenis-dokumen.create'))->assertOk();
        $this->get(route('ppid.jenis-dokumen.show', $jenis))->assertOk();
        $this->get(route('ppid.jenis-dokumen.edit', $jenis))->assertOk();
    }

    public function test_upload_lalu_unduh_dokumen_file_berjalan_end_to_end(): void
    {
        $jenis = $this->makeJenis();
        $pdf = \Illuminate\Http\UploadedFile::fake()->createWithContent('laporan.pdf', "%PDF-1.4\n%test\n");

        $this->post(route('ppid.dokumen.store'), [
            'judul' => 'Laporan E2E',
            'jenis_dokumen_id' => $jenis->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::File,
            'file_path' => $pdf,
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
        ])->assertRedirect(route('ppid.dokumen.index'));

        $dokumen = PpidDokumen::where('judul', 'Laporan E2E')->firstOrFail();
        $this->trackStoredFile(storage_path('app/'.$dokumen->file_path));

        expect($dokumen->file_path)->toStartWith('ppid/dokumen/');
        $this->get(route('ppid.dokumen.download', $dokumen))->assertOk();
    }

    public function test_store_jenis_dokumen_tanpa_urutan_mendapat_urutan_berikutnya(): void
    {
        $this->makeJenis(['urutan' => 7]);

        $this->post(route('ppid.jenis-dokumen.store'), [
            'nama' => 'Jenis baru',
            'slug' => 'jenis-baru-'.uniqid(),
            'status' => PpidStatusEnum::Aktif,
        ])->assertRedirect();

        $baru = PpidJenisDokumen::where('nama', 'Jenis baru')->firstOrFail();
        expect($baru->urutan)->toBe(8);
    }

    public function test_update_dokumen_file_mengganti_berkas_lama(): void
    {
        $dir = storage_path('app/public/ppid/dokumen');
        File::ensureDirectoryExists($dir);
        $lama = $dir.'/lama-'.uniqid().'.pdf';
        File::put($lama, '%PDF lama');
        $this->createdFiles[] = $lama;

        $dokumen = PpidDokumen::create([
            'judul' => 'Ganti berkas',
            'jenis_dokumen_id' => $this->makeJenis()->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::File,
            'file_path' => 'storage/ppid/dokumen/'.basename($lama),
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
            'tanggal_publikasi' => now()->toDateString(),
        ]);

        $tmp = storage_path('framework/testing/'.uniqid().'.pdf');
        File::ensureDirectoryExists(dirname($tmp));
        File::put($tmp, "%PDF-1.4\n%baru\n");
        $this->createdFiles[] = $tmp;
        $baru = new UploadedFile($tmp, 'baru.pdf', 'application/pdf', null, true);

        $this->put(route('ppid.dokumen.update', $dokumen), [
            'judul' => 'Ganti berkas',
            'jenis_dokumen_id' => $dokumen->jenis_dokumen_id,
            'tipe_dokumen' => PpidTipeDokumenEnum::File,
            'file_path' => $baru,
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
        ])->assertRedirect();

        $fresh = $dokumen->fresh();
        $this->createdFiles[] = storage_path('app/'.$fresh->file_path);

        expect($fresh->file_path)->toStartWith('ppid/dokumen/')
            ->and($fresh->file_path)->not->toBe('storage/ppid/dokumen/'.basename($lama))
            ->and(File::exists($lama))->toBeFalse();
    }

    public function test_getvalue_memakai_cache_dan_cache_dibersihkan_saat_setvalue(): void
    {
        PpidPengaturan::setValue('banner', 'awal.jpg', 'Banner PPID');
        expect(PpidPengaturan::getValue('banner'))->toBe('awal.jpg');

        // Update langsung ke database (melewati model) tidak boleh terlihat selama cache masih berlaku.
        PpidPengaturan::query()->where('kunci', 'banner')->update(['nilai' => json_encode('langsung.jpg')]);
        expect(PpidPengaturan::getValue('banner'))->toBe('awal.jpg');

        PpidPengaturan::setValue('banner', 'baru.jpg', 'Banner PPID');
        expect(PpidPengaturan::getValue('banner'))->toBe('baru.jpg');
    }

    protected function makeJenis(array $overrides = []): PpidJenisDokumen
    {
        return PpidJenisDokumen::create(array_merge([
            'slug' => 'jenis-'.uniqid(),
            'nama' => 'Jenis '.uniqid(),
            'urutan' => 1,
            'status' => PpidStatusEnum::Aktif,
            'is_kunci' => false,
        ], $overrides));
    }

    protected function trackStoredFile(string $fullPath): void
    {
        $this->createdFiles[] = $fullPath;
    }
}
