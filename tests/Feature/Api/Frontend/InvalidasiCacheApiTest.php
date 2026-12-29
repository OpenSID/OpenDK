<?php

use App\Enums\Status;
use App\Imports\SinkronPenduduk;
use App\Jobs\PendudukQueueJob;
use App\Models\Artikel;
use App\Models\ArtikelKategori;
use App\Models\CacheKey;
use App\Models\DataDesa;
use App\Models\Faq;
use App\Models\Penduduk;
use App\Models\SettingAplikasi;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Tests\Traits\DisableDatabaseGabungan;

/*
|--------------------------------------------------------------------------
| Invalidasi cache API frontend (#1882)
|--------------------------------------------------------------------------
|
| Perubahan FAQ, kategori, desa, dan data penduduk di OpenDK harus langsung
| tampil di API frontend tanpa menunggu TTL cache habis, baik lewat model
| maupun lewat jalur tulis massal (sinkronisasi, impor, hapus).
|
*/

uses(DisableDatabaseGabungan::class);

beforeEach(function () {
    $this->disableDatabaseGabungan();
    Cache::flush();
    CacheKey::query()->delete();
});

function barisSinkronPendudukCache(string $desaId, int $idPendDesa, string $nama, int $statusDasar = 1): array
{
    $kolom = [
        'desa_id', 'id', 'nomor_nik', 'nama', 'nomor_kk', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
        'agama', 'pendidikan_dlm_kk', 'pendidikan_sdg_ditempuh', 'pekerjaan', 'kawin', 'hubungan_keluarga',
        'kewarganegaraan', 'nama_ibu', 'nama_ayah', 'gol_darah', 'akta_lahir', 'nomor_dokumen_pasport',
        'tanggal_akhir_pasport', 'nomor_dokumen_kitas', 'nik_ayah', 'nik_ibu', 'nomor_akta_perkawinan',
        'tanggal_perkawinan', 'nomor_akta_perceraian', 'tanggal_perceraian', 'cacat', 'cara_kb', 'hamil',
        'foto', 'alamat_sekarang', 'alamat', 'dusun', 'rw', 'rt', 'status_dasar', 'status_rekam',
        'created_at', 'updated_at',
    ];

    return array_merge(array_fill_keys($kolom, null), [
        'desa_id' => $desaId,
        'id' => $idPendDesa,
        'nomor_nik' => '33240301019' . str_pad((string) $idPendDesa, 5, '0', STR_PAD_LEFT),
        'nama' => $nama,
        'nomor_kk' => '3324030101900002',
        'jenis_kelamin' => 1,
        'tempat_lahir' => 'Kendal',
        'tanggal_lahir' => '1990-01-01',
        'agama' => 1,
        'pendidikan_dlm_kk' => 3,
        'pendidikan_sdg_ditempuh' => 1,
        'pekerjaan' => 1,
        'kawin' => 1,
        'hubungan_keluarga' => 1,
        'kewarganegaraan' => 1,
        'nama_ibu' => 'Ibu',
        'nama_ayah' => 'Ayah',
        'gol_darah' => 1,
        'hamil' => 0,
        'alamat' => 'Jl. Desa',
        'dusun' => 'Dusun 1',
        'rw' => '001',
        'rt' => '001',
        'status_dasar' => $statusDasar,
        'status_rekam' => 1,
        'created_at' => '2025-01-01 00:00:00',
        'updated_at' => '2025-01-01 00:00:00',
    ]);
}

function totalRingkasanDesa($test, string $desaId): int
{
    $data = $test->getJson('/api/frontend/v1/statistik-penduduk/ringkasan-desa?tahun=' . date('Y'))
        ->assertOk()
        ->json('data');

    return (int) (collect($data)->firstWhere('id', $desaId)['attributes']['total'] ?? -1);
}

describe('FAQ', function () {
    it('menampilkan perubahan, penambahan, dan penghapusan FAQ tanpa menunggu TTL', function () {
        $faq = Faq::create(['question' => 'Pertanyaan Lama Cache', 'answer' => 'Jawaban', 'status' => Status::Aktif]);

        $this->getJson('/api/frontend/v1/faq')->assertOk()->assertSee('Pertanyaan Lama Cache', false);

        $faq->update(['question' => 'Pertanyaan Baru Setelah Edit']);
        $this->getJson('/api/frontend/v1/faq')
            ->assertSee('Pertanyaan Baru Setelah Edit', false)
            ->assertDontSee('Pertanyaan Lama Cache', false);

        Faq::create(['question' => 'Pertanyaan Tambahan Cache', 'answer' => 'Jawaban', 'status' => Status::Aktif]);
        $this->getJson('/api/frontend/v1/faq')->assertSee('Pertanyaan Tambahan Cache', false);

        $faq->delete();
        $this->getJson('/api/frontend/v1/faq')->assertDontSee('Pertanyaan Baru Setelah Edit', false);
    });
});

