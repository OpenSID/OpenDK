<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckActionPermission;
use App\Models\PpidDokumen;
use App\Models\PpidJenisDokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

/*
 * Radio tipe dokumen harus mencentang tipe yang benar: file untuk dokumen file, url untuk dokumen URL,
 * dan file sebagai default di halaman tambah.
 */
class PpidTipeDokumenRadioTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([RoleMiddleware::class, CheckActionPermission::class]);
        $this->actingAs(User::factory()->create());
        Cache::flush();
    }

    public function test_edit_dokumen_file_mencentang_file_saja(): void
    {
        $dokumen = $this->buatDokumen('file');

        $radio = $this->radioTipe($this->get(route('ppid.dokumen.edit', $dokumen))->getContent());

        expect($radio)->toBe(['file' => true, 'url' => false]);
    }

    public function test_edit_dokumen_url_mencentang_url_saja(): void
    {
        $dokumen = $this->buatDokumen('url');

        $radio = $this->radioTipe($this->get(route('ppid.dokumen.edit', $dokumen))->getContent());

        expect($radio)->toBe(['file' => false, 'url' => true]);
    }

    public function test_create_default_mencentang_file(): void
    {
        $radio = $this->radioTipe($this->get(route('ppid.dokumen.create'))->getContent());

        expect($radio)->toBe(['file' => true, 'url' => false]);
    }

    /**
     * @return array<string, bool> nilai radio => apakah dicentang
     */
    private function radioTipe(string $html): array
    {
        preg_match_all('/<input[^>]*name="tipe_dokumen"[^>]*>/', $html, $matches);

        $hasil = [];
        foreach ($matches[0] as $tag) {
            preg_match('/value="([^"]*)"/', $tag, $value);
            $hasil[$value[1]] = str_contains($tag, ' checked');
        }

        return $hasil;
    }

    private function buatDokumen(string $tipe): PpidDokumen
    {
        $jenis = PpidJenisDokumen::createFromInput(['nama' => 'Jenis Uji '.$tipe, 'status' => 'aktif']);

        return PpidDokumen::create([
            'judul' => 'Dokumen '.$tipe,
            'jenis_dokumen_id' => $jenis->id,
            'tipe_dokumen' => $tipe,
            'url' => $tipe === 'url' ? 'https://example.com/uji' : null,
            'file_path' => $tipe === 'file' ? 'ppid/dokumen/uji.pdf' : null,
            'status' => 'terbit',
            'tanggal_publikasi' => now()->toDateString(),
        ]);
    }
}
