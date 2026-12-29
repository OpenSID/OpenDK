<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/*
 * Menu admin untuk halaman PPID harus tampil bagi peran yang berhak mengakses route PPID.
 */
class PpidMenuTest extends TestCase
{
    use DatabaseTransactions;

    public function test_menu_ppid_tampil_untuk_super_admin(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']));

        $html = $this->renderSidebar($user);

        expect($html)->toContain(route('ppid.dokumen.index'))
            ->and($html)->toContain(route('ppid.jenis-dokumen.index'))
            ->and($html)->toContain(route('ppid.pengaturan.index'));
    }

    public function test_menu_ppid_tidak_tampil_untuk_pengguna_tanpa_peran(): void
    {
        $html = $this->renderSidebar(User::factory()->create());

        expect($html)->not->toContain(route('ppid.dokumen.index'));
    }

    protected function renderSidebar(User $user): string
    {
        Auth::login($user);

        $profil = (object) [
            'file_logo' => null,
            'nama_kabupaten' => 'Uji',
            'nama_kecamatan' => 'Uji',
        ];

        return view('layouts.fragments.sidebar', compact('profil'))->render();
    }
}

class PpidMenuActiveStateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_di_halaman_ppid_hanya_menu_ppid_yang_aktif(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']));
        Auth::login($user);
        $this->app->instance('request', \Illuminate\Http\Request::create('/informasi/ppid/pengaturan', 'GET'));

        $profil = (object) ['file_logo' => null, 'nama_kabupaten' => 'Uji', 'nama_kecamatan' => 'Uji'];
        $html = view('layouts.fragments.sidebar', compact('profil'))->render();

        expect(preg_match('/class="treeview active">\s*<a href="#"><i class="fa fa-archive">/', $html))->toBe(0)
            ->and(preg_match('/class="treeview active">\s*<a href="#"><i class="fa fa-university">/', $html))->toBe(1);
    }
}
