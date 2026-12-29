<?php

namespace Tests\Feature;

use App\Models\PpidJenisDokumen;
use App\Models\PpidPengaturan;
use Database\Seeders\PpidSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/*
 * Seeder PPID harus aman dijalankan berulang: tidak menimpa perubahan admin,
 * tidak menduplikasi data, dan tidak gagal bila data default pernah dihapus (soft delete).
 */
class PpidSeederIdempotenTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeder_tidak_menimpa_nilai_pengaturan_yang_diubah_admin(): void
    {
        $this->seed(PpidSeeder::class);
        PpidPengaturan::setValue('banner', 'banner-admin.jpg', 'Banner PPID');

        $this->seed(PpidSeeder::class);

        expect(PpidPengaturan::getValue('banner'))->toBe('banner-admin.jpg');
    }

    public function test_seeder_tidak_menimpa_jenis_dokumen_yang_diubah_admin(): void
    {
        $this->seed(PpidSeeder::class);
        PpidJenisDokumen::where('slug', 'berkala')->update(['nama' => 'Berkala (ubahan)', 'urutan' => 9]);

        $this->seed(PpidSeeder::class);

        $jenis = PpidJenisDokumen::where('slug', 'berkala')->firstOrFail();
        expect($jenis->nama)->toBe('Berkala (ubahan)')
            ->and($jenis->urutan)->toBe(9);
    }

    public function test_seeder_berulang_tidak_menduplikasi_data(): void
    {
        $this->seed(PpidSeeder::class);
        $this->seed(PpidSeeder::class);

        expect(PpidJenisDokumen::withTrashed()->where('slug', 'berkala')->count())->toBe(1)
            ->and(PpidPengaturan::withTrashed()->where('kunci', 'banner')->count())->toBe(1);
    }

    public function test_seeder_tidak_gagal_bila_data_default_pernah_dihapus(): void
    {
        $this->seed(PpidSeeder::class);
        PpidJenisDokumen::where('slug', 'berkala')->firstOrFail()->delete();
        PpidPengaturan::where('kunci', 'banner')->firstOrFail()->delete();

        $this->seed(PpidSeeder::class);

        expect(PpidJenisDokumen::withTrashed()->where('slug', 'berkala')->count())->toBe(1)
            ->and(PpidPengaturan::withTrashed()->where('kunci', 'banner')->count())->toBe(1);
    }
}
