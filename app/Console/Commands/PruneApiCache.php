<?php

namespace App\Console\Commands;

use App\Services\ApiCachePruner;
use Illuminate\Console\Command;

class PruneApiCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:prune-api';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hapus berkas cache kedaluwarsa dan baris cache_keys yang entri cache-nya sudah tidak ada';

    /**
     * Execute the console command.
     */
    public function handle(ApiCachePruner $pruner): int
    {
        $result = $pruner->prune();

        $this->info("Berkas kedaluwarsa dihapus: {$result['files']}");
        $this->info("Baris cache_keys dihapus: {$result['rows']}");

        return Command::SUCCESS;
    }
}
