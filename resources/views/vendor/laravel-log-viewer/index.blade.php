@extends('layouts.dashboard_template')

@section('content')
    <section class="content-header block-breadcrumb">
        <h1>
            Info Sistem
            <small>Informasi dan Kebutuhan Sistem</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li class="active">Info Sistem</li>
        </ol>
    </section>
    <section class="content container-fluid">

        @include('partials.flash_message')

        <div class="nav-tabs-custom">
            <ul class="nav nav-tabs">
                <li class="logs {{ $tab == 'log_viewer' ? 'active' : '' }}"><a data-toggle="tab" href="#log_viewer">Logs</a>
                </li>
                <li class="log_aktivitas {{ $tab == 'log_aktivitas' ? 'active' : '' }}"><a data-toggle="tab" href="#log_aktivitas">Log Aktivitas</a></li>
                <li class="log_ekstensi {{ $tab == 'ekstensi' ? 'active' : '' }}"><a data-toggle="tab" href="#ekstensi">Kebutuhan Sistem</a></li>
                @can('access.setting.info_sistem')
                    <li class=" {{ $tab == 'info_sistem' ? 'active' : '' }}"><a data-toggle="tab" href="#info_sistem">Info
                            Sistem</a></li>
                    <li class=" {{ $tab == 'email_smtp' ? 'active' : '' }}"><a data-toggle="tab" href="#email_smtp">Email
                            SMTP</a></li>
                    <li class=" {{ $tab == 'versi_aplikasi' ? 'active' : '' }}"><a data-toggle="tab" href="#versi_aplikasi">Versi Aplikasi</a></li>
                @endcan
            </ul>
            <div class="tab-content">
                <div id="log_viewer" class="logs tab-pane fade in  {{ $tab == 'log_viewer' ? 'active' : '' }}">
                    @include('vendor.laravel-log-viewer.log')
                </div>
                <div id="log_aktivitas" class="log_aktivitas tab-pane fade in {{ $tab == 'log_aktivitas' ? 'active' : '' }}">
                    @livewire('pengaturan.log-aktivitas-table')
                </div>
                <div id="ekstensi" class="log_ekstensi tab-pane fade in {{ $tab == 'ekstensi' ? 'active' : '' }}">
                    @include('vendor.laravel-log-viewer.kebutuhan-sistem')
                </div>
                @can('access.setting.info_sistem')
                    <div id="info_sistem" class="tab-pane fade in {{ $tab == 'info_sistem' ? 'active' : '' }}">
                        @include('vendor.laravel-log-viewer.info-sistem')
                    </div>
                    <div id="email_smtp" class="tab-pane fade in {{ $tab == 'email_smtp' ? 'active' : '' }}">
                        @include('vendor.laravel-log-viewer.smtp.index')
                    </div>
                    <div id="versi_aplikasi" class="tab-pane fade in {{ $tab == 'versi_aplikasi' ? 'active' : '' }}">
                        @include('vendor.laravel-log-viewer.versi-aplikasi')
                    </div>
                @endcan
            </div>
        </div>
    </section>
@endsection
