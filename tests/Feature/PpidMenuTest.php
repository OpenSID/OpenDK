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
}
