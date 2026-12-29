<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Services\ApiCachePruner;
use App\Services\BuildInfoService;
use App\Services\CacheDiagnosisService;

class CacheController extends Controller
{
    public function index(CacheDiagnosisService $diagnosis, BuildInfoService $buildInfo)
    {
        $page_title = 'Pembersihan Cache';
        $page_description = 'Pengaturan';
        $diagnosa = $diagnosis->get();
        $build = $buildInfo->get();

        return view('setting.cache.index', compact('page_title', 'page_description', 'diagnosa', 'build'));
    }

    public function prune(ApiCachePruner $pruner)
    {
        $result = $pruner->prune();

        return back()->with('success', "Pembersihan selesai: {$result['files']} berkas kedaluwarsa dan {$result['rows']} baris cache_keys dihapus.");
    }
}
