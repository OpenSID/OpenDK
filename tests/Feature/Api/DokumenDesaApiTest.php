<?php

use App\Models\DataDesa;
use App\Models\DokumenDesa;
use App\Models\SettingAplikasi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\withToken;

function pdfDokumenDesa(string $nama = 'informasi-publik.pdf', string $isi = 'isi dokumen'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $nama,
        "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n" . $isi
    );
}

function payloadDokumenDesa($desaId, array $extra = []): array
{
    return array_merge([
        'desa_id'         => $desaId,
        'id_dokumen_desa' => 7,
        'judul'           => 'Informasi Publik 2027',
        'jenis'           => 'informasi_publik',
        'tahun'           => 2027,
        'keterangan'      => 'Dokumen informasi publik tahun 2027',
        'file'            => pdfDokumenDesa(),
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

describe('POST /api/v1/dokumen-desa', function () {
    test('tanpa token ditolak 401', function () {
        $this->post('/api/v1/dokumen-desa', payloadDokumenDesa($this->desa->desa_id))
            ->assertStatus(401);

        expect(DokumenDesa::count())->toBe(0);
    });

    test('desa tidak dikenal ditolak 422', function () {
        withToken($this->token)
            ->post('/api/v1/dokumen-desa', payloadDokumenDesa('99.99.99.9999'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('desa_id');

        expect(DokumenDesa::count())->toBe(0);
    });

    test('jenis di luar daftar tetap ditolak 422', function () {
        withToken($this->token)
            ->post('/api/v1/dokumen-desa', payloadDokumenDesa($this->desa->desa_id, ['jenis' => 'rahasia']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('jenis');
    });

    test('kirim valid tersimpan dan file ada di disk private', function () {
        $response = withToken($this->token)
            ->post('/api/v1/dokumen-desa', payloadDokumenDesa($this->desa->desa_id));

        $response->assertCreated()
            ->assertJson([
                'status' => 'success',
                'data'   => [
                    'desa_id'         => $this->desa->desa_id,
                    'id_dokumen_desa' => 7,
                    'diperbarui'      => false,
                ],
            ]);

        $dokumen = DokumenDesa::firstOrFail();
        expect($dokumen->judul)->toBe('Informasi Publik 2027')
            ->and($dokumen->jenis)->toBe('informasi_publik')
            ->and($dokumen->tahun)->toBe(2027)
            ->and($dokumen->nama_file_asli)->toBe('informasi-publik.pdf')
            ->and($dokumen->mime_type)->toBe('application/pdf')
            ->and($dokumen->imported_at)->not->toBeNull();

        Storage::disk('local')->assertExists('dokumen_desa/' . $this->desa->desa_id . '/' . $dokumen->nama_file);
        // Tidak bocor ke disk publik
        expect(Storage::disk('public')->exists('dokumen_desa/' . $this->desa->desa_id . '/' . $dokumen->nama_file))->toBeFalse();
    });

    test('kirim ulang id yang sama menimpa, tidak dobel, file lama dihapus', function () {
        withToken($this->token)
            ->post('/api/v1/dokumen-desa', payloadDokumenDesa($this->desa->desa_id))
            ->assertCreated();
        $namaLama = DokumenDesa::firstOrFail()->nama_file;

        $response = withToken($this->token)->post('/api/v1/dokumen-desa', payloadDokumenDesa($this->desa->desa_id, [
            'judul' => 'Informasi Publik 2027 Revisi',
            'file'  => pdfDokumenDesa('revisi.pdf', 'isi revisi'),
        ]));

        $response->assertOk()->assertJson(['data' => ['diperbarui' => true]]);

        expect(DokumenDesa::count())->toBe(1);
        $dokumen = DokumenDesa::firstOrFail();
        expect($dokumen->judul)->toBe('Informasi Publik 2027 Revisi')
            ->and($dokumen->nama_file)->not->toBe($namaLama);
        Storage::disk('local')->assertMissing('dokumen_desa/' . $this->desa->desa_id . '/' . $namaLama);
        Storage::disk('local')->assertExists('dokumen_desa/' . $this->desa->desa_id . '/' . $dokumen->nama_file);
    });

    test('file dengan mime terlarang ditolak 422', function () {
        withToken($this->token)->post('/api/v1/dokumen-desa', payloadDokumenDesa($this->desa->desa_id, [
            'file' => UploadedFile::fake()->createWithContent('jahat.php', "<?php echo 'x';"),
        ]))->assertStatus(422)->assertJsonValidationErrors('file');

        expect(DokumenDesa::count())->toBe(0);
    });

    test('file pdf palsu berisi skrip ditolak 422', function () {
        withToken($this->token)->post('/api/v1/dokumen-desa', payloadDokumenDesa($this->desa->desa_id, [
            'file' => UploadedFile::fake()->createWithContent('palsu.pdf', "<?php echo 'x';"),
        ]))->assertStatus(422)->assertJsonValidationErrors('file');

        expect(DokumenDesa::count())->toBe(0);
    });

    test('file lebih dari 10 MB ditolak 422', function () {
        withToken($this->token)->post('/api/v1/dokumen-desa', payloadDokumenDesa($this->desa->desa_id, [
            'file' => UploadedFile::fake()->create('besar.pdf', 10241, 'application/pdf'),
        ]))->assertStatus(422)->assertJsonValidationErrors('file');

        expect(DokumenDesa::count())->toBe(0);
    });
});
