<?php

namespace App\Console\Commands;

use App\Repositories\StatistikPendudukApiRepository;
use App\Support\StatistikFailureTracker;
use Illuminate\Console\Command;

/**
 * Mengisi cache statistik penduduk sebelum pengunjung datang (runbook 7.5).
 * Laju dibatasi agar tidak melebihi jatah kuota API yang dipakai bersama.
 */
class StatistikPemanasanCache extends Command
{
    protected $signature = 'statistik:pemanasan-cache
        {--tahun=* : Tahun yang dipanaskan (default: tahun berjalan dan tiga tahun sebelumnya)}
        {--desa=Semua : Kode desa, atau Semua}
        {--per-menit=25 : Batas request per menit (di bawah kuota API 30/menit)}';

    protected $description = 'Mengisi cache statistik penduduk per tahun dengan laju request terbatas';

    public function handle(StatistikPendudukApiRepository $repository): int
    {
        $tahunList = $this->option('tahun')
            ? array_map('intval', $this->option('tahun'))
            : array_values(array_unique([(int) date('Y'), ...years_list()]));

        $perMenit = max(1, (int) $this->option('per-menit'));
        $desa = (string) $this->option('desa');

        foreach ($tahunList as $tahun) {
            StatistikFailureTracker::reset();
            $mulai = microtime(true);

            $repository->data($desa, $tahun);

            $jumlah = StatistikFailureTracker::jumlahRequest();
            $ideal = $jumlah * 60 / $perMenit;
            $sudah = microtime(true) - $mulai;

            if ($ideal > $sudah) {
                usleep((int) (($ideal - $sudah) * 1000000));
            }

            $status = StatistikFailureTracker::adaGagal() ? 'sebagian gagal' : 'selesai';
            $this->line("Tahun {$tahun}: {$jumlah} request, {$status}");
        }

        return self::SUCCESS;
    }
}
