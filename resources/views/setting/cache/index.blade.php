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
