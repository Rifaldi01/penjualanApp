@extends('layouts.master')
@section('title', 'DAFTAR ALAT')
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
                        <form method="GET" action="{{ route('gudang.item.index') }}" class="d-flex align-items-center mt-3 ms-3">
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
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Add Item"
                           href="{{route('gudang.item.create')}}" class="btn btn-dnd float-end me-3 mt-3 btn-sm shadow"><i
                                class="bx bx-plus"></i>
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
                <!-- Form untuk cetak barcode -->
                <form id="printBarcodeForm" action="{{ route('gudang.item.print') }}" method="POST" target="_blank">
                    @csrf
                    <div class="btn-group mb-1">
                        <button type="submit" class="btn btn-info btn-sm">
                            <i class="bx bx-barcode"></i> Print Barcode
                        </button>
                    </div>

                </form>
                @if($viewingOwn)
                <button type="button" class="btn btn-info btn-sm ms-2" data-bs-toggle="modal"
                        data-bs-target="#setting">
                    <i class="bx bx-cog bx-spin"></i> Setting
                </button>
                <div class="modal fade" id="setting" tabindex="-1" aria-labelledby="exampleModalLabel"
                     aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="exampleModalLabel">Setting Size Barcode</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                            </div>
                            <form action="{{ route('gudang.item.setting') }}" method="POST">
                                @csrf
                                @method('POST')

                                <div class="modal-body">
                                    <label for="width">Width</label>
                                    <input type="text" name="width" class="form-control"
                                           value="{{ $setting->width ?? '' }}" required>

                                    <label for="height">Height</label>
                                    <input type="text" name="height" class="form-control"
                                           value="{{ $setting->height ?? '' }}" required>
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        Close
                                    </button>
                                    <button type="submit" class="btn btn-primary">Save changes</button>
                                </div>
                            </form>

                        </div>
                    </div>
                </div>
                <button type="button" id="btnDeleteSelected" class="btn btn-danger btn-sm ms-2">
                    <i class="bx bx-trash"></i> Delete Selected
                </button>
                @endif
            </div>

            <div class="table-responsive">
                <table id="exampleA" class="table table-striped table-bordered" style="width:100%">
                    <thead>
                    <tr>
                        <th width="5%">
                            <input type="checkbox" id="select_all">
                        </th>
                        <th width="2%">No</th>
                        <th>Nama Alat</th>
                        <th>No Seri</th>
                        <th>Harga</th>
                        <th class="text-center" width="5%">Jumlah Barcode</th>
                        <th class="text-center" width="5%">Status</th>
                        @if($canViewAll)
                            <th>Divisi</th>
                        @endif
                        <th class="text-center" width="15%">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($items as $key => $item)
                        <tr>
                            <td>
                                <input type="checkbox" name="items[]" value="{{ $item->id }}" class="select_item"
                                       form="printBarcodeForm">
                            </td>
                            <td>{{$key + 1}}</td>
                            <td>
                                <a class="text-dark">{{$item->name}}</a>
                            </td>
                            <td>{{$item->cat->name}}-{{$item->no_seri}}</td>
                            <td>{{formatRupiah($item->price)}},-</td>
                            <td class="text-center">
                                <input type="number" class="form-control" value="1" readonly>
                            </td>
                            <td>
                                @if($item->status == 0)
                                    <span class="badge bg-success">Redy</span>
                                @elseif($item->status == 1)
                                    <span class="badge bg-danger">Reject</span>
                                @else
                                    <span class="badge bg-primary">Khusus</span>
                                @endif
                            </td>
                            @if($canViewAll)
                                <td>{{ $item->divisi->name ?? '-' }}</td>
                            @endif
                            <td class="text-center">
                                @if((int) $item->divisi_id !== (int) $ownDivisiId)
                                    <span class="badge bg-secondary">Lihat saja</span>
                                @else
                                <a href="{{route('gudang.item.destroy', $item->id)}}" data-confirm-delete="true"
                                   class="btn btn-danger btn-sm bx bx-trash" data-bs-toggle="tooltip"
                                   data-bs-placement="top" title="Delete">
                                </a>
                                <a href="{{route('gudang.item.edit', $item->id)}}"
                                   class="btn btn-sm btn-dnd bx bx-edit me-1"
                                   data-bs-toggle="tooltip" data-bs-placement="top" title="Edit">
                                </a>
                                @if($item->status == 0)
                                    <a href="#"
                                       class="btn btn-warning btn-sm bx bx-error"
                                       data-bs-toggle="tooltip"
                                       data-bs-placement="top"
                                       title="Item Reject"
                                       onclick="confirmReject('{{ route('gudang.item.reject', $item->id) }}')">
                                    </a>
                                    <a href="#"
                                       class="btn btn-primary btn-sm bx bx-user-circle"
                                       data-bs-toggle="tooltip"
                                       data-bs-placement="top"
                                       title="Item Khusus"
                                       onclick="confirmKhusus('{{ route('gudang.item.khusus', $item->id) }}')">
                                    </a>
                                @else
                                    <a href="#"
                                       class="btn btn-success btn-sm bx bx-check"
                                       data-bs-toggle="tooltip"
                                       data-bs-placement="top"
                                       title="Item Redy"
                                       onclick="confirmRedy('{{ route('gudang.item.redy', $item->id) }}')">
                                    </a>
                                @endif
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
        </div>
    </div>
