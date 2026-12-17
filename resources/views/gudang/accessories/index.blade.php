@extends('layouts.master')
@if(request()->routeIs('gudang.accesKosong'))
    @section('title', 'DAFTAR AKSESORIS HABIS')
@else
    @section('title', 'DAFTAR AKSESORIS REDY')
@endif
@section('content')
    @php
        $viewingOwn = $selectedDivisi !== 'all' && (int) $selectedDivisi === (int) $ownDivisiId;
    @endphp
    <div class="card">
        <div class="card-head">
            <div class="row">
                <div class="col-6">
                    <div class="container mt-3">
                    </div>
                    @if($canViewAll)
                        <form method="GET" action="{{ url()->current() }}" class="d-flex align-items-center mt-3 ms-3">
                            <label class="me-2 mb-0 fw-semibold">Divisi</label>
                            <select name="divisi_id" class="form-select form-select-sm w-auto"
                                    onchange="this.form.submit()">
                                <option value="all" {{ $selectedDivisi === 'all' ? 'selected' : '' }}>
                                    Semua Divisi
                                </option>
                                @foreach($divisiList as $div)
                                    <option value="{{ $div->id }}"
                                        {{ $selectedDivisi !== 'all' && (int) $selectedDivisi === (int) $div->id ? 'selected' : '' }}>
                                        {{ $div->name }}{{ (int) $div->id === (int) $ownDivisiId ? ' (Divisi Saya)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                </div>
                <div class="col-6">
                    @if($viewingOwn)
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Add Barcode"
                           href="{{ route('gudang.acces.create') }}"
                           class="btn btn-dnd float-end me-3 mt-3 btn-sm shadow">
                            <i class="bx bx-plus"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
        <div class="card-body">
            @if(!$viewingOwn)
                <div class="alert alert-info py-2 mb-3">
                    <i class="bx bx-info-circle"></i>
                    Mode lihat saja: data divisi lain tidak dapat ditambah, diedit, atau dihapus.
                </div>
            @endif
            <div class="box-header with-border">
                @if($viewingOwn)
                    <button type="button" class="btn btn-danger btn-sm ms-2 float-end" id="btnDeleteSelected">
                        <i class="bx bx-trash"></i> Delete Selected
                    </button>
                @endif
                <!-- Form untuk cetak barcode -->
                <form id="printBarcodeForm" action="{{ route('gudang.acces.print') }}" method="POST" target="_blank">
                    @csrf
                    <div class="btn-group mb-1">
                        <button type="submit" class="btn btn-info btn-sm">
                            <i class="bx bx-barcode"></i> Print Barcode
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table id="exampleA" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                            <tr>
                                <th width="5%">
                                    <input type="checkbox" id="select_all">
                                </th>
                                <th width="2%">Kode Barcode</th>
                                <th>Nama Aksesoris</th>
                                <th>Harga</th>
                                <th class="text-center">Jumlah Barcode</th>
                                <th class="text-center" width="10%">Stok</th>
                                @if($canViewAll)
                                    <th>Divisi</th>
                                @endif
                                <th class="text-center" width="10%">Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($acces as $data)
                                <tr>
                                    <td>
                                        <input type="checkbox" name="accessories[]" value="{{ $data->id }}" class="select_item" form="printBarcodeForm">
                                    </td>
                                    <td>{{ $data->code_acces }}</td>
                                    <td>{{ $data->name }}</td>
                                    <td>{{ formatRupiah($data->price) }},-</td>
                                    <td class="text-center">
                                        <input type="number" name="barcode_quantity[{{ $data->id }}]" placeholder="Jumlah Barcode" class="form-control" min="1">                                    </td>
                                    <td class="text-center">{{ $data->stok }}</td>
                                    @if($canViewAll)
                                        <td>{{ $data->divisi->name ?? '-' }}</td>
                                    @endif
                                    <td class="text-center">
                                        @if((int) $data->divisi_id !== (int) $ownDivisiId)
                                            <span class="badge bg-secondary">Lihat saja</span>
                                        @else
                                        <a href="{{ route('gudang.acces.destroy', $data->id) }}" data-confirm-delete="true"
                                           class="btn btn-danger btn-sm bx bx-trash" data-bs-toggle="tooltip"
                                           data-bs-placement="top" title="Delete"></a>
                                        <a href="{{ route('gudang.acces.edit', $data->id) }}"
                                           class="btn btn-sm btn-dnd bx bx-edit me-1"
                                           data-bs-toggle="tooltip" data-bs-placement="top" title="Edit"></a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot>
                            <tr>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th colspan="" class="text-end">Total</th>
                                <th></th>
                                <th colspan=""></th>
                                @if($canViewAll)
                                    <th></th>
                                @endif
                                <th colspan=""></th>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </form>

            </div>
    </div>
@endsection
        @push('js')
            <script>
                // Checkbox untuk memilih semua accessories
                document.getElementById('select_all').addEventListener('change', function () {
                    const checkboxes = document.querySelectorAll('.select_item');
                    checkboxes.forEach(cb => cb.checked = this.checked);
                });

                // Inisialisasi DataTables
                $(document).ready(function () {
                    $('#exampleA').DataTable({
                        lengthMenu: [[10, 20, 50, 100, -1], [10, 20, 50, 100, "All"]],
                        pageLength: 10, // Default halaman pertama
                        responsive: true,
                        dom: 'lBfrtip',
                        buttons: [
                            {
                                extend: 'excelHtml5',
                                text: '<i class="bx bx-file"></i> Download Excel',
                                className: 'btn btn-success btn-sm shadow',
                                exportOptions: {
                                    // export hanya kolom yang terlihat (hide/visible ikut terfilter juga)
                                    columns: ':visible:not(:first-child):not(:last-child)',
                                    modifier: {
                                        search: 'applied',   // ikut filter pencarian
                                        order: 'applied',    // ikut urutan sort
                                        page: 'current'         // ambil semua hasil filter (bukan hanya halaman aktif)
                                    }
                                }
                            }
                        ],
                        // Untuk tampilan responsif
                        footerCallback: function (row, data, start, end, display) {
                            var api = this.api();

                            var intVal = function (i) {
                                return typeof i === 'string'
                                    ? i.replace(/[^0-9]/g, '') * 1
                                    : typeof i === 'number'
                                        ? i
                                        : 0;
                            };

                            var totalQty = api
                                .column(5, { search: 'applied' })
                                .data()
                                .reduce(function (a, b) {
                                    return a + intVal(b);
                                }, 0);

                            $(api.column(5).footer()).html(totalQty);
                        }
                    });

                    exampleA.buttons().container()
                        .appendTo('#exampleA_wrapper .col-md-6:eq(0)');

                    exampleA.on('order.dt search.dt', function () {
                        let i = 1;
                        exampleA.cells(null, 0, { search: 'applied', order: 'applied' })
                            .every(function () {
                                this.data(i++);
                            });
                    }).draw();
                });

                $('#btnDeleteSelected').click(function () {

                    let ids = [];

                    $('.select_item:checked').each(function () {
                        ids.push($(this).val());
                    });

                    if (ids.length === 0) {
                        Swal.fire('Warning', 'Pilih data terlebih dahulu', 'warning');
                        return;
                    }

                    Swal.fire({
                        title: 'Yakin hapus?',
                        text: 'Accessories stok 0 akan dihapus',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya Hapus',
                        cancelButtonText: 'Batal'
                    }).then((result) => {

                        if (result.isConfirmed) {

                            $.ajax({
                                url: "{{ route('gudang.acces.bulkDeleteAcces') }}",
                                type: "POST",
                                data: {
                                    _token: "{{ csrf_token() }}",
                                    ids: ids
                                },
                                success: function (res) {

                                    Swal.fire('Success', res.message, 'success');

                                    setTimeout(function () {
                                        location.reload();
                                    }, 800);
                                },
                                error: function () {
                                    Swal.fire('Error', 'Gagal menghapus data', 'error');
                                }
                            });

                        }

                    });

                });
            </script>
    @endpush


