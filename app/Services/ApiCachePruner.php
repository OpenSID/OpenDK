<?php

namespace App\Services;

use App\Models\CacheKey;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * Membersihkan cache yang sudah kedaluwarsa, dipakai oleh command terjadwal
 * dan tombol di menu Pengaturan > Cache.
 */
class ApiCachePruner
{
    /**
     * @return array{files: int, rows: int}
     */
    public function prune(): array
    {
        return [
            'files' => $this->pruneExpiredFiles(),
            'rows' => $this->pruneOrphanKeys(),
        ];
    }

    /**
     * Hapus berkas di store file yang masa berlakunya (10 karakter pertama) sudah lewat.
     * Store lain tidak punya berkas di disk, jadi dilewati.
     */
    public function pruneExpiredFiles(): int
    {
        $store = config('cache.default');

        if (config("cache.stores.{$store}.driver") !== 'file') {
            return 0;
        }

        $path = config("cache.stores.{$store}.path");

        if (!is_dir($path)) {
            return 0;
        }

        $now = now()->getTimestamp();
        $deleted = 0;

        foreach (File::allFiles($path) as $file) {
            $handle = @fopen($file->getPathname(), 'rb');

            if ($handle === false) {
                continue;
            }

            $expire = fread($handle, 10);
            fclose($handle);

            if (ctype_digit((string) $expire) && (int) $expire <= $now) {
                File::delete($file->getPathname());
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Hapus baris cache_keys yang entri cache-nya sudah tidak ada (kedaluwarsa atau sudah dihapus).
     */
    public function pruneOrphanKeys(): int
    {
        $orphanIds = [];

        CacheKey::query()->select(['id', 'key'])->chunkById(500, function ($rows) use (&$orphanIds) {
            foreach ($rows as $row) {
                if (!Cache::has($row->key)) {
                    $orphanIds[] = $row->id;
                }
            }
        });

        foreach (array_chunk($orphanIds, 500) as $chunk) {
            CacheKey::whereIn('id', $chunk)->delete();
        }

        return count($orphanIds);
    }
}
