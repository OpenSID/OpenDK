@extends('layouts.app')

@section('content')
    <div class="col-md-8">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h4 class="box-title">Data Regulasi</h4>
            </div>
            <!-- /.box-header -->
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered" id="regulasi-table">
                        <thead>
                            <tr>
                                <th>Judul Regulasi</th>
                                <th style="width: 150px">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
                <!-- /.table-responsive -->
            </div>
            <!-- /.box-footer -->
        </div>
    </div>
@endsection
@include('partials.asset_datatables')
@push('scripts')
    <script type="text/javascript">
        $(document).ready(function() {
            var table = $('#regulasi-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{!! $urlApi !!}/regulasi',
                    cache: false,
                    dataSrc: function(json) {
                        json.recordsTotal = json.meta?.pagination?.total ?? 0;
                        json.recordsFiltered = json.meta?.pagination?.total ?? 0;
                        return json.data;
                    },
                    data: function(d) {
                        var start = (typeof d.start !== 'undefined' && d.start !== null) ? d.start : 0;
                        var length = (typeof d.length !== 'undefined' && d.length) ? d.length : 10;
                        var pageNumber = 1;
                        if (length && !isNaN(length)) {
                            pageNumber = Math.floor(start / length) + 1;
                        }

                        return {
                            'page[number]': pageNumber,
                            'page[size]': length,
                        };
                    }
                },
                pageLength: 10,
                lengthMenu: [5, 10, 25, 50, 100],
                columns: [{
                        data: 'attributes.judul',
                        name: 'judul',
                        render: function(data, type, row) {
                            return '<a href="#" onclick="showRegulasiDetail(\'' + row.id + '\')">' + (data || '') + '</a>';
                        }
                    },
                    {
                        data: null,
                        name: 'aksi',
                        class: 'text-center',
                        searchable: false,
                        orderable: false,
                        render: function(data, type, row) {
                            var viewBtn = '<a href="#" onclick="showRegulasiDetail(\'' + row.id + '\')" title="Lihat">' +
                                '<button type="button" class="btn btn-warning btn-sm" style="width: 40px;"><i class="fa fa-eye fa-fw"></i></button>' +
                                '</a>';

                            var downloadBtn = '<a href="' + (row.attributes.path_download || '#') + '" title="Unduh" target="_blank">' +
                                '<button type="button" class="btn btn-info btn-sm" style="width: 40px;"><i class="fa fa-download"></i></button>' +
                                '</a>';

                            return viewBtn + ' ' + downloadBtn;
                        }
                    }
                ],
                order: [
                    [0, 'asc']
                ],
                language: {
                    url: '{{ asset('bower_components/datatables.net/i18n/id.json') }}'
                }
            });
        });

        // Function to show regulasi detail in modal
        function showRegulasiDetail(id) {
            $.ajax({
                url: '{!! $urlApi !!}/regulasi?filter[id]=' + id,
                method: 'GET',
                success: function(response) {
                    if (response.data && response.data.length > 0) {
                        var regulasi = response.data[0].attributes;
                        let isPdf = (regulasi.mime_type === 'application/pdf' || (regulasi.file_regulasi_path && regulasi.file_regulasi_path.toLowerCase().endsWith('.pdf')));
                        let objFile = !isPdf ? `<img id="fileUnduhan" src="${regulasi.file_regulasi_path}" width="100%">` : `<iframe src="${regulasi.file_regulasi_path}" width="100%" height="500" class="" id="showpdf" frameborder="0"></iframe>`;
                        // Create modal content
                        var modalHtml = '<div class="modal fade" id="regulasiDetailModal" tabindex="-1" role="dialog">' +
                            '<div class="modal-dialog modal-lg" role="document">' +
                            '<div class="modal-content">' +
                            '<div class="modal-header">' +
                            '<button type="button" class="close" data-dismiss="modal">&times;</button>' +
                            '<h4 class="modal-title">' + (regulasi.judul || '') + '</h4>' +
                            '</div>' +
                            '<div class="modal-body">' +
                            '<div class="row">' +
                            '<div class="col-md-12 text-center">' +
                            objFile + '</div>' +
                            '</div>' +
                            '</div>' +
                            '<div class="modal-footer">' +
                            '<button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>' +
                            '<a href="' + (regulasi.path_download || '#') + '" class="btn btn-primary" target="_blank">Unduh File</a>' +
                            '</div>' +
                            '</div>' +
                            '</div>' +
                            '</div>';

                        // Remove any existing modal
                        $('#regulasiDetailModal').remove();

                        // Add modal to body and show it
                        $('body').append(modalHtml);
                        $('#regulasiDetailModal').modal('show');
                    }
                },
                error: function(xhr, status, error) {
                    openAlert('Gagal memuat detail regulasi. Silakan coba lagi.', 'Error', 'danger');
                }
            });
        }
    </script>
@endpush
