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
        <div class="row">
            <div class="col-sm-12">
                <div class="box box-primary">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-sm-3">
                                <div class="form-group">
                                    <label>{{ config('setting.sebutan_desa') }}</label>
                                    @include('layouts.fragments.select-desa')
                                </div>
                            </div>
                            <div class="col-sm-3">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select id="filter_status" class="form-control select2">
                                        <option value="">Semua Status</option>
                                        @foreach ($status as $nilai => $label)
                                            <option value="{{ $nilai }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-3">
                                <div class="form-group">
                                    <label>Tahun</label>
                                    <select id="filter_tahun" class="form-control select2">
                                        <option value="">Semua Tahun</option>
                                        @foreach ($tahun as $t)
                                            <option value="{{ $t }}">{{ $t }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered" id="table-data">
                                        <thead>
                                            <tr>
                                                <th style="max-width: 100px;">Aksi</th>
                                                <th>{{ config('setting.sebutan_desa') }}</th>
                                                <th>Judul Surat</th>
                                                <th>Jenis Surat</th>
                                                <th>Tanggal Surat</th>
                                                <th>Status</th>
                                                <th>Nomor Registrasi</th>
                                                <th>Tgl. Masuk</th>
                                            </tr>
                                        </thead>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
@include('partials.asset_select2')
@include('partials.asset_datatables')

@push('scripts')
    <script type="text/javascript">
        $(document).ready(function() {
            $('#list_desa, #filter_status, #filter_tahun').select2();
            var data = $('#table-data').DataTable({
                autoWidth: true,
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{!! route('surat.registrasi.getdata') !!}",
                    type: "GET",
                    data: function(d) {
                        var desaId = $('#list_desa').val();
                        if (desaId && desaId != 'Semua') {
                            d.desa = desaId;
                        }
                        d.status = $('#filter_status').val();
                        d.tahun = $('#filter_tahun').val();
                    }
                },
                columns: [{
                        data: 'aksi',
                        name: 'aksi',
                        class: 'text-center',
                        "searchable": false,
                        "orderable": false
                    },
                    {
                        data: 'nama_desa',
                        name: 'nama_desa'
                    },
                    {
                        data: 'judul',
                        name: 'judul'
                    },
                    {
                        data: 'jenis_surat',
                        name: 'jenis_surat'
                    },
                    {
                        data: 'tanggal_surat',
                        name: 'tanggal_surat'
                    },
                    {
                        data: 'status',
                        name: 'status'
                    },
                    {
                        data: 'nomor_registrasi',
                        name: 'nomor_registrasi'
                    },
                    {
                        data: 'created_at',
                        name: 'created_at'
                    },
                ],
                order: [
                    [7, 'desc']
                ]
            });
            $('#list_desa, #filter_status, #filter_tahun').on('select2:select', function(e) {
                data.ajax.reload();
            });
        });
    </script>
    @include('forms.datatable-vertical')
@endpush
