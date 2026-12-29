<?php

namespace Tests\Feature;

use App\Enums\PpidStatusEnum;
use App\Enums\PpidTipeDokumenEnum;
use App\Http\Middleware\CheckActionPermission;
use App\Models\PpidDokumen;
use App\Models\PpidJenisDokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

/*
 * Halaman daftar dokumen PPID: filter tanggal memakai daterangepicker, dan pencarian judul
 * cukup memakai kotak pencarian bawaan DataTables.
 */
class PpidDokumenFilterTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([RoleMiddleware::class, CheckActionPermission::class]);
        $this->actingAs(User::factory()->create());
    }

    protected function makeDokumen(string $tanggal): PpidDokumen
    {
        $jenis = PpidJenisDokumen::create([
            'slug' => 'jenis-'.uniqid(),
            'nama' => 'Jenis '.uniqid(),
            'urutan' => 1,
            'status' => PpidStatusEnum::Aktif,
            'is_kunci' => false,
        ]);

        return PpidDokumen::create([
            'judul' => 'Dokumen '.$tanggal,
            'jenis_dokumen_id' => $jenis->id,
            'tipe_dokumen' => PpidTipeDokumenEnum::Url,
            'url' => 'https://opendesa.id',
            'status' => PpidStatusEnum::Terbit,
            'tanggal_publikasi' => $tanggal,
        ]);
    }

    public function test_halaman_index_memuat_aset_daterangepicker(): void
    {
        $html = $this->get(route('ppid.dokumen.index'))->assertOk()->getContent();

        expect($html)->toContain('bower_components/bootstrap-daterangepicker/daterangepicker.js')
            ->and($html)->toContain('bower_components/moment/min/moment.min.js');
    }

    public function test_halaman_index_tidak_lagi_memiliki_pencarian_judul_terpisah(): void
    {
        $html = $this->get(route('ppid.dokumen.index'))->assertOk()->getContent();

        expect($html)->not->toContain('global-search')
            ->and($html)->not->toContain('Cari judul dokumen');
    }

    public function test_filter_tanggal_hanya_menampilkan_dokumen_dalam_rentang(): void
    {
        $dalam = $this->makeDokumen('2026-03-10');
        $luar = $this->makeDokumen('2026-06-01');

        $response = $this->getJson(route('ppid.dokumen.getdata', [
            'tanggal_mulai' => '2026-03-01',
            'tanggal_selesai' => '2026-03-31',
        ]))->assertOk();

        $ids = collect($response->json('data'))->pluck('id');
        expect($ids)->toContain($dalam->id)
            ->and($ids)->not->toContain($luar->id);
    }

    public function test_filter_tanggal_menerima_format_dd_mm_yyyy_dari_datepicker(): void
    {
        $dalam = $this->makeDokumen('2026-12-29');
        $luar = $this->makeDokumen('2026-06-01');

        // Datepicker menulis DD/MM/YYYY; rentang 28-12-2026 s.d. 29-12-2026 harus menemukan dokumen 29-12-2026.
        $response = $this->getJson(route('ppid.dokumen.getdata', [
            'tanggal_mulai' => '28/12/2026',
            'tanggal_selesai' => '29/12/2026',
        ]))->assertOk();

        $ids = collect($response->json('data'))->pluck('id');
        expect($ids)->toContain($dalam->id)
            ->and($ids)->not->toContain($luar->id);
    }
}
