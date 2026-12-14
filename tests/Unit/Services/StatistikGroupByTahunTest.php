<?php

use App\Services\BaseApiService;
use App\Services\StatistikChartPendudukService;
use App\Services\StatistikChartTingkatPendidikanService;

function barisPendudukTahun(int $tahun, int $lk, int $pr): array
{
    return [
        ['type' => 'statistik-penduduk', 'id' => '1', 'attributes' => ['nama' => 'LAKI-LAKI', 'jumlah' => $lk, 'tahun' => $tahun]],
        ['type' => 'statistik-penduduk', 'id' => '2', 'attributes' => ['nama' => 'PEREMPUAN', 'jumlah' => $pr, 'tahun' => $tahun]],
        ['type' => 'statistik-penduduk', 'id' => '66666', 'attributes' => ['nama' => 'JUMLAH', 'jumlah' => $lk + $pr, 'tahun' => $tahun]],
    ];
}

function barisPendidikanTahun(int $tahun, string $nama, int $jumlah): array
{
    return ['type' => 'statistik-penduduk', 'id' => '1', 'attributes' => ['nama' => $nama, 'jumlah' => $jumlah, 'tahun' => $tahun]];
}

it('StatistikChartPenduduk: ringkasPerTahun menghasilkan satu baris per tahun dalam urutan daftar', function () {
    $items = array_merge(
        barisPendudukTahun(2025, 5, 6),
        barisPendudukTahun(2024, 10, 12),
    );

    $hasil = (new StatistikChartPendudukService)->ringkasPerTahun($items, [2024, 2025]);

    expect($hasil)->toBe([
        ['year' => 2024, 'value_lk' => 10, 'value_pr' => 12],
        ['year' => 2025, 'value_lk' => 5, 'value_pr' => 6],
    ]);
});

it('StatistikChartPenduduk: ringkasPerTahun mengisi nol untuk tahun yang tidak ada di respons', function () {
    $hasil = (new StatistikChartPendudukService)->ringkasPerTahun(barisPendudukTahun(2024, 3, 4), [2024, 2025]);

    expect($hasil[1])->toBe(['year' => 2025, 'value_lk' => 0, 'value_pr' => 0]);
});

it('StatistikChartPenduduk: ringkasPerTahun mengembalikan kosong bila respons kosong (gagal diambil)', function () {
    expect((new StatistikChartPendudukService)->ringkasPerTahun([], [2024, 2025]))->toBe([]);
});

it('StatistikChartPenduduk: daftar tahun dipecah per 30 tahun agar sesuai batas API', function () {
    $tahun = range(1990, 2026); // 37 tahun

    $potongan = (new StatistikChartPendudukService)->daftarTahunPerPermintaan($tahun);

    expect($potongan)->toHaveCount(2)
        ->and(count($potongan[0]))->toBe(30)
        ->and(count($potongan[1]))->toBe(7);
});

it('StatistikChartTingkatPendidikan: kelompokPerTahun mengikuti urutan daftar tahun', function () {
    $items = [
        barisPendidikanTahun(2024, 'TAMAT SD / SEDERAJAT', 4),
        barisPendidikanTahun(2026, 'TAMAT SD / SEDERAJAT', 9),
        barisPendidikanTahun(2026, 'SLTA / SEDERAJAT', 2),
    ];

    $hasil = (new StatistikChartTingkatPendidikanService)->kelompokPerTahun($items, [2026, 2025, 2024]);

    expect($hasil)->toHaveCount(3)
        ->and($hasil[0]['year'])->toBe(2026)
        ->and($hasil[0]['tamat_sd'])->toBe(9)
        ->and($hasil[0]['tamat_sma'])->toBe(2)
        ->and($hasil[1]['year'])->toBe(2025)
        ->and($hasil[1]['tamat_sd'])->toBe(0)
        ->and($hasil[2]['year'])->toBe(2024)
        ->and($hasil[2]['tamat_sd'])->toBe(4);
});

it('StatistikChartTingkatPendidikan: kelompokPerTahun mengembalikan kosong bila respons kosong', function () {
    expect((new StatistikChartTingkatPendidikanService)->kelompokPerTahun([], [2026]))->toBe([]);
});

it('BaseApiService: TTL memakai tahun lampau hanya bila semua tahun dalam daftar sudah lampau', function () {
    $service = new class extends BaseApiService {
        public function ttlUntuk(array $query): int
        {
            $metode = new ReflectionMethod(BaseApiService::class, 'statistikCacheTtl');
            $metode->setAccessible(true);

            return $metode->invoke($this, $query);
        }
    };
    config([
        'http.api_gabungan_cache_ttl' => 3600,
        'http.api_gabungan_cache_ttl_historis' => 86400,
    ]);

    $tahunBerjalan = (int) date('Y');
    $lampau = $tahunBerjalan - 1;

    expect($service->ttlUntuk(['filter[tahun]' => (string) $lampau]))->toBe(86400)
        ->and($service->ttlUntuk(['filter[tahun]' => "{$lampau},{$tahunBerjalan}"]))->toBe(3600)
        ->and($service->ttlUntuk(['filter[tahun]' => (string) $tahunBerjalan]))->toBe(3600);
});
