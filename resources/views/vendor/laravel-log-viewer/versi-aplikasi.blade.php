<div class="row">
    <div class="col-md-12">
        <div class="box box-info">
            <div class="box-body">
                <table class="table table-bordered table-striped">
                    <tbody>
                        <tr>
                            <th class="col-sm-3">Versi</th>
                            <td>{{ $buildInfo['version'] }}</td>
                        </tr>
                        <tr>
                            <th>Commit</th>
                            <td>
                                @if ($buildInfo['commit'])
                                    <code title="{{ $buildInfo['commit'] }}">{{ $buildInfo['commit_pendek'] }}</code>
                                @else
                                    <span class="text-muted">tidak diketahui</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Waktu build</th>
                            <td>
                                @if ($buildInfo['built_at'])
                                    {{ $buildInfo['built_at']->format('d-m-Y H:i:s T') }}
                                @else
                                    <span class="text-muted">tidak diketahui</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Sumber identitas</th>
                            <td>{{ \App\Services\BuildInfoService::LABEL_SUMBER[$buildInfo['source']] ?? 'Tidak diketahui' }}</td>
                        </tr>
                        @foreach (['admin' => 'Aset admin', 'tema' => 'Aset tema default'] as $kunci => $label)
                            <tr>
                                <th>{{ $label }}</th>
                                <td>
                                    @if ($buildInfo['assets'][$kunci])
                                        <code>{{ $buildInfo['assets'][$kunci]['hash'] }}</code>
                                        <span class="text-muted">(manifest diperbarui {{ $buildInfo['assets'][$kunci]['updated_at']->format('d-m-Y H:i:s T') }})</span>
                                    @else
                                        <span class="text-muted">manifest tidak ditemukan</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($buildInfo['source'] !== \App\Services\BuildInfoService::SUMBER_BUILD)
                <div class="box-footer text-muted">
                    <i class="fa fa-info-circle"></i>
                    Waktu build tercatat setelah menjalankan <code>php artisan opendk:build-info</code> di server (sebaiknya setiap deploy).
                </div>
            @endif
        </div>
    </div>
</div>
