<?php

use App\Models\SubCoa;
use App\Models\SubSubCoa;

/**
 * Membuat sub COA. Atribut id tidak mass-assignable, jadi diisi satu per satu.
 */
function buatSubCoa(array $atribut): void
{
    $model = new SubCoa();
    foreach ($atribut as $kunci => $nilai) {
        $model->{$kunci} = $nilai;
    }
    $model->save();
}

/**
 * Membuat sub-sub COA. Atribut id tidak mass-assignable, jadi diisi satu per satu.
 */
function buatSubSubCoa(array $atribut): void
{
    $model = new SubSubCoa();
    foreach ($atribut as $kunci => $nilai) {
        $model->{$kunci} = $nilai;
    }
    $model->save();
}

beforeEach(function () {
    SubSubCoa::where('sub_sub_name', 'LIKE', 'Test%')->delete();
    SubCoa::where('sub_name', 'LIKE', 'Test%')->delete();

    // Sub akun pendapatan (type 4) dan belanja (type 5)
    buatSubCoa(['id' => '9401', 'type_id' => 4, 'sub_name' => 'Test Sub Pendapatan']);
    buatSubCoa(['id' => '9501', 'type_id' => 5, 'sub_name' => 'Test Sub Belanja']);

    // Sub-sub pendapatan milik sub pendapatan
    buatSubSubCoa(['id' => '940101', 'type_id' => 4, 'sub_id' => '9401', 'sub_sub_name' => 'Test Sub Sub Pendapatan']);

    // Sub-sub belanja yang sub_id-nya menunjuk ke sub pendapatan (data tercampur)
    buatSubSubCoa(['id' => '940102', 'type_id' => 5, 'sub_id' => '9401', 'sub_sub_name' => 'Test Sub Sub Belanja Tercampur']);

    // Sub-sub pembiayaan yang sub_id-nya menunjuk ke sub pendapatan (data tercampur)
    buatSubSubCoa(['id' => '940103', 'type_id' => 6, 'sub_id' => '9401', 'sub_sub_name' => 'Test Sub Sub Pembiayaan Tercampur']);
});

afterEach(function () {
    SubSubCoa::where('sub_sub_name', 'LIKE', 'Test%')->delete();
    SubCoa::where('sub_name', 'LIKE', 'Test%')->delete();
});

test('setiap grup COA hanya menampilkan sub-sub akun dengan type_id yang sama', function () {
    $content = $this->get(route('setting.coa.index'))->assertOk()->getContent();

    // Akun pendapatan tampil tepat satu kali
    expect(substr_count($content, 'Test Sub Sub Pendapatan'))->toBe(1);

    // Akun belanja dan pembiayaan yang tercampur di bawah sub pendapatan tidak boleh tampil
    expect(substr_count($content, 'Test Sub Sub Belanja Tercampur'))->toBe(0);
    expect(substr_count($content, 'Test Sub Sub Pembiayaan Tercampur'))->toBe(0);
});
