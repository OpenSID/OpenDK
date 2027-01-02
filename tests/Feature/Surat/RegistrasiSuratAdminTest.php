<?php

use App\Models\DataDesa;
use App\Models\Permission;
use App\Models\RegistrasiSurat;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

function buatRegistrasiSurat(array $extra = []): RegistrasiSurat
{
    $desa = DataDesa::factory()->create();

    $registrasi = RegistrasiSurat::create(array_merge([
        'desa_id'       => $desa->desa_id,
        'id_surat_desa' => 1,
        'judul'         => 'Surat Keterangan Domisili',
        'jenis_surat'   => 'Surat Keterangan',
        'tanggal_surat' => '2027-01-02',
        'keterangan'    => null,
        'nama_file'     => 'draft-aman.pdf',
        'nama_file_asli' => 'draft-surat.pdf',
        'mime_type'     => 'application/pdf',
        'ukuran'        => 2048,
        'status'        => RegistrasiSurat::STATUS_MENUNGGU,
    ], $extra));

    if ($registrasi->nama_file) {
        Storage::disk('local')->put('registrasi_surat/' . $registrasi->desa_id . '/' . $registrasi->nama_file, '%PDF-1.4 isi');
    }

    return $registrasi;
}

function userRegistrasiSurat(array $permissions): User
{
    foreach (['access.surat', 'access.surat.registrasi', 'access.surat.registrasi.view', 'access.surat.registrasi.edit'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['slug' => $name]);
    }

    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

function payloadDataTablesRegistrasiSurat(array $extra = []): array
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

describe('Admin Registrasi Surat', function () {
    test('tanpa login ditolak', function () {
        $registrasi = buatRegistrasiSurat();
        // TestCase otomatis login user pertama; keluar dulu untuk uji tamu
        auth()->logout();

        $this->get(route('surat.registrasi.index'))->assertRedirect(route('login'));
        $this->get(route('surat.registrasi.berkas', $registrasi->id))->assertRedirect(route('login'));
    });

    test('user tanpa permission ditolak', function () {
        buatRegistrasiSurat();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('surat.registrasi.index'))->assertStatus(403);
    });

    test('index dan detail tampil untuk user berpermission view', function () {
        $registrasi = buatRegistrasiSurat();
        $user       = userRegistrasiSurat(['access.surat.registrasi.view']);

        $this->actingAs($user)
            ->get(route('surat.registrasi.index'))
            ->assertOk()
            ->assertViewIs('surat.registrasi.index')
            ->assertSee('Registrasi Surat');

        $this->actingAs($user)
            ->get(route('surat.registrasi.show', $registrasi->id))
            ->assertOk()
            ->assertViewIs('surat.registrasi.show')
            ->assertSee('Surat Keterangan Domisili');
    });

    test('getdata mengembalikan permintaan dan filter status bekerja', function () {
        $user = userRegistrasiSurat(['access.surat.registrasi.view']);
        buatRegistrasiSurat();
        buatRegistrasiSurat([
            'id_surat_desa'    => 2,
            'judul'            => 'Surat Pengantar',
            'status'           => RegistrasiSurat::STATUS_DISETUJUI,
            'nomor_registrasi' => 'REG/001/' . now()->format('Y'),
            'tahun'            => (int) now()->format('Y'),
            'urutan'           => 1,
        ]);

        $semua = $this->actingAs($user)->getJson(
            route('surat.registrasi.getdata') . '?' . http_build_query(payloadDataTablesRegistrasiSurat()),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $semua->assertOk()->assertJson(['recordsTotal' => 2]);

        $terfilter = $this->actingAs($user)->getJson(
            route('surat.registrasi.getdata') . '?' . http_build_query(payloadDataTablesRegistrasiSurat(['status' => 'disetujui'])),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $terfilter->assertOk()->assertJson(['recordsFiltered' => 1]);
        expect($terfilter->json('data.0.judul'))->toBe('Surat Pengantar')
            ->and($terfilter->json('data.0.nomor_registrasi'))->toBe('REG/001/' . now()->format('Y'));
    });

    test('unduh draft butuh permission view dan memakai nama asli', function () {
        $registrasi = buatRegistrasiSurat();

        $tanpaView = User::factory()->create();
        $this->actingAs($tanpaView)
            ->get(route('surat.registrasi.berkas', $registrasi->id))
            ->assertStatus(403);

        $denganView = userRegistrasiSurat(['access.surat.registrasi.view']);
        $this->actingAs($denganView)
            ->get(route('surat.registrasi.berkas', $registrasi->id))
            ->assertOk()
            ->assertDownload('draft-surat.pdf');
    });

    test('setujui menerbitkan nomor urut per tahun tidak dobel', function () {
        $pertama = buatRegistrasiSurat();
        $kedua   = buatRegistrasiSurat(['id_surat_desa' => 2, 'judul' => 'Surat Pengantar']);
        $tahun   = now()->format('Y');
        $user    = userRegistrasiSurat(['access.surat.registrasi.view', 'access.surat.registrasi.edit']);

        $this->actingAs($user)
            ->put(route('surat.registrasi.setujui', $pertama->id))
            ->assertRedirect(route('surat.registrasi.show', $pertama->id))
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->put(route('surat.registrasi.setujui', $kedua->id))
            ->assertRedirect(route('surat.registrasi.show', $kedua->id))
            ->assertSessionHas('success');

        expect($pertama->refresh()->nomor_registrasi)->toBe("REG/001/{$tahun}")
            ->and($pertama->status)->toBe(RegistrasiSurat::STATUS_DISETUJUI)
            ->and($pertama->diproses_oleh)->toBe($user->id)
            ->and($kedua->refresh()->nomor_registrasi)->toBe("REG/002/{$tahun}");
    });

    test('setujui butuh permission edit', function () {
        $registrasi = buatRegistrasiSurat();
        $user       = userRegistrasiSurat(['access.surat.registrasi.view']);

        $this->actingAs($user)
            ->put(route('surat.registrasi.setujui', $registrasi->id))
            ->assertStatus(403);

        expect($registrasi->refresh()->status)->toBe(RegistrasiSurat::STATUS_MENUNGGU)
            ->and($registrasi->nomor_registrasi)->toBeNull();
    });

    test('setujui dua kali tidak menerbitkan nomor baru', function () {
        $registrasi = buatRegistrasiSurat();
        $user       = userRegistrasiSurat(['access.surat.registrasi.view', 'access.surat.registrasi.edit']);

        $this->actingAs($user)->put(route('surat.registrasi.setujui', $registrasi->id));
        $nomor = $registrasi->refresh()->nomor_registrasi;

        $this->actingAs($user)
            ->put(route('surat.registrasi.setujui', $registrasi->id))
            ->assertRedirect(route('surat.registrasi.show', $registrasi->id))
            ->assertSessionHas('error');

        expect($registrasi->refresh()->nomor_registrasi)->toBe($nomor)
            ->and($registrasi->urutan)->toBe(1);
    });

    test('tolak tanpa alasan gagal, dengan alasan tersimpan', function () {
        $registrasi = buatRegistrasiSurat();
        $user       = userRegistrasiSurat(['access.surat.registrasi.view', 'access.surat.registrasi.edit']);

        $this->actingAs($user)
            ->from(route('surat.registrasi.show', $registrasi->id))
            ->put(route('surat.registrasi.tolak', $registrasi->id), ['alasan_tolak' => ''])
            ->assertSessionHasErrors('alasan_tolak');
        expect($registrasi->refresh()->status)->toBe(RegistrasiSurat::STATUS_MENUNGGU);

        $this->actingAs($user)
            ->put(route('surat.registrasi.tolak', $registrasi->id), ['alasan_tolak' => 'Draft belum lengkap'])
            ->assertRedirect(route('surat.registrasi.show', $registrasi->id))
            ->assertSessionHas('success');

        expect($registrasi->refresh()->status)->toBe(RegistrasiSurat::STATUS_DITOLAK)
            ->and($registrasi->alasan_tolak)->toBe('Draft belum lengkap')
            ->and($registrasi->nomor_registrasi)->toBeNull();
    });
});
