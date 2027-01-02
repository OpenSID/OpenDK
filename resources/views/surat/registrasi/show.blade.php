@extends('layouts.dashboard_template')

@section('content')
    <section class="content-header block-breadcrumb">
        <h1>
            {{ $page_title ?? 'Page Title' }}
            <small>{{ $page_description ?? '' }}</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li><a href="{{ route('surat.registrasi.index') }}">Registrasi Surat</a></li>
            <li class="active">Detail</li>
        </ol>
    </section>
    <section class="content container-fluid">
        @include('partials.flash_message')
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="row">
            <div class="col-sm-12">
                <div class="box box-primary">
                    <div class="box-body">
                        <table class="table table-bordered">
                            <tr>
                                <th style="width: 220px;">{{ config('setting.sebutan_desa') }}</th>
                                <td>{{ $registrasi->desa->nama ?? $registrasi->desa_id }}</td>
                            </tr>
                            <tr>
                                <th>Judul Surat</th>
                                <td>{{ $registrasi->judul }}</td>
                            </tr>
                            <tr>
                                <th>Jenis Surat</th>
                                <td>{{ $registrasi->jenis_surat }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Surat</th>
                                <td>{{ format_date($registrasi->tanggal_surat) }}</td>
                            </tr>
                            <tr>
                                <th>Keterangan</th>
                                <td>{{ $registrasi->keterangan ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Draft Surat</th>
                                <td>
                                    @if ($registrasi->nama_file)
                                        <a href="{{ route('surat.registrasi.berkas', $registrasi->id) }}" class="btn btn-info btn-sm">
                                            <i class="fa fa-download"></i> {{ $registrasi->nama_file_asli }}
                                        </a>
                                    @else
                                        <span class="text-muted">Tidak dilampirkan</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>{{ $registrasi->status_label }}</td>
                            </tr>
                            <tr>
                                <th>Nomor Registrasi</th>
                                <td>{{ $registrasi->nomor_registrasi ?? '-' }}</td>
                            </tr>
                            @if ($registrasi->alasan_tolak)
                                <tr>
                                    <th>{{ $registrasi->status === 'ditolak' ? 'Alasan Penolakan' : 'Alasan Penolakan Sebelumnya' }}</th>
                                    <td>{{ $registrasi->alasan_tolak }}</td>
                                </tr>
                            @endif
                            <tr>
                                <th>Tgl. Masuk</th>
                                <td>{{ format_date($registrasi->created_at) }}</td>
                            </tr>
                            @if ($registrasi->diproses_pada)
                                <tr>
                                    <th>Diproses Pada</th>
                                    <td>{{ format_date($registrasi->diproses_pada) }}</td>
                                </tr>
                            @endif
                        </table>

                        @can('access.surat.registrasi.edit')
                            @if ($registrasi->status === 'menunggu')
                                <div class="row">
                                    <div class="col-sm-6">
                                        <form method="POST" action="{{ route('surat.registrasi.setujui', $registrasi->id) }}"
                                            onsubmit="return confirm('Setujui permintaan ini dan terbitkan nomor registrasi?')">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="btn btn-success">
                                                <i class="fa fa-check"></i> Setujui &amp; Terbitkan Nomor
                                            </button>
                                        </form>
                                    </div>
                                    <div class="col-sm-6">
                                        <form method="POST" action="{{ route('surat.registrasi.tolak', $registrasi->id) }}">
                                            @csrf
                                            @method('PUT')
                                            <div class="form-group">
                                                <label for="alasan_tolak">Alasan Penolakan</label>
                                                <textarea name="alasan_tolak" id="alasan_tolak" class="form-control" rows="3" required>{{ old('alasan_tolak') }}</textarea>
                                            </div>
                                            <button type="submit" class="btn btn-danger">
                                                <i class="fa fa-times"></i> Tolak
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        @endcan

                        <hr>
                        <a href="{{ route('surat.registrasi.index') }}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
