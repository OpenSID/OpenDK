@extends('layouts.app')
@section('title', 'Beranda')
@push('css')
    @vite(['themes/opendk/default/resources/css/desa.css'], 'themes/opendk/default/build-web')
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@700&display=swap" rel="stylesheet">
@endpush
@section('content')
    <div class="col-md-8">

        <!-- Berita Kecamatan -->
        <div class="fat-arrow">
            <div class="flo-arrow"><i class="fa fa-globe fa-lg fa-spin"></i></div>
        </div>
        <div class="page-header" style="margin:0px 0px;">
            <span style="display: inline-flex; vertical-align: middle;"><strong class="">Berita Kecamatan</strong></span>
        </div>
        @include('pages.berita.index')

    </div>
@endsection
