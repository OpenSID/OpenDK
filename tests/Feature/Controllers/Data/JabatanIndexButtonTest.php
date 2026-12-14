<?php

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CheckActionPermission;
use App\Http\Middleware\CompleteProfile;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

beforeEach(function () {
    $this->withoutMiddleware([
        Authenticate::class,
        RoleMiddleware::class,
        PermissionMiddleware::class,
        CheckActionPermission::class,
        CompleteProfile::class,
    ]);
});

test('tombol_tambah_jabatan_mengarah_ke_form_create_dan_bukan_impor', function () {
    $response = $this->get(route('data.jabatan.index'));

    $response->assertOk();
    $response->assertSee('href="'.route('data.jabatan.create').'"', false);
    $response->assertSee('title="Tambah"', false);
    $response->assertDontSee('title="Impor"', false);
});
