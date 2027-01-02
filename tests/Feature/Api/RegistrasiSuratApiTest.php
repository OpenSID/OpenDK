<?php

use App\Models\DataDesa;
use App\Models\RegistrasiSurat;
use App\Models\SettingAplikasi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\withToken;

function pdfRegistrasiSurat(string $nama = 'draft-surat.pdf', string $isi = 'isi draft'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $nama,
        "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n" . $isi
    );
}

function payloadRegistrasiSurat($desaId, array $extra = []): array
{
    return array_merge([
        'desa_id'       => $desaId,
        'id_surat_desa' => 7,
        'judul'         => 'Surat Keterangan Domisili',
        'jenis_surat'   => 'Surat Keterangan',
        'tanggal_surat' => '2027-01-02',
        'keterangan'    => 'Untuk keperluan administrasi',
    ], $extra);
}

beforeEach(function () {
    Storage::fake('local');
    $this->desa = DataDesa::factory()->create(['desa_id' => '33.24.03.2008']);

    $this->token = auth('api')->login(User::factory()->create());
    SettingAplikasi::updateOrCreate(
        ['key' => 'api_key_opendk'],
        ['value' => $this->token, 'type' => 'input', 'description' => 'API Key OpenDK', 'kategori' => 'aplikasi', 'option' => '[]']
    );
});

describe('POST /api/v1/registrasi-surat', function () {
    test('tanpa token ditolak 401', function () {
        $this->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id))
            ->assertStatus(401);

        expect(RegistrasiSurat::count())->toBe(0);
    });

    test('desa tidak dikenal ditolak 422', function () {
        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat('99.99.99.9999'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('desa_id');

        expect(RegistrasiSurat::count())->toBe(0);
    });

    test('kirim tanpa draft tersimpan dengan status menunggu', function () {
        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id))
            ->assertCreated()
            ->assertJson([
                'status' => 'success',
                'data'   => [
                    'desa_id'          => $this->desa->desa_id,
                    'id_surat_desa'    => 7,
                    'status'           => 'menunggu',
                    'nomor_registrasi' => null,
                    'diperbarui'       => false,
                ],
            ]);

        $registrasi = RegistrasiSurat::first();
        expect($registrasi->status)->toBe(RegistrasiSurat::STATUS_MENUNGGU)
            ->and($registrasi->nama_file)->toBeNull();
    });

    test('kirim dengan draft PDF tersimpan di disk private', function () {
        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id, [
                'file' => pdfRegistrasiSurat(),
            ]))
            ->assertCreated();

        $registrasi = RegistrasiSurat::first();
        expect($registrasi->nama_file)->not->toBeNull()
            ->and($registrasi->nama_file_asli)->toBe('draft-surat.pdf');
        Storage::disk('local')->assertExists('registrasi_surat/' . $this->desa->desa_id . '/' . $registrasi->nama_file);
    });

    test('draft bukan PDF ditolak 422', function () {
        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id, [
                'file' => UploadedFile::fake()->createWithContent('draft.php', '<?php echo 1;'),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        expect(RegistrasiSurat::count())->toBe(0);
    });

    test('kirim ulang saat menunggu memperbarui tanpa dobel', function () {
        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id, [
                'file' => pdfRegistrasiSurat('draft-awal.pdf', 'awal'),
            ]))
            ->assertCreated();
        $namaAwal = RegistrasiSurat::first()->nama_file;

        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id, [
                'judul' => 'Surat Keterangan Domisili Revisi',
                'file'  => pdfRegistrasiSurat('draft-revisi.pdf', 'revisi'),
            ]))
            ->assertOk()
            ->assertJson(['data' => ['status' => 'menunggu', 'diperbarui' => true]]);

        expect(RegistrasiSurat::count())->toBe(1);
        $registrasi = RegistrasiSurat::first();
        expect($registrasi->judul)->toBe('Surat Keterangan Domisili Revisi')
            ->and($registrasi->nama_file)->not->toBe($namaAwal);
        Storage::disk('local')->assertMissing('registrasi_surat/' . $this->desa->desa_id . '/' . $namaAwal);
        Storage::disk('local')->assertExists('registrasi_surat/' . $this->desa->desa_id . '/' . $registrasi->nama_file);
    });

    test('kirim ulang tanpa file mempertahankan draft lama', function () {
        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id, [
                'file' => pdfRegistrasiSurat(),
            ]))
            ->assertCreated();
        $namaAwal = RegistrasiSurat::first()->nama_file;

        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id, [
                'keterangan' => 'Keterangan diperbarui',
            ]))
            ->assertOk();

        expect(RegistrasiSurat::first()->nama_file)->toBe($namaAwal);
        Storage::disk('local')->assertExists('registrasi_surat/' . $this->desa->desa_id . '/' . $namaAwal);
    });

    test('kirim ulang sesudah disetujui ditolak 409 dan nomor tidak berubah', function () {
        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id))
            ->assertCreated();

        $registrasi = RegistrasiSurat::first();
        $nomor      = $registrasi->setujuiOleh(User::factory()->create()->id);

        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id, [
                'judul' => 'Judul diganti diam-diam',
            ]))
            ->assertStatus(409)
            ->assertJson(['data' => ['status' => 'disetujui', 'nomor_registrasi' => $nomor]]);

        $registrasi->refresh();
        expect($registrasi->judul)->toBe('Surat Keterangan Domisili')
            ->and($registrasi->nomor_registrasi)->toBe($nomor);
    });

    test('ajukan ulang sesudah ditolak kembali menunggu dan alasan lama tersimpan', function () {
        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id))
            ->assertCreated();

        RegistrasiSurat::first()->tolakOleh(User::factory()->create()->id, 'Draft belum ditandatangani kepala desa');

        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id, [
                'file' => pdfRegistrasiSurat('draft-baru.pdf', 'sudah ditandatangani'),
            ]))
            ->assertOk()
            ->assertJson(['data' => ['status' => 'menunggu', 'alasan_tolak' => null, 'diperbarui' => true]]);

        $registrasi = RegistrasiSurat::first();
        expect(RegistrasiSurat::count())->toBe(1)
            ->and($registrasi->status)->toBe(RegistrasiSurat::STATUS_MENUNGGU)
            ->and($registrasi->alasan_tolak)->toBe('Draft belum ditandatangani kepala desa')
            ->and($registrasi->diproses_oleh)->toBeNull()
            ->and($registrasi->diproses_pada)->toBeNull();
    });
});

