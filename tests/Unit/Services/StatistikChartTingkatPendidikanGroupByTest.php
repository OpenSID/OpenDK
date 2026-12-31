<?php

use App\Services\StatistikChartTingkatPendidikanService;

function desaUjiPendidikan(): \Illuminate\Support\Collection
{
    return collect([
        (object) ['kode_desa' => '3301', 'nama' => 'DESA A'],
        (object) ['kode_desa' => '3302', 'nama' => 'DESA B'],
        (object) ['kode_desa' => '3303', 'nama' => 'DESA C'],
    ]);
}

function barisPendidikanUji(string $kodeDesa, string $nama, int $jumlah): array
{
    return [
        'type' => 'statistik-penduduk',
        'id' => '1',
        'attributes' => [
            'nama' => $nama,
            'jumlah' => $jumlah,
            'kode_desa' => $kodeDesa,
        ],
    ];
}

it('kelompokPerDesa: membagi baris per desa dan melewati desa tanpa data', function () {
    $items = [
        barisPendidikanUji('3301', 'TAMAT SD / SEDERAJAT', 5),
        barisPendidikanUji('3301', 'SLTA / SEDERAJAT', 3),
        barisPendidikanUji('3302', 'TAMAT SD / SEDERAJAT', 7),
    ];

    $hasil = (new StatistikChartTingkatPendidikanService)->kelompokPerDesa($items, desaUjiPendidikan());

    expect($hasil)->toHaveCount(2)
        ->and($hasil[0]['year'])->toBe('DESA A')
        ->and($hasil[0]['tamat_sd'])->toBe(5)
        ->and($hasil[0]['tamat_sma'])->toBe(3)
        ->and($hasil[1]['year'])->toBe('DESA B')
        ->and($hasil[1]['tamat_sd'])->toBe(7)
        ->and($hasil[1]['tamat_sma'])->toBe(0);
});

it('kelompokPerDesa: respons kosong (gagal diambil) tidak menghasilkan nol', function () {
    $hasil = (new StatistikChartTingkatPendidikanService)->kelompokPerDesa([], desaUjiPendidikan());

    expect($hasil)->toBe([]);
});

it('kelompokPerDesa: desa yang tidak ada di respons dilewati', function () {
    $items = [barisPendidikanUji('3303', 'TAMAT SD / SEDERAJAT', 4)];

    $hasil = (new StatistikChartTingkatPendidikanService)->kelompokPerDesa($items, desaUjiPendidikan());

    expect($hasil)->toHaveCount(1)
        ->and($hasil[0]['year'])->toBe('DESA C');
});
