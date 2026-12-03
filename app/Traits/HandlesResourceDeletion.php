<?php

namespace App\Traits;

use Illuminate\Support\Facades\File;

trait HandlesResourceDeletion
{
    public static function bootHandlesResourceDeletion()
    {
        static::updating(function ($model) {
            $model->deleteResource();
        });

        static::deleting(function ($model) {
            $model->deleteResource(true);
        });
    }

    protected function deleteResource($deleting = false)
    {
        $resourceFields = $this->resources ?? [];

        foreach ($resourceFields as $field) {
            if ($this->isDirty($field) || $deleting) {
                $original = $this->getOriginal($field);
                if (blank($original)) {
                    continue;
                }

                $resourcePath = public_path($original);
                if (File::isFile($resourcePath) && ! File::delete($resourcePath) && $deleting) {
                    // Hentikan penghapusan data agar baris tidak terhapus tanpa berkasnya ikut terhapus.
                    throw new \RuntimeException('Gagal menghapus berkas: ' . $resourcePath);
                }
            }
        }
    }
}