@endsection

@push('head')

@endpush
@push('js')
    <script>
        // Checkbox untuk memilih semua accessories
        document.getElementById('select_all').addEventListener('change', function () {
            const checkboxes = document.querySelectorAll('.select_item');
            checkboxes.forEach(cb => cb.checked = this.checked);
        });

        $(document).ready(function () {
            $('#exampleA').DataTable({
                lengthMenu: [[10, 20, 50, 100, -1], [10, 20, 50, 100, "All"]],
                pageLength: 10, // Default halaman pertama
                responsive: true, // Untuk tampilan responsif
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
                .appendTo('#konfir_wrapper .col-md-6:eq(0)');

            exampleA.on('order.dt search.dt', function () {
                let i = 1;
                exampleA.cells(null, 0, { search: 'applied', order: 'applied' })
                    .every(function () {
                        this.data(i++);
                    });
            }).draw();
        });

        //alert comfirm
        function confirmReject(url) {
            event.preventDefault(); // Mencegah aksi default link

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Item yang direject tidak bisa dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Reject!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Buat dan submit form secara dinamis
                    let form = document.createElement('form');
                    form.method = 'POST';
                    form.action = url;
                    form.style.display = 'none';

                    let csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = '_token';
                    csrf.value = '{{ csrf_token() }}';

                    form.appendChild(csrf);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        function confirmKhusus(url) {
            event.preventDefault(); // Mencegah eksekusi default link

            Swal.fire({
                title: 'Apakah Item Khusus?',
                text: "Item Khusus adalah milik Oner!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#71dd33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Khusus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Buat dan submit form secara dinamis
                    let form = document.createElement('form');
                    form.method = 'POST';
                    form.action = url;
                    form.style.display = 'none';

                    let csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = '_token';
                    csrf.value = '{{ csrf_token() }}';

                    form.appendChild(csrf);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
        function confirmRedy(url) {
            event.preventDefault(); // Mencegah eksekusi default link

            Swal.fire({
                title: 'Apakah Item Redy?',
                text: "Item yang Redy bisa dijual!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#71dd33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Redy!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Buat dan submit form secara dinamis
                    let form = document.createElement('form');
                    form.method = 'POST';
                    form.action = url;
                    form.style.display = 'none';

                    let csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = '_token';
                    csrf.value = '{{ csrf_token() }}';

                    form.appendChild(csrf);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
        $('#btnDeleteSelected').on('click', function () {
            let selected = [];

            $('.select_item:checked').each(function () {
                selected.push($(this).val());
            });

            if (selected.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Pilih data terlebih dahulu!',
                });
                return;
            }

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: "Data yang dihapus tidak bisa dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('gudang.item.bulkDelete') }}",
                        type: "POST",
                        data: {
                            _token: "{{ csrf_token() }}",
                            ids: selected
                        },
                        success: function (response) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: response.message
                            }).then(() => {
                                location.reload();
                            });
                        },
                        error: function () {
                            Swal.fire('Error!', 'Terjadi kesalahan.', 'error');
                        }
                    });
                }
            });
        });
    </script>
@endpush
