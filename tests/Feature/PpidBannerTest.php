<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckActionPermission;
use App\Models\PpidPengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

/*
 * Upload banner halaman PPID: gambar disimpan di disk publik, banner yang sudah ada
 * tidak tertimpa saat form disimpan tanpa memilih gambar baru, dan berkas lama dihapus saat diganti.
 */
class PpidBannerTest extends TestCase
{
    use DatabaseTransactions;

    /** @var list<string> */
    protected array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([RoleMiddleware::class, CheckActionPermission::class]);
        $this->actingAs(User::factory()->create());
        \Illuminate\Support\Facades\Cache::flush();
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

    public function test_upload_banner_disimpan_di_disk_publik(): void
    {
        $this->simpan(['banner' => UploadedFile::fake()->image('banner.jpg', 800, 300)])
            ->assertRedirect(route('ppid.pengaturan.index'));

        $banner = PpidPengaturan::getValue('banner');
        $fullPath = storage_path('app/public/'.substr($banner, strlen('storage/')));
        $this->createdFiles[] = $fullPath;

        expect($banner)->toStartWith('storage/ppid/banner/')
            ->and(File::exists($fullPath))->toBeTrue();
    }

    public function test_simpan_tanpa_gambar_baru_tidak_menimpa_banner_yang_ada(): void
    {
        $this->simpan(['banner' => UploadedFile::fake()->image('banner.jpg', 800, 300)]);
        $banner = PpidPengaturan::getValue('banner');
        $this->createdFiles[] = storage_path('app/public/'.substr($banner, strlen('storage/')));

        $this->simpan()->assertRedirect(route('ppid.pengaturan.index'));

        expect(PpidPengaturan::getValue('banner'))->toBe($banner);
    }

    public function test_banner_yang_bukan_gambar_ditolak(): void
    {
        // Isi teks dengan nama dan MIME klien image/jpeg: deteksi dari isi file harus menolaknya.
        $tmp = storage_path('framework/testing/'.uniqid().'.jpg');
        File::ensureDirectoryExists(dirname($tmp));
        File::put($tmp, 'bukan gambar');
        $this->createdFiles[] = $tmp;

        $this->simpan(['banner' => new UploadedFile($tmp, 'banner.jpg', 'image/jpeg', null, true)])
            ->assertSessionHasErrors('banner');
    }

    public function test_mengganti_banner_menghapus_berkas_lama(): void
    {
        $this->simpan(['banner' => UploadedFile::fake()->image('a.jpg', 800, 300)]);
        $lama = PpidPengaturan::getValue('banner');
        $lamaPath = storage_path('app/public/'.substr($lama, strlen('storage/')));

        $this->simpan(['banner' => UploadedFile::fake()->image('b.jpg', 800, 300)]);
        $baru = PpidPengaturan::getValue('banner');
        $this->createdFiles[] = storage_path('app/public/'.substr($baru, strlen('storage/')));

        expect($baru)->not->toBe($lama)
            ->and(File::exists($lamaPath))->toBeFalse();
    }

    public function test_halaman_menampilkan_pratinjau_banner_yang_diupload(): void
    {
        $this->simpan(['banner' => UploadedFile::fake()->image('banner.jpg', 800, 300)]);
        $banner = PpidPengaturan::getValue('banner');
        $this->createdFiles[] = storage_path('app/public/'.substr($banner, strlen('storage/')));

        $html = $this->get(route('ppid.pengaturan.index'))->assertOk()->getContent();

        expect($html)->toContain(asset($banner))
            ->and($html)->toContain('type="file"');
    }

    protected function simpan(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('ppid.pengaturan.update'), array_merge([
            'memperoleh_informasi' => ['Email'],
            'alasan_keberatan' => ['Alasan A'],
            'salinan_informasi' => ['Pos'],
        ], $overrides));
    }
}