describe('GET /api/v1/registrasi-surat', function () {
    test('desa mengambil status dan nomor sesudah disetujui', function () {
        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id))
            ->assertCreated();

        $nomor = RegistrasiSurat::first()->setujuiOleh(User::factory()->create()->id);

        withToken($this->token)
            ->get('/api/v1/registrasi-surat?desa_id=' . $this->desa->desa_id . '&id_surat_desa=7')
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'data'   => [
                    'desa_id'          => $this->desa->desa_id,
                    'id_surat_desa'    => 7,
                    'status'           => 'disetujui',
                    'nomor_registrasi' => $nomor,
                    'alasan_tolak'     => null,
                ],
            ]);
    });

    test('desa lain tidak dapat membaca permintaan desa ini', function () {
        $desaLain = DataDesa::factory()->create(['desa_id' => '33.24.03.2009']);

        withToken($this->token)
            ->post('/api/v1/registrasi-surat', payloadRegistrasiSurat($this->desa->desa_id))
            ->assertCreated();

        withToken($this->token)
            ->get('/api/v1/registrasi-surat?desa_id=' . $desaLain->desa_id . '&id_surat_desa=7')
            ->assertStatus(404);
    });

    test('desa tidak dikenal ditolak 422', function () {
        withToken($this->token)
            ->get('/api/v1/registrasi-surat?desa_id=99.99.99.9999&id_surat_desa=7')
            ->assertStatus(422)
            ->assertJsonValidationErrors('desa_id');
    });
});
