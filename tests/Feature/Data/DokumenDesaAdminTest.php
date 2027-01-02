<?php

use App\Models\DataDesa;
use App\Models\DokumenDesa;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

function buatDokumenDesa(array $extra = []): DokumenDesa
{
    $desa = DataDesa::factory()->create();

    $dokumen = DokumenDesa::create(array_merge([
        'desa_id'         => $desa->desa_id,
        'id_dokumen_desa' => 1,
        'judul'           => 'Informasi Publik 2027',
        'jenis'           => 'informasi_publik',
        'tahun'           => 2027,
        'keterangan'      => null,
        'nama_file'       => 'berkas-aman.pdf',
        'nama_file_asli'  => 'informasi-publik.pdf',
        'mime_type'       => 'application/pdf',
        'ukuran'          => 2048,
        'imported_at'     => now(),
    ], $extra));

    Storage::disk('local')->put('dokumen_desa/' . $dokumen->desa_id . '/' . $dokumen->nama_file, '%PDF-1.4 isi');

    return $dokumen;
}

function userDokumenDesa(array $permissions): User
{
    foreach (['access.data', 'access.data.dokumen_desa', 'access.data.dokumen_desa.view', 'access.data.dokumen_desa.delete'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['slug' => $name]);
    }

    $user = User::factory()->create();
    $user->givePermissionTo(array_merge(['access.data'], $permissions));

    return $user;
}

function payloadDataTablesDokumenDesa(array $extra = []): array
{
    return array_merge([
        'draw'                      => 1,
        'start'                     => 0,
        'length'                    => 10,
        'search'                    => ['value' => '', 'regex' => 'false'],
        'columns[0][data]'          => 'aksi',
        'columns[0][name]'          => 'aksi',
        'columns[0][searchable]'    => 'false',
        'columns[0][orderable]'     => 'false',
        'columns[0][search][value]' => '',
        'columns[1][data]'          => 'nama_desa',
        'columns[1][name]'          => 'nama_desa',
        'columns[1][search][value]' => '',
        'columns[2][data]'          => 'judul',
        'columns[2][name]'          => 'judul',
        'columns[2][search][value]' => '',
        'order[0][column]'          => '1',
        'order[0][dir]'             => 'asc',
    ], $extra);
}

beforeEach(function () {
    Storage::fake('local');
});

describe('Admin Data Dokumen Desa', function () {
    test('tanpa login ditolak', function () {
        $dokumen = buatDokumenDesa();
        // TestCase otomatis login user pertama; keluar dulu untuk uji tamu
        auth()->logout();

        $this->get(route('data.dokumen-desa.index'))->assertRedirect(route('login'));
        $this->get(route('data.dokumen-desa.download', $dokumen->id))->assertRedirect(route('login'));
    });

    test('user tanpa permission ditolak', function () {
        buatDokumenDesa();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('data.dokumen-desa.index'))->assertStatus(403);
    });

    test('index tampil untuk user berpermission view', function () {
        $user = userDokumenDesa(['access.data.dokumen_desa', 'access.data.dokumen_desa.view']);

        $this->actingAs($user)
            ->get(route('data.dokumen-desa.index'))
            ->assertOk()
            ->assertViewIs('data.dokumen-desa.index')
            ->assertSee('Dokumen Desa');
    });

    test('getdata mengembalikan dokumen dan filter jenis+tahun bekerja', function () {
        $user = userDokumenDesa(['access.data.dokumen_desa', 'access.data.dokumen_desa.view']);
        buatDokumenDesa();
        buatDokumenDesa(['id_dokumen_desa' => 2, 'judul' => 'Perdes APBDes', 'jenis' => 'perdes', 'tahun' => 2026]);

        $semua = $this->actingAs($user)->postJson(
            route('data.dokumen-desa.getdata'),
            payloadDataTablesDokumenDesa(),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $semua->assertOk()->assertJson(['recordsTotal' => 2]);

        $terfilter = $this->actingAs($user)->postJson(
            route('data.dokumen-desa.getdata'),
            payloadDataTablesDokumenDesa(['jenis' => 'perdes', 'tahun' => 2026]),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $terfilter->assertOk()->assertJson(['recordsFiltered' => 1]);
        expect($terfilter->json('data.0.judul'))->toBe('Perdes APBDes')
            ->and($terfilter->json('data.0.jenis'))->toBe('Peraturan Desa');
    });

    test('download berlogin mengunduh dengan nama asli', function () {
        $user = userDokumenDesa(['access.data.dokumen_desa', 'access.data.dokumen_desa.view']);
        $dokumen = buatDokumenDesa();

        $this->actingAs($user)
            ->get(route('data.dokumen-desa.download', $dokumen->id))
            ->assertOk()
            ->assertDownload('informasi-publik.pdf');
    });

    test('destroy menghapus file dan baris, butuh permission delete', function () {
        $dokumen = buatDokumenDesa();
        $path = 'dokumen_desa/' . $dokumen->desa_id . '/' . $dokumen->nama_file;

        $tanpaDelete = userDokumenDesa(['access.data.dokumen_desa', 'access.data.dokumen_desa.view']);
        $this->actingAs($tanpaDelete)
            ->delete(route('data.dokumen-desa.destroy', $dokumen->id))
            ->assertStatus(403);
        expect(DokumenDesa::count())->toBe(1);

        $denganDelete = userDokumenDesa(['access.data.dokumen_desa', 'access.data.dokumen_desa.view', 'access.data.dokumen_desa.delete']);
        $this->actingAs($denganDelete)
            ->delete(route('data.dokumen-desa.destroy', $dokumen->id))
            ->assertRedirect(route('data.dokumen-desa.index'))
            ->assertSessionHas('success');

        expect(DokumenDesa::count())->toBe(0);
        Storage::disk('local')->assertMissing($path);
    });
});
