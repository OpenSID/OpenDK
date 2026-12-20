@extends('layouts.dashboard_template')

@section('content')
    <section class="content-header block-breadcrumb">
        <h1>
            {{ $page_title ?? 'Pengaturan Tema' }}
            <small>{{ $themes->name }}</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li><a href="{{ route('setting.themes.index') }}">Tema</a></li>
            <li class="active">{{ $page_title }}</li>
        </ol>
    </section>
    <section class="content container-fluid">

        @include('partials.flash_message')

        @if (!empty($galat))
            <div class="alert alert-danger">
                <strong>Pengaturan tidak dapat dibaca.</strong> {{ $galat }}
            </div>
        @elseif ($grup->isEmpty())
            <div class="box box-default">
                <div class="box-body">
                    <p class="text-muted">Tema ini tidak memiliki pengaturan.</p>
                </div>
            </div>
        @else
            <form action="{{ route('setting.themes.opt.update', $themes->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @foreach ($grup as $namaGrup => $daftar)
                    <div class="box box-info">
                        <div class="box-header with-border">
                            <h3 class="box-title">{{ $namaGrup }}</h3>
                        </div>
                        <div class="box-body">
                            @foreach ($daftar as $opsi)
                                @php
                                    $kunci = $opsi['key'];
                                    $nama = 'opsi[' . $kunci . ']';
                                    $nilaiSaatIni = $nilai[$kunci] ?? ($opsi['value'] ?? '');
                                    $readonly = $opsi['readonly'] ?? false;
                                    $atribut = $opsi['attributes'] ?? [];
                                    $id = 'opsi-' . $kunci;
                                @endphp

                                <div class="form-group @error('opsi.' . $kunci) has-error @enderror">
                                    <label for="{{ $id }}">{{ $opsi['judul'] ?? $kunci }}</label>

                                    @switch($opsi['type'] ?? null)
                                        @case('input-text')
                                            <input
                                                type="text"
                                                id="{{ $id }}"
                                                name="{{ $nama }}"
                                                class="form-control"
                                                value="{{ $nilaiSaatIni }}"
                                                maxlength="255"
                                                @disabled($readonly)
                                            >
                                        @break

                                        @case('input-number')
                                            <input
                                                type="number"
                                                id="{{ $id }}"
                                                name="{{ $nama }}"
                                                class="form-control"
                                                value="{{ $nilaiSaatIni }}"
                                                min="{{ $atribut['min'] ?? '' }}"
                                                max="{{ $atribut['max'] ?? '' }}"
                                                step="{{ $atribut['step'] ?? 'any' }}"
                                                @disabled($readonly)
                                            >
                                        @break

                                        @case('input-email')
                                            <input type="email" id="{{ $id }}" name="{{ $nama }}" class="form-control" value="{{ $nilaiSaatIni }}" @disabled($readonly)>
                                        @break

                                        @case('color-picker')
                                            <input type="color" id="{{ $id }}" name="{{ $nama }}" class="form-control" value="{{ $nilaiSaatIni }}" @disabled($readonly)>
                                        @break

                                        @case('select')
                                            <select id="{{ $id }}" name="{{ $nama }}" class="form-control" @disabled($readonly)>
                                                @foreach ($opsi['options'] ?? [] as $pilihan => $label)
                                                    <option value="{{ $pilihan }}" @selected((string) $nilaiSaatIni === (string) $pilihan)>
                                                        {{ $label }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @break

                                        @case('unggah')
                                            @if (!empty($nilaiSaatIni))
                                                <div class="margin-bottom-10">
                                                    <img src="{{ asset('storage/' . $nilaiSaatIni) }}" alt="{{ $opsi['judul'] ?? $kunci }}" style="max-height:80px">
                                                </div>
                                            @else
                                                <p class="text-muted">Memakai bawaan tema.</p>
                                            @endif
                                            <input type="file" id="{{ $id }}" name="{{ $nama }}" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp" @disabled($readonly)>
                                            @if (!empty($nilaiSaatIni) && !$readonly)
                                                <div class="checkbox">
                                                    <label>
                                                        <input type="checkbox" name="hapus[{{ $kunci }}]" value="1"> Hapus dan kembali ke bawaan tema
                                                    </label>
                                                </div>
                                            @endif
                                        @break

                                        @default
                                            <p class="text-muted">Jenis opsi tidak didukung.</p>
                                    @endswitch

                                    @if (!empty($opsi['keterangan']))
                                        <span class="help-block">{{ $opsi['keterangan'] }}</span>
                                    @endif

                                    @error('opsi.' . $kunci)
                                        <span class="help-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="box-footer">
                    <button type="submit" class="btn btn-info"><i class="fa fa-save"></i> Simpan</button>
                    <a href="{{ route('setting.themes.index') }}" class="btn btn-default">Kembali</a>
                </div>
            </form>
        @endif
    </section>
@endsection
