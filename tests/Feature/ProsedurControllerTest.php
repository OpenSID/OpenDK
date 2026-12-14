<?php

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CompleteProfile;
use App\Models\Prosedur;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->withoutMiddleware([
        Authenticate::class,
        RoleMiddleware::class,
        PermissionMiddleware::class,
        CompleteProfile::class,
    ]);
});

test('menghapus prosedur menampilkan pesan berhasil dihapus', function () {
    $prosedur = Prosedur::create([
        'judul_prosedur' => 'Prosedur Uji Hapus',
        'file_prosedur' => 'storage/test_previews/sample.pdf',
        'mime_type' => 'application/pdf',
    ]);

    $response = $this->delete(route('informasi.prosedur.destroy', $prosedur->id));

    $response->assertRedirect(route('informasi.prosedur.index'));
    $response->assertSessionHas('success', 'Prosedur berhasil dihapus!');
    expect(Prosedur::find($prosedur->id))->toBeNull();
});