describe('Kategori', function () {
    it('menampilkan perubahan nama kategori di endpoint kategori dan artikel', function () {
        $kategori = ArtikelKategori::factory()->create(['nama_kategori' => 'Kategori Lama Cache']);
        $artikel = Artikel::factory()->create(['id_kategori' => $kategori->id_kategori, 'status' => 1]);
        $urlKategori = '/api/frontend/v1/kategori?filter[id_kategori]=' . $kategori->id_kategori;
        $urlArtikel = '/api/frontend/v1/artikel?include=kategori&filter[id]=' . $artikel->id;

        $this->getJson($urlKategori)->assertOk()->assertSee('Kategori Lama Cache', false);
        $this->getJson($urlArtikel)->assertOk()->assertSee('Kategori Lama Cache', false);

        $kategori->update(['nama_kategori' => 'Kategori Baru Setelah Edit']);

        $this->getJson($urlKategori)
            ->assertSee('Kategori Baru Setelah Edit', false)
            ->assertDontSee('Kategori Lama Cache', false);
        $this->getJson($urlArtikel)
            ->assertSee('Kategori Baru Setelah Edit', false)
            ->assertDontSee('Kategori Lama Cache', false);
    });
});

describe('Desa', function () {
    it('menampilkan perubahan data desa dari admin', function () {
        $desa = DataDesa::factory()->create(['nama' => 'Desa Lama Cache']);

        $this->getJson('/api/frontend/v1/desa')->assertOk()->assertSee('Desa Lama Cache', false);

        $desa->update(['nama' => 'Desa Baru Setelah Edit']);

        $this->getJson('/api/frontend/v1/desa')
            ->assertSee('Desa Baru Setelah Edit', false)
            ->assertDontSee('Desa Lama Cache', false);
    });

    it('menampilkan desa hasil sinkron dari kecamatan (updateOrInsert tanpa event model)', function () {
        config(['app.host_pantau' => 'mock']);
        DataDesa::whereIn('desa_id', ['32.01.01.2005', '32.01.01.2006'])->delete();

        $this->getJson('/api/frontend/v1/desa')->assertDontSee('Desa Sync Test 1', false);

        $this->withoutMiddleware()
            ->post(route('data.data-desa.getdesa'))
            ->assertRedirect(route('data.data-desa.index'));

        $this->getJson('/api/frontend/v1/desa')->assertSee('Desa Sync Test 1', false);
    });

    it('menampilkan identitas desa yang dikirim OpenSID (update massal tanpa event model)', function () {
        $desa = DataDesa::factory()->create(['sebutan_desa' => 'Desa']);
        $token = auth('api')->login(User::factory()->create());
        SettingAplikasi::updateOrCreate(
            ['key' => 'api_key_opendk'],
            ['value' => $token, 'type' => 'input', 'description' => 'API Key OpenDK', 'kategori' => 'aplikasi', 'option' => '[]']
        );

        $this->getJson('/api/frontend/v1/desa')->assertDontSee('Kelurahan Sinkron Identitas', false);

        $this->withToken($token)->postJson('/api/v1/identitas-desa', [
            'kode_desa' => $desa->desa_id,
            'sebutan_desa' => 'Kelurahan Sinkron Identitas',
            'path' => '[]',
        ])->assertOk();

        $this->getJson('/api/frontend/v1/desa')->assertSee('Kelurahan Sinkron Identitas', false);
    });
});

describe('Statistik penduduk', function () {
    it('memperbarui ringkasan desa setelah sinkronisasi penduduk dari OpenSID', function () {
        $desa = DataDesa::factory()->create();

        expect(totalRingkasanDesa($this, $desa->desa_id))->toBe(0);

        (new SinkronPenduduk)->collection(collect([
            barisSinkronPendudukCache($desa->desa_id, 91001, 'Warga Satu'),
            barisSinkronPendudukCache($desa->desa_id, 91002, 'Warga Dua'),
        ]));

        expect(totalRingkasanDesa($this, $desa->desa_id))->toBe(2);
    });

    it('memperbarui ringkasan desa setelah penduduk dihapus lewat job sinkronisasi', function () {
        $desa = DataDesa::factory()->create();
        (new SinkronPenduduk)->collection(collect([
            barisSinkronPendudukCache($desa->desa_id, 92001, 'Warga Satu'),
            barisSinkronPendudukCache($desa->desa_id, 92002, 'Warga Dua'),
        ]));

        expect(totalRingkasanDesa($this, $desa->desa_id))->toBe(2);

        (new PendudukQueueJob(['hapus_penduduk' => [
            ['desa_id' => $desa->desa_id, 'id_pend_desa' => 92001, 'foto' => null],
        ]]))->handle();

        expect(totalRingkasanDesa($this, $desa->desa_id))->toBe(1);
    });

    it('memperbarui ringkasan desa setelah data penduduk diubah lewat model', function () {
        $desa = DataDesa::factory()->create();
        (new SinkronPenduduk)->collection(collect([
            barisSinkronPendudukCache($desa->desa_id, 93001, 'Warga Satu'),
        ]));

        expect(totalRingkasanDesa($this, $desa->desa_id))->toBe(1);

        // status_dasar termasuk $guarded, jadi diisi lewat forceFill; event model tetap terpicu.
        Penduduk::where('desa_id', $desa->desa_id)->firstOrFail()->forceFill(['status_dasar' => 2])->save();

        expect(totalRingkasanDesa($this, $desa->desa_id))->toBe(0);
    });
});
