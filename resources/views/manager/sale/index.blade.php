@extends('layouts.master')
@section('title', 'DAFTAR TRANSAKSI')
@section('content')
    <div class="card">
        <div class="card-head">
            <div class="row">
                <div class="col-6 mt-3">
                    <div class="container">
                        <h4 class="text-uppercase">Daftar Transaksi Aktif</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="excel" class="table table-striped table-bordered" style="width:50%">
                    <thead>
                    <tr>
                        <th width="4%">No</th>
                        <th class="text-center" >Tanggal</th>
                        <th>Divisi</th>
                        <th>INV</th>
                        <th>Customer</th>
                        <th class="text-center" >Total Item</th>
                        <th class="text-center">Ung Mask</th>
                        <th class="text-center" width="5%">Total Hrg</th>
                        <th class="text-center" width="5%">Bayar</th>
                        <th >Kasir</th>
                        <th class="text-center" width="5%">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($salesactive as $key => $data)
                        @if($data->nominal_in >= $data->pay)
                        @else
                            <tr>
                                <td data-index="{{ $key + 1 }}">{{$key +1}}</td>
                                <td>{{tanggal($data->created_at)}}</td>
                                <td>{{$data->divisi->name}}</td>
                                <td>{{$data->invoice}}</td>
                                <td>{{$data->customer->name ?? '-'}}</td>
                                <td class="text-center" data-value="{{ (float) $data->total_item }}" data-order="{{ (float) $data->total_item }}">{{ $data->total_item }}</td>
                                <td data-value="{{ (float) $data->nominal_in }}" data-order="{{ (float) $data->nominal_in }}">{{ formatRupiah($data->nominal_in) }}</td>
                                <td data-value="{{ (float) $data->total_price }}" data-order="{{ (float) $data->total_price }}">{{ formatRupiah($data->total_price) }}</td>
                                <td data-value="{{ (float) $data->pay }}" data-order="{{ (float) $data->pay }}">{{ formatRupiah($data->pay) }}</td>
                                <td>{{$data->user->name}}</td>
                                <td>
                                    <button class="btn btn-dnd lni lni-files btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#exampleExtraLargeModal{{$data->id}}" data-bs-tool="tooltip"
                                            data-bs-placement="top" title="Print Surat Jalan">
                                    </button>
                                    @include('manager.sale.surat-jalan')
                                    <button type="button" class="btn btn-primary lni lni-empty-file btn-sm"
                                            data-bs-toggle="modal" id="btn-print{{$data->id}}"
                                            data-bs-target="#exampleLargeModal{{$data->id}}" data-bs-tool="tooltip"
                                            data-bs-placement="top" title="Print Invoice">
                                    </button>
                                    @include('manager.sale.invoice')
                                    {{--                                    <button class="btn btn-warning lni lni-dollar btn-sm" data-bs-toggle="modal"--}}
                                    {{--                                            data-bs-target="#examplemodal{{$data->id}}" data-bs-tool="tooltip"--}}
                                    {{--                                            data-bs-placement="top" title="Bayar">--}}
                                    {{--                                    </button>--}}
                                    {{--                                    <div class="modal fade" id="examplemodal{{$data->id}}" tabindex="-1"--}}
                                    {{--                                         aria-hidden="true">--}}
                                    {{--                                        <div class="modal-dialog">--}}
                                    {{--                                            <div class="modal-content">--}}
                                    {{--                                                <div class="modal-header">--}}
                                    {{--                                                    <h5 class="modal-title">Pembayaran</h5>--}}
                                    {{--                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"--}}
                                    {{--                                                            aria-label="Close"></button>--}}
                                    {{--                                                </div>--}}
                                    {{--                                                <form action="{{route('manager.sale.bayar', $data->id)}}" method="POST">--}}
                                    {{--                                                    @csrf--}}
                                    {{--                                                    @method('PUT')--}}
                                    {{--                                                    <div class="modal-body">--}}
                                    {{--                                                        <div class="row mb-3">--}}
                                    {{--                                                            <label for="input42" class="col-sm-3 col-form-label"><i--}}
                                    {{--                                                                    class="text-danger">*</i> Uang Masuk</label>--}}
                                    {{--                                                            <div class="col-sm-9">--}}
                                    {{--                                                                <div class="position-relative input-icon">--}}
                                    {{--                                                                    <input type="hidden" id="nominal_in_value_{{$data->id}}"--}}
                                    {{--                                                                           value="{{ $data->nominal_in }}">--}}
                                    {{--                                                                    <input type="text" class="form-control"--}}
                                    {{--                                                                           id="nominal_in_{{$data->id}}" name="nominal_in"--}}
                                    {{--                                                                           value="{{ formatRupiah($data->nominal_in) }}"--}}
                                    {{--                                                                           readonly>--}}
                                    {{--                                                                    <span--}}
                                    {{--                                                                        class="position-absolute top-50 translate-middle-y"><i--}}
                                    {{--                                                                            class='bx bx-dollar'></i></span>--}}
                                    {{--                                                                </div>--}}
                                    {{--                                                            </div>--}}
                                    {{--                                                        </div>--}}
                                    {{--                                                        <div class="row mb-3">--}}
                                    {{--                                                            <label for="input42" class="col-sm-3 col-form-label"><i--}}
                                    {{--                                                                    class="text-danger">*</i> Pay Debts</label>--}}
                                    {{--                                                            <div class="col-sm-9">--}}
                                    {{--                                                                <div class="position-relative input-icon">--}}
                                    {{--                                                                    <input type="text" class="form-control"--}}
                                    {{--                                                                           name="pay_debts" id="pay_debts_{{$data->id}}"--}}
                                    {{--                                                                           onkeyup="formatRupiah2(this)">--}}
                                    {{--                                                                    <span--}}
                                    {{--                                                                        class="position-absolute top-50 translate-middle-y"><i--}}
                                    {{--                                                                            class='bx bx-money'></i></span>--}}
                                    {{--                                                                </div>--}}
                                    {{--                                                            </div>--}}
                                    {{--                                                        </div>--}}
                                    {{--                                                        <div class="row mb-3">--}}
                                    {{--                                                            <label for="input42" class="col-sm-3 col-form-label">--}}
                                    {{--                                                                Biaya Admin--}}
                                    {{--                                                            </label>--}}
                                    {{--                                                            <div class="col-sm-9">--}}
                                    {{--                                                                <div class="position-relative input-icon">--}}
                                    {{--                                                                    <input type="text" class="form-control"--}}
                                    {{--                                                                           name="admin_fee" id="admin_fee{{$data->id}}"--}}
                                    {{--                                                                           onkeyup="formatRupiah2(this)" value="{{ rupiah($data->admin_fee) }}">--}}
                                    {{--                                                                    <span--}}
                                    {{--                                                                        class="position-absolute top-50 translate-middle-y"><i--}}
                                    {{--                                                                            class='bx bx-money'></i></span>--}}
                                    {{--                                                                </div>--}}
                                    {{--                                                            </div>--}}
                                    {{--                                                        </div>--}}
                                    {{--                                                        <div class="row mb-3">--}}
                                    {{--                                                            <label for="input42" class="col-sm-3 col-form-label">--}}
                                    {{--                                                                Diskon--}}
                                    {{--                                                            </label>--}}
                                    {{--                                                            <div class="col-sm-9">--}}
                                    {{--                                                                <div class="position-relative input-icon">--}}
                                    {{--                                                                    <input type="text" class="form-control"--}}
                                    {{--                                                                           name="diskon" id="diskon{{$data->id}}"--}}
                                    {{--                                                                           onkeyup="formatRupiah2(this)" value="{{ rupiah($data->diskon) }}">--}}
                                    {{--                                                                    <span--}}
                                    {{--                                                                        class="position-absolute top-50 translate-middle-y"><i--}}
                                    {{--                                                                            class='bx bx-money'></i></span>--}}
                                    {{--                                                                </div>--}}
                                    {{--                                                            </div>--}}
                                    {{--                                                        </div>--}}
                                    {{--                                                        <div class="row mb-3">--}}
                                    {{--                                                            <label for="input42" class="col-sm-3 col-form-label">--}}
                                    {{--                                                                Fee--}}
                                    {{--                                                            </label>--}}
                                    {{--                                                            <div class="col-sm-9">--}}
                                    {{--                                                                <div class="position-relative input-icon">--}}
                                    {{--                                                                    <input type="text" class="form-control"--}}
                                    {{--                                                                           name="fee" id="fee{{$data->id}}"--}}
                                    {{--                                                                           onkeyup="formatRupiah2(this)" value="{{ rupiah($data->fee) }}">--}}
                                    {{--                                                                    <span--}}
                                    {{--                                                                        class="position-absolute top-50 translate-middle-y"><i--}}
                                    {{--                                                                            class='bx bx-money'></i></span>--}}
                                    {{--                                                                </div>--}}
                                    {{--                                                            </div>--}}
                                    {{--                                                        </div>--}}
                                    {{--                                                        <div class="row mb-3">--}}
                                    {{--                                                            <label for="input42" class="col-sm-3 col-form-label"><i--}}
                                    {{--                                                                    class="text-danger">*</i> Date</label>--}}
                                    {{--                                                            <div class="col-sm-9">--}}
                                    {{--                                                                <div class="position-relative input-icon">--}}
                                    {{--                                                                    <input type="text" class="form-control datepicker"--}}
                                    {{--                                                                           name="date_pay" id="input42">--}}
                                    {{--                                                                    <span--}}
                                    {{--                                                                        class="position-absolute top-50 translate-middle-y"><i--}}
                                    {{--                                                                            class='bx bx-calendar'></i></span>--}}
                                    {{--                                                                </div>--}}
                                    {{--                                                            </div>--}}
                                    {{--                                                        </div>--}}
                                    {{--                                                        <div class="row mb-3" id="bankField_{{$data->id}}">--}}
                                    {{--                                                            <label for="input42"--}}
                                    {{--                                                                   class="col-sm-3 col-form-label">Bank</label>--}}
                                    {{--                                                            <div class="col-sm-9">--}}
                                    {{--                                                                <div class="input-group mb-3">--}}
                                    {{--                                                                    <div class="input-group-text"><i--}}
                                    {{--                                                                            class="bx bx-credit-card"></i></div>--}}
                                    {{--                                                                    <select class="form-select" id="single-select-field"--}}
                                    {{--                                                                            name="bank_id"--}}
                                    {{--                                                                            data-placeholder="-- Nama Bank --">--}}
                                    {{--                                                                        <option></option>--}}
                                    {{--                                                                        @foreach($bank as $banks)--}}
                                    {{--                                                                            <option--}}
                                    {{--                                                                                value="{{$banks->id}}">{{$banks->name}}--}}
                                    {{--                                                                                ({{$banks->code}})--}}
                                    {{--                                                                            </option>--}}
                                    {{--                                                                        @endforeach--}}
                                    {{--                                                                    </select>--}}
                                    {{--                                                                </div>--}}
                                    {{--                                                            </div>--}}
                                    {{--                                                        </div>--}}
                                    {{--                                                        <div class="row mb-3" id="penerimaField_{{$data->id}}">--}}
                                    {{--                                                            <label for="input42" class="col-sm-3 col-form-label">Penerima</label>--}}
                                    {{--                                                            <div class="col-sm-9">--}}
                                    {{--                                                                <div class="position-relative input-icon">--}}
                                    {{--                                                                    <input type="text" class="form-control"--}}
                                    {{--                                                                           name="penerima" id="penerima_{{$data->id}}">--}}
                                    {{--                                                                    <span class="position-absolute top-50 translate-middle-y"><i--}}
                                    {{--                                                                            class='bx bx-user'></i></span>--}}
                                    {{--                                                                </div>--}}
                                    {{--                                                            </div>--}}
                                    {{--                                                        </div>--}}
                                    {{--                                                        <div class="row mb-3">--}}
                                    {{--                                                            <label for="input42" class="col-sm-3 col-form-label"><i--}}
                                    {{--                                                                    class="text-danger"></i> </label>--}}
                                    {{--                                                            <div class="col-sm-9">--}}
                                    {{--                                                                <div class="position-relative input-icon">--}}
                                    {{--                                                                    <input type="checkbox" class="form-check"--}}
                                    {{--                                                                           id="lainya_{{$data->id}}">--}}
                                    {{--                                                                    <span class="position-absolute top-50 translate-middle-y ms-1"> Lainya</span>--}}
                                    {{--                                                                </div>--}}
                                    {{--                                                            </div>--}}
                                    {{--                                                        </div>--}}
                                    {{--                                                        <div class="row mb-3" id="descriptionField">--}}
                                    {{--                                                            <label for="input42"--}}
                                    {{--                                                                   class="col-sm-3 col-form-label"></label>--}}
                                    {{--                                                            <div class="col-sm-9">--}}
                                    {{--                                                                <textarea id="description_{{$data->id}}" type="text"--}}
                                    {{--                                                                          class="form-control" name="description"--}}
                                    {{--                                                                          placeholder="Isi Lainya pembayaran melalui apa?"></textarea>--}}
                                    {{--                                                            </div>--}}
                                    {{--                                                        </div>--}}
                                    {{--                                                    </div>--}}
                                    {{--                                                    <div class="modal-footer">--}}
                                    {{--                                                        <button class="btn btn-primary" id="bayarbutton">Save</button>--}}
                                    {{--                                                    </div>--}}
                                    {{--                                                </form>--}}
                                    {{--                                            </div>--}}
                                    {{--                                        </div>--}}
                                    {{--                                    </div>--}}
                                    <a href="{{route('manager.sale.edit', $data->id)}}"
                                       class="btn btn-warning btn-sm lni lni-pencil" data-bs-tool="tooltip"
                                       data-bs-placement="top" title="Edit Transaksi"></a>
                                    <button type="button"
                                            class="btn btn-danger btn-sm lni lni-close return-sale"
                                            data-id="{{ $data->id }}"
                                            data-bs-tool="tooltip"
                                            data-bs-placement="top"
                                            title="Retur Full Transaksi">
                                    </button>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                    </tbody>
                    <tfoot class="table-light"><tr><th></th><th></th><th></th><th></th><th class="text-end">TOTAL</th><th></th><th></th><th></th><th></th><th></th><th></th></tr></tfoot>
                </table>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-head">
            <div class="row">
                <div class="col-6 mt-3">
                    <div class="container">
                        <h4 class="text-uppercase">Daftar Transaksi Selesai</h4>
                    </div>
                </div>
                <div class="col-6 mt-3">
                    <div class="container">
                        <form method="GET" action="{{ route('manager.sale.index') }}">

                            <div class="row mb-3">

                                {{-- TAHUN --}}
                                <div class="col-md-3">

                                    <select name="year" class="form-control">

                                        <option value="all">
                                            Semua Tahun
                                        </option>

                                        @foreach($years as $year)

                                            <option value="{{ $year }}"
                                                {{ request('year', date('Y')) == $year ? 'selected' : '' }}>

                                                {{ $year }}

                                            </option>

                                        @endforeach

                                    </select>

                                </div>

                                {{-- BULAN --}}
                                <div class="col-md-3">

                                    <select name="month" class="form-control">

                                        <option value="all">
                                            Semua Bulan
                                        </option>

                                        @for($m = 1; $m <= 12; $m++)

                                            <option value="{{ $m }}"
                                                {{ request('month', date('n')) == $m ? 'selected' : '' }}>

                                                {{ date('F', mktime(0, 0, 0, $m, 1)) }}

                                            </option>

                                        @endfor

                                    </select>

                                </div>

                                {{-- DIVISI --}}
                                <div class="col-md-3">

                                    <select name="divisi_id" class="form-control">

                                        <option value="all">
                                            Semua Divisi
                                        </option>

                                        @foreach($divisi as $div)

                                            <option value="{{ $div->id }}"
                                                {{ request('divisi_id') == $div->id ? 'selected' : '' }}>

                                                {{ $div->name }}

                                            </option>

                                        @endforeach

                                    </select>

                                </div>

                                <div class="col-md-3">

                                    <button type="submit" class="btn btn-primary">

                                        Filter

                                    </button>

                                    <a href="{{ route('manager.sale.index') }}"
                                       class="btn btn-secondary">

                                        Reset

                                    </a>

                                </div>

                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="transaction" class="table table-striped table-bordered" style="width:100%">
                    <thead>
                    <tr>
                        <th width="4%">No</th>
                        <th class="text-center" width="5%">Tanggal</th>
                        <th>Divisi</th>
                        <th>INV</th>
                        <th>Customer</th>
                        <th class="text-center" width="5%">Total Item</th>
                        <th class="text-center" width="5%">Toatl Hrg</th>
                        <th class="text-center" width="5%">Bayar</th>
                        <th width="5%">Kasir</th>
                        <th class="text-center" width="5%">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($sales as $key => $data)
                        @if($data->nominal_in >= $data->pay)
                            <tr>
                                <td data-index="{{ $key + 1 }}">{{$key +1}}</td>
                                <td>{{tanggal($data->created_at)}}</td>
                                <td>{{$data->divisi->name}}</td>
                                <td>{{$data->invoice}}</td>
                                <td>{{$data->customer->name ?? '-'}}</td>
                                <td class="text-center" data-value="{{ (float) $data->total_item }}" data-order="{{ (float) $data->total_item }}">{{ $data->total_item }}</td>
                                <td data-value="{{ (float) $data->total_price }}" data-order="{{ (float) $data->total_price }}">{{ formatRupiah($data->total_price) }}</td>
                                <td data-value="{{ (float) $data->pay }}" data-order="{{ (float) $data->pay }}">{{ formatRupiah($data->pay) }}</td>
                                <td>{{$data->user->name}}</td>
                                <td>
                                    <button class="btn btn-dnd lni lni-files btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#exampleExtraLargeModal{{$data->id}}" data-bs-tool="tooltip"
                                            data-bs-placement="top" title="Print Surat Jalan">
                                    </button>
                                    @include('manager.sale.surat-jalan')
                                    <button type="button" class="btn btn-primary lni lni-empty-file btn-sm"
                                            data-bs-toggle="modal" id="btn-print{{$data->id}}"
                                            data-bs-target="#exampleLargeModal{{$data->id}}" data-bs-tool="tooltip"
                                            data-bs-placement="top" title="Print Invoice">
                                    </button>
                                    {{--                                    <button type="button"--}}
                                    {{--                                            class="btn btn-success btn-sm btn-edit-fee lni lni-dollar"--}}
                                    {{--                                            data-bs-toggle="modal"--}}
                                    {{--                                            data-bs-target="#feeModal"--}}
                                    {{--                                            data-id="{{ $data->id }}"--}}
                                    {{--                                            data-invoice="{{ $data->invoice }}"--}}
                                    {{--                                            data-fee="{{ $data->fee ?? 0 }}"--}}
                                    {{--                                            data-bs-tool="tooltip"--}}
                                    {{--                                            data-bs-placement="top" title="Edit Fee">--}}
                                    {{--                                    </button>--}}
                                    @include('manager.sale.invoice')
                                    <a href="{{route('manager.sale.edit', $data->id)}}"
                                       class="btn btn-warning btn-sm lni lni-pencil" data-bs-tool="tooltip"
                                       data-bs-placement="top" title="Edit Transaksi"></a>
                                    <button type="button"
                                            class="btn btn-danger btn-sm lni lni-close return-sale"
                                            data-id="{{ $data->id }}"
                                            data-bs-tool="tooltip"
                                            data-bs-placement="top"
                                            title="Retur Full Transaksi">
                                    </button>
                                </td>

                            </tr>
                        @else
                        @endif
                    @endforeach
                    </tbody>
                    <tfoot class="table-light"><tr><th></th><th></th><th></th><th></th><th class="text-end">TOTAL</th><th></th><th></th><th></th><th></th><th></th></tr></tfoot>
                </table>
            </div>
        </div>
    </div>
    {{-- MODAL EDIT FEE --}}
    <div class="modal fade"
         id="feeModal"
         tabindex="-1"
         aria-labelledby="feeModalLabel"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header text-white">

                    <h5 class="modal-title" id="feeModalLabel">
                        <i class="lni lni-pencil"></i>
                        Edit Fee
                    </h5>

                    <button type="button"
                            class="btn-close btn-close-white"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <input type="hidden" id="feeSaleId">

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Invoice
                        </label>

                        <input type="text"
                               id="feeInvoice"
                               class="form-control" value="{{$data->invoice}}"
                               readonly>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Fee
                        </label>

                        <div class="input-group">

                        <span class="input-group-text">
                            Rp
                        </span>

                            <input type="text"
                                   id="feeValue"
                                   class="form-control"
                                   autocomplete="off">

                        </div>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="button"
                            class="btn btn-success"
                            id="saveFee">

                        <i class="lni lni-save"></i>
                        Simpan

                    </button>

                </div>

            </div>

        </div>
    </div>
@endsection

@push('head')
    <style>
        table.dataTable {
            font-size: 12.85px /* Atur ukuran font */
        }


    </style>

@endpush
@push('js')
    <script>
        $('#feeModal').on('show.bs.modal', function (event) {

            let button = $(event.relatedTarget);

            let id = button.attr('data-id');
            let invoice = button.attr('data-invoice');
            let fee = button.attr('data-fee');

            console.log('ID:', id);
            console.log('Invoice:', invoice);
            console.log('Fee:', fee);

            $('#feeSaleId').val(id);

            $('#feeInvoice').val(invoice);

            $('#feeValue').val(
                new Intl.NumberFormat('id-ID').format(
                    parseFloat(fee) || 0
                )
            );

        });
        $(document).on('input', '#feeValue', function () {

            let value = $(this).val().replace(/\D/g, '');

            if (value === '') {
                $(this).val('');
                return;
            }

            $(this).val(
                new Intl.NumberFormat('id-ID').format(value)
            );

        });
        $(document).on('click', '#saveFee', function () {

            let button = $(this);

            let id = $('#feeSaleId').val();

            let fee = $('#feeValue')
                .val()
                .replace(/\./g, '');

            if (!id) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'ID transaksi tidak ditemukan.'
                });

                return;
            }

            if (fee === '') {
                fee = 0;
            }

            // Ubah tombol menjadi loading
            button.prop('disabled', true);
            button.html(
                '<i class="lni lni-spinner-arrow"></i> Menyimpan...'
            );

            $.ajax({

                url: '{{ route("manager.sale.update.fee", ":id") }}'
                    .replace(':id', id),

                method: 'PUT',

                data: {
                    _token: '{{ csrf_token() }}',
                    fee: fee
                },

                success: function (response) {

                    if (response.success) {

                        // Tutup modal
                        $('#feeModal').modal('hide');

                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        });

                        // Update tombol/modal jika diperlukan
                        $('.btn-edit-fee[data-id="' + id + '"]')
                            .attr('data-fee', response.data.fee);

                    } else {

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: response.message
                        });

                    }

                },

                error: function (xhr) {

                    let message = 'Terjadi kesalahan saat menyimpan fee.';

                    if (xhr.responseJSON) {

                        if (xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }

                        if (xhr.responseJSON.errors &&
                            xhr.responseJSON.errors.fee) {

                            message = xhr.responseJSON.errors.fee[0];

                        }

                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: message
                    });

                },

                complete: function () {

                    // Kembalikan tombol
                    button.prop('disabled', false);

                    button.html(
                        '<i class="lni lni-save"></i> Simpan'
                    );

                }

            });

        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <script>
        // ==========================================================
        // TOTAL DI BAWAH TABEL + EXPORT EXCEL (angka asli, bisa di-SUM)
        // ==========================================================
        function formatRp(n) {
            return 'Rp. ' + Math.round(n || 0).toLocaleString('id-ID');
        }

        function formatQty(n) {
            return Math.round(n || 0).toLocaleString('id-ID');
        }

        function toNumber(v) {
            var n = Number(v);
            return isNaN(n) ? 0 : n;
        }

        function initSaleTable(cfg) {

            var table = $('#' + cfg.id).DataTable($.extend({
                // Total mengikuti baris yang lolos pencarian (semua halaman)
                footerCallback: function () {
                    var api = this.api();

                    cfg.sumCols.forEach(function (idx) {
                        var total = 0;

                        api.column(idx, {search: 'applied'}).nodes().each(function (node) {
                            total += parseFloat(node.getAttribute('data-value')) || 0;
                        });

                        $(api.column(idx).footer()).text(
                            cfg.qtyCols.indexOf(idx) !== -1 ? formatQty(total) : formatRp(total)
                        );
                    });
                }
            }, cfg.options || {}));

            // Nomor urut otomatis mengikuti sorting / pencarian
            table.on('order.dt search.dt', function () {
                let i = 1;
                table.cells(null, 0, {search: 'applied', order: 'applied'}).every(function () {
                    this.data(i++);
                });
            }).draw();

            // Tombol export
            var btn = $('<button type="button" class="btn btn-success btn-sm">' +
                '<i class="bx bx-spreadsheet me-1"></i> Export Excel</button>');

            $('#' + cfg.id + '_wrapper').before(
                $('<div class="d-flex justify-content-end mb-2"></div>').append(btn)
            );

            btn.on('click', function () {

                if (typeof XLSX === 'undefined') {
                    alert('Library Excel belum berhasil dimuat.');
                    return;
                }

                var ncol = cfg.labels.length;
                var rows = [];

                table.rows({search: 'applied', order: 'applied'}).nodes().each(function (tr) {
                    var tds = $(tr).find('> td');
                    var row = [];

                    for (var c = 0; c < ncol; c++) {
                        if (c === 0) {
                            row.push(rows.length + 1);
                        } else if (cfg.sumCols.indexOf(c) !== -1) {
                            row.push(toNumber(tds.eq(c).attr('data-value')));
                        } else {
                            row.push(tds.eq(c).text().replace(/\s+/g, ' ').trim());
                        }
                    }

                    rows.push(row);
                });

                var data = [[cfg.title], [], cfg.labels.slice()];
                var firstData = data.length;          // 0-based

                rows.forEach(function (r) { data.push(r); });

                var lastData = data.length - 1;       // 0-based
                var totalRow = data.length;

                var totalArr = new Array(ncol).fill('');
                totalArr[cfg.sumCols[0] - 1] = 'TOTAL';
                data.push(totalArr);

                var ws = XLSX.utils.aoa_to_sheet(data);

                // Paksa kolom nominal menjadi angka + format ribuan
                rows.forEach(function (r, i) {
                    cfg.sumCols.forEach(function (c) {
                        ws[XLSX.utils.encode_cell({r: firstData + i, c: c})] =
                            {t: 'n', v: r[c], z: '#,##0'};
                    });
                });

                // Baris total memakai rumus SUM asli Excel
                cfg.sumCols.forEach(function (c) {
                    var sum = 0;
                    rows.forEach(function (r) { sum += r[c]; });

                    var col = XLSX.utils.encode_col(c);
                    var cell = {t: 'n', v: sum, z: '#,##0'};

                    if (rows.length) {
                        cell.f = 'SUM(' + col + (firstData + 1) + ':' + col + (lastData + 1) + ')';
                    }

                    ws[XLSX.utils.encode_cell({r: totalRow, c: c})] = cell;
                });

                ws['!ref'] = XLSX.utils.encode_range({
                    s: {r: 0, c: 0},
                    e: {r: totalRow, c: ncol - 1}
                });

                ws['!cols'] = cfg.labels.map(function (l, i) {
                    return {wch: cfg.sumCols.indexOf(i) !== -1 ? 16 : (i === 0 ? 6 : 20)};
                });

                var wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Transaksi');

                var d = new Date();
                var stamp = d.getFullYear() +
                    String(d.getMonth() + 1).padStart(2, '0') +
                    String(d.getDate()).padStart(2, '0');

                XLSX.writeFile(wb, cfg.fileName + '-' + stamp + '.xlsx');
            });

            return table;
        }
    </script>

    <script>
        $(document).ready(function () {
            initSaleTable({
                id: 'excel',
                title: 'LAPORAN TRANSAKSI AKTIF',
                fileName: 'Transaksi-Aktif',
                qtyCols: [5],
                sumCols: [5, 6, 7, 8],
                labels: ['No','Tanggal','Divisi','Invoice','Customer','Total Item','Uang Masuk','Total Harga','Bayar','Kasir'],
                options: {lengthChange: false}
            });

            initSaleTable({
                id: 'transaction',
                title: 'LAPORAN TRANSAKSI SELESAI',
                fileName: 'Transaksi-Selesai',
                qtyCols: [5],
                sumCols: [5, 6, 7],
                labels: ['No','Tanggal','Divisi','Invoice','Customer','Total Item','Total Harga','Bayar','Kasir'],
                options: {}
            });

        });
    </script>

    <script>
        $(document).ready(function () {
            // Inisialisasi Select2 setelah modal dibuka
            $(document).on('shown.bs.modal', function (e) {
                let modal = $(e.target); // Modal yang sedang ditampilkan
                modal.find('#single-select-field').select2({
                    dropdownParent: modal, // Tetapkan parent dropdown ke modal yang aktif
                    placeholder: '-- Nama Bank --',
                    allowClear: true,
                    theme: 'bootstrap-5'
                });
            });
        });
    </script>
    <script>
        $(document).ready(function () {
            function calculateTotal(id) {
                let nominal_in = parseFloat($(`#nominal_in_value_${id}`).val()) || 0;
                let pay_debts = parseFloat($(`#pay_debts_${id}`).val().replace(/[^0-9]/g, '')) || 0;

                let total = nominal_in + pay_debts;
                $(`#nominal_in_${id}`).val('Rp. ' + total.toLocaleString('id-ID'));
            }

            // GUNAKAN delegated binding agar tetap bekerja saat pindah halaman DataTable
            $(document).on('input', '[id^=pay_debts_]', function () {
                let id = $(this).attr('id').split('_')[2];
                calculateTotal(id);
            });

            // Tetap inisialisasi saat halaman pertama dimuat
            $('[id^=nominal_in_value_]').each(function () {
                let id = $(this).attr('id').split('_')[2];
                calculateTotal(id);
            });
        });
    </script>
    <script>
        $(document).ready(function () {
            $('#submitBtn').click(function (event) {
                // Nonaktifkan tombol dan ubah teksnya
                $(this).prop('bayarbutton', true).text('Memuat...');
            });
        });

        function formatRupiah2(element) {
            let value = element.value.replace(/[^,\d]/g, '');
            let split = value.split(',');
            let sisa = split[0].length % 3;
            let rupiah = split[0].substr(0, sisa);
            let ribuan = split[0].substr(sisa).match(/\d{3}/gi);

            if (ribuan) {
                let separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }

            rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
            element.value = rupiah;

            function toggleValidation() {
                if ($('#lainya').is(':checked')) {
                    // Jika checkbox lainya dicentang:
                    $('#description').prop('required', true); // Description wajib diisi
                    $('#bankField').hide(); // Sembunyikan bank field
                    $('#single-select-field').prop('required', false); // Bank tidak wajib
                    $('#bankError').hide(); // Sembunyikan pesan error bank
                } else {
                    // Jika checkbox lainya tidak dicentang:
                    $('#description').prop('required', false); // Description tidak wajib
                    $('#bankField').show(); // Tampilkan bank field
                    $('#single-select-field').prop('required', true); // Bank wajib diisi
                }
            }

            // Event listener untuk checkbox lainya
            $('#lainya').on('change', function () {
                toggleValidation();
            });

            // Inisialisasi validasi saat halaman dimuat
            toggleValidation();
        }
    </script>
    <script>
        $(document).ready(function () {

            $(document).on('click', '.return-sale', function () {

                const saleId = $(this).data('id');

                Swal.fire({

                    title: 'Retur Full Transaksi?',
                    text: "Semua barang akan dikembalikan ke stok!",
                    icon: 'warning',

                    showCancelButton: true,

                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',

                    confirmButtonText: 'Ya, Retur!',
                    cancelButtonText: 'Batal'

                }).then((result) => {

                    if (result.isConfirmed) {

                        $.ajax({

                            url: '{{ route("manager.sale.return.full", ":id") }}'
                                .replace(':id', saleId),

                            method: 'POST',

                            data: {
                                _token: '{{ csrf_token() }}'
                            },

                            success: function (response) {

                                if (response.success) {

                                    Swal.fire({

                                        icon: 'success',

                                        title: 'Berhasil',

                                        text: response.message,

                                        timer: 2000,

                                        showConfirmButton: false

                                    });

                                    setTimeout(function () {
                                        location.reload();
                                    }, 2000);

                                } else {

                                    Swal.fire(
                                        'Error',
                                        response.message,
                                        'error'
                                    );

                                }

                            },

                            error: function (xhr) {

                                Swal.fire(
                                    'Error',
                                    xhr.responseJSON?.message ?? 'Terjadi kesalahan',
                                    'error'
                                );

                            }

                        });

                    }

                });

            });

        });
    </script>

@endpush


