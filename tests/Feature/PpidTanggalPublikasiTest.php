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
 * Tanggal publikasi wajib diisi saat menambah maupun mengubah dokumen PPID.
 */
class PpidTanggalPublikasiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([RoleMiddleware::class, CheckActionPermission::class]);
        $this->actingAs(User::factory()->create());
        Cache::flush();
    }

    public function test_store_tanpa_tanggal_publikasi_ditolak(): void
    {
        $this->post(route('ppid.dokumen.store'), $this->payload())
            ->assertSessionHasErrors('tanggal_publikasi');

        expect(PpidDokumen::count())->toBe(0);
    }

    public function test_store_dengan_tanggal_publikasi_berhasil(): void
    {
        $this->post(route('ppid.dokumen.store'), $this->payload(['tanggal_publikasi' => '2026-12-01']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('ppid.dokumen.index'));

        expect(PpidDokumen::count())->toBe(1);
    }

    public function test_update_tanpa_tanggal_publikasi_ditolak(): void
    {
        $jenis = PpidJenisDokumen::createFromInput(['nama' => 'Jenis Edit', 'status' => 'aktif']);
        $dokumen = PpidDokumen::create([
            'judul' => 'Dokumen Lama',
            'jenis_dokumen_id' => $jenis->id,
            'tipe_dokumen' => 'url',
            'url' => 'https://example.com/lama',
            'status' => 'terbit',
            'tanggal_publikasi' => '2026-11-01',
        ]);

        $this->put(route('ppid.dokumen.update', $dokumen), $this->payload(['judul' => 'Dokumen Baru', 'jenis_dokumen_id' => $jenis->id]))
            ->assertSessionHasErrors('tanggal_publikasi');

        expect($dokumen->fresh()->judul)->toBe('Dokumen Lama');
    }

    public function test_form_tambah_dan_edit_menandai_tanggal_wajib(): void
    {
        $jenis = PpidJenisDokumen::createFromInput(['nama' => 'Jenis Form', 'status' => 'aktif']);
        $dokumen = PpidDokumen::create([
            'judul' => 'Dokumen Form',
            'jenis_dokumen_id' => $jenis->id,
            'tipe_dokumen' => 'url',
            'url' => 'https://example.com/form',
            'status' => 'terbit',
            'tanggal_publikasi' => '2026-11-01',
        ]);

        foreach ([route('ppid.dokumen.create'), route('ppid.dokumen.edit', $dokumen)] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match('/<input[^>]*name="tanggal_publikasi"[^>]*>/', $html, $m);
            expect(str_contains($m[0] ?? '', ' required'))->toBeTrue("Input tanggal_publikasi di {$url} belum required");
        }
    }

    private function payload(array $override = []): array
    {
        $jenis = PpidJenisDokumen::createFromInput(['nama' => 'Jenis Tanggal', 'status' => 'aktif']);

        return array_merge([
            'judul' => 'Dokumen Tanggal',
            'jenis_dokumen_id' => $jenis->id,
            'tipe_dokumen' => 'url',
            'url' => 'https://example.com/dokumen',
            'status' => 'terbit',
        ], $override);
    }
}
