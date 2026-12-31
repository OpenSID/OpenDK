@extends('layouts.dashboard_template')

@section('content')
    <section class="content-header block-breadcrumb">
        <h1>
            {{ $page_title ?? 'Page Title' }}
            <small>{{ $page_description ?? '' }}</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li class="active">{{ $page_title }}</li>
        </ol>
    </section>
    <section class="content container-fluid">

        @include('partials.flash_message')

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Diagnosis Cache</h3>
            </div>
            <div class="box-body">
                <table class="table table-bordered">
                    <tbody>
                        <tr>
                            <th class="col-sm-3">Versi aplikasi</th>
                            <td>
                                {{ $build['version'] }}
                                @if ($build['commit'])
                                    <code title="{{ $build['commit'] }}">{{ $build['commit_pendek'] }}</code>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Store / driver cache</th>
                            <td>{{ $diagnosa['driver']['store'] }} / {{ $diagnosa['driver']['driver'] ?? '-' }}</td>
                        </tr>
                        @foreach (['config' => 'Config cache', 'route' => 'Route cache', 'event' => 'Event cache'] as $kunci => $label)
                            <tr>
                                <th>{{ $label }}</th>
                                <td>
                                    @if ($diagnosa['framework'][$kunci])
                                        <span class="label label-success">aktif</span>
                                    @else
                                        <span class="label label-default">tidak aktif</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr>
                            <th>OPcache</th>
                            <td>
                                @if (!$diagnosa['opcache']['tersedia'])
                                    <span class="label label-default">tidak tersedia</span>
                                @elseif (!$diagnosa['opcache']['aktif'])
                                    <span class="label label-default">tidak aktif</span>
                                @else
                                    <span class="label label-success">aktif</span>
                                    {{ number_format($diagnosa['opcache']['skrip']) }} skrip,
                                    {{ number_format($diagnosa['opcache']['hits']) }} hit,
                                    {{ number_format($diagnosa['opcache']['misses']) }} miss,
                                    memori terpakai {{ number_format($diagnosa['opcache']['memori_terpakai'] / 1048576, 1) }} MB
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Baris cache_keys</th>
                            <td>
                                {{ number_format($diagnosa['cache_keys']['total']) }}
                                @if ($diagnosa['cache_keys']['tertua'])
                                    <span class="text-muted">
                                        (tertua {{ $diagnosa['cache_keys']['tertua']->format('d-m-Y H:i:s') }},
                                        terbaru {{ $diagnosa['cache_keys']['terbaru']->format('d-m-Y H:i:s') }})
                                    </span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>

                @foreach (['per_prefix' => 'Sebaran cache_keys per prefix', 'per_group' => 'Sebaran cache_keys per grup'] as $kunci => $judul)
                    @if ($diagnosa['cache_keys'][$kunci] !== [])
                        <h4>{{ $judul }}</h4>
                        <table class="table table-bordered table-condensed table-striped">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Jumlah</th>
                                    <th>Tertua</th>
                                    <th>Terbaru</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($diagnosa['cache_keys'][$kunci] as $item)
                                    <tr>
                                        <td>{{ $item['nama'] ?? '(kosong)' }}</td>
                                        <td>{{ number_format($item['jumlah']) }}</td>
                                        <td>{{ $item['tertua']?->format('d-m-Y H:i:s') ?? '-' }}</td>
                                        <td>{{ $item['terbaru']?->format('d-m-Y H:i:s') ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                @endforeach

                <p class="text-muted">
                    Data ini hanya ringkasan; nilai konfigurasi dan nama kunci cache tidak ditampilkan.
                    Versi lengkap (commit dan waktu build) ada di Info Sistem &gt; Versi Aplikasi.
                </p>
            </div>
        </div>

        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Hapus Cache Kedaluwarsa</h3>
            </div>
            <div class="box-body">
                <p>
                    Menghapus berkas cache API yang sudah kedaluwarsa dan baris pencatatan cache yang entrinya sudah tidak ada.
                    Pembersihan ini juga berjalan otomatis setiap hari jika scheduler Laravel aktif di server.
                </p>
                <p class="text-muted">Entri cache yang masih berlaku tidak ikut dihapus.</p>
            </div>
            <div class="box-footer">
                <form action="{{ route('setting.cache.prune') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-eraser"></i> Bersihkan Cache Kedaluwarsa
                    </button>
                </form>
            </div>
        </div>

    </section>
@endsection
