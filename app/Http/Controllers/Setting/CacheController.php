<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Services\ApiCachePruner;

class CacheController extends Controller
{
    public function index()
    {
        $page_title = 'Pembersihan Cache';
        $page_description = 'Pengaturan';

        return view('setting.cache.index', compact('page_title', 'page_description'));
    }

    public function prune(ApiCachePruner $pruner)
    {
        $result = $pruner->prune();

        return back()->with('success', "Pembersihan selesai: {$result['files']} berkas kedaluwarsa dan {$result['rows']} baris cache_keys dihapus.");
    }
}
