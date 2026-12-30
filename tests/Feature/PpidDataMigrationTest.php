<?php

namespace Tests\Feature;

use App\Models\PpidJenisDokumen;
use App\Models\PpidPengaturan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
 * Data default PPID harus ikut terpasang lewat migrasi (deploy produksi hanya menjalankan migrate),
 * dan migrasi itu aman dijalankan berulang.
 */
class PpidDataMigrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        \Illuminate\Support\Facades\Cache::flush();
    }

    public function test_migrasi_mengisi_data_default_ppid(): void
    {
        $this->runMigration();

        expect(PpidJenisDokumen::where('slug', 'berkala')->exists())->toBeTrue()
            ->and(PpidPengaturan::getValue('salinan_informasi'))->toContain('Email');
    }

    public function test_migrasi_berulang_tidak_menimpa_atau_menduplikasi(): void
    {
        $this->runMigration();
        PpidPengaturan::setValue('banner', 'banner-admin.jpg', 'Banner PPID');
        PpidJenisDokumen::where('slug', 'berkala')->update(['nama' => 'Berkala (ubahan)']);

        $this->runMigration();

        expect(PpidPengaturan::getValue('banner'))->toBe('banner-admin.jpg')
            ->and(PpidJenisDokumen::where('slug', 'berkala')->value('nama'))->toBe('Berkala (ubahan)')
            ->and(DB::table('das_ppid_jenis_dokumen')->where('slug', 'berkala')->count())->toBe(1);
    }

    public function test_migrasi_tidak_menghidupkan_kembali_data_yang_dihapus(): void
    {
        $this->runMigration();
        PpidJenisDokumen::where('slug', 'berkala')->firstOrFail()->delete();

        $this->runMigration();

        expect(DB::table('das_ppid_jenis_dokumen')->where('slug', 'berkala')->count())->toBe(1)
            ->and(PpidJenisDokumen::where('slug', 'berkala')->exists())->toBeFalse();
    }

    protected function runMigration(): void
    {
        $migration = require database_path('migrations/2026_12_29_120000_isi_data_default_ppid.php');
        $migration->up();
    }
}
