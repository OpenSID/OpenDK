<?php

namespace Tests\Feature;

use App\Enums\PpidStatusEnum;
use App\Enums\PpidTipeDokumenEnum;
use App\Http\Middleware\CheckActionPermission;
use App\Models\PpidDokumen;
use App\Models\PpidJenisDokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

/*
 * Test untuk temuan review /code-review pada perubahan PPID (keamanan dan logika).
 */
class PpidSecurityReviewTest extends TestCase
{
    use DatabaseTransactions;

    /** @var list<string> */
    protected array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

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

    public function test_update_dokumen_file_tanpa_berkas_baru_tetap_berhasil(): void
    {
        $dokumen = $this->makeFileDokumen();

        $this->put(route('ppid.dokumen.update', $dokumen), [
            'judul' => 'Judul diubah saja',
            'jenis_dokumen_id' => $dokumen->jenis_dokumen_id,
            'tipe_dokumen' => PpidTipeDokumenEnum::File,
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
        ])->assertRedirect(route('ppid.dokumen.index'))
            ->assertSessionHasNoErrors();

        expect($dokumen->fresh()->judul)->toBe('Judul diubah saja')
            ->and($dokumen->fresh()->file_path)->toBe($dokumen->file_path);
    }

    public function test_pindah_dari_url_ke_file_wajib_unggah_berkas(): void
    {
        $dokumen = PpidDokumen::create([
            'judul' => 'Dari URL',
            'jenis_dokumen_id' => $this->makeJenis()->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::Url,
            'url' => 'https://opendesa.id',
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
            'tanggal_publikasi' => now()->toDateString(),
        ]);

        $this->put(route('ppid.dokumen.update', $dokumen), [
            'judul' => 'Dari URL',
            'jenis_dokumen_id' => $dokumen->jenis_dokumen_id,
            'tipe_dokumen' => PpidTipeDokumenEnum::File,
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
        ])->assertSessionHasErrors('file_path');

        expect($dokumen->fresh()->tipe_dokumen)->toBe(PpidTipeDokumenEnum::Url);
    }

    public function test_berkas_baru_disimpan_di_disk_privat_bukan_disk_publik(): void
    {
        $this->post(route('ppid.dokumen.store'), [
            'judul' => 'Privat',
            'jenis_dokumen_id' => $this->makeJenis()->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::File,
            'file_path' => $this->pdfUpload(),
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
        ])->assertRedirect();

        $dokumen = PpidDokumen::where('judul', 'Privat')->firstOrFail();
        $privat = storage_path('app/'.$dokumen->file_path);
        $this->createdFiles[] = $privat;

        expect($dokumen->file_path)->not->toStartWith('storage/')
            ->and(File::exists($privat))->toBeTrue()
            ->and(File::exists(storage_path('app/public/'.$dokumen->file_path)))->toBeFalse();
    }

    public function test_halaman_show_dokumen_file_dapat_dirender(): void
    {
        $dokumen = $this->makeFileDokumen();

        $this->get(route('ppid.dokumen.show', $dokumen))->assertOk()->assertSee(route('ppid.dokumen.preview', $dokumen), false);
    }

    public function test_preview_berkas_dilayani_inline_lewat_route_privat(): void
    {
        $dokumen = $this->makeFileDokumen();

        $this->get(route('ppid.dokumen.preview', $dokumen))
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename='.basename($dokumen->file_path));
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

    protected function pdfUpload(string $name = 'dokumen.pdf'): UploadedFile
    {
        $tmp = storage_path('framework/testing/'.uniqid().'.pdf');
        File::ensureDirectoryExists(dirname($tmp));
        File::put($tmp, "%PDF-1.4\n%uji\n");
        $this->createdFiles[] = $tmp;

        return new UploadedFile($tmp, $name, 'application/pdf', null, true);
    }

    protected function makeFileDokumen(): PpidDokumen
    {
        $dir = storage_path('app/public/ppid/dokumen');
        File::ensureDirectoryExists($dir);
        $name = 'uji-'.uniqid().'.pdf';
        File::put($dir.'/'.$name, "%PDF-1.4\n%uji\n");
        $this->createdFiles[] = $dir.'/'.$name;

        return PpidDokumen::create([
            'judul' => 'Dokumen file',
            'jenis_dokumen_id' => $this->makeJenis()->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::File,
            'file_path' => 'storage/ppid/dokumen/'.$name,
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => '2026-12-01',
            'tanggal_publikasi' => now()->toDateString(),
        ]);
    }
}
