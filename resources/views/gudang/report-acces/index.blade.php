@extends('layouts.master')
@section('title', 'DAFTAR AKSESORIS KELUAR')
@section('content')
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table id="example" class="table table-striped table-bordered" style="width:100%">
                    <thead>
                    <tr>
                        <th width="4%">No</th>
                        <th>Tanggal Invoice</th>
                        <th>No Invoice</th>
                        <th>Kode produk</th>
                        <th>Name</th>
                        <th>Harga</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                        <th>Customer</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($report as $key => $data)
                        <tr>
                            <td>{{$key +1}}</td>
                            <td>{{ $data->sale ? tanggal($data->sale->created_at) : '-' }}</td>
                            <td>{{$data->sale->invoice ?? 'null'}}</td>
                            <td>{{$data->accessories->code_acces}}</td>
                            <td>{{$data->accessories->name}}</td>
                            <td>{{formatRupiah($data->accessories->price)}}</td>
                            <td>{{$data->qty}}</td>
                            <td>{{formatRupiah($data->subtotal)}}</td>
                            <td>{{$data->sale->customer->name ?? 'null'}}</td>
                        </tr>
                    @endforeach

                    @foreach ($rentalOutgoingLines as $key => $line)
                        <tr>
                            <td>{{ $report->count() + $key + 1 }}</td>
                            <td>{{ tanggal($line->transfer?->shipped_at ?? $line->created_at) }}</td>
                            <td>{{ $line->transfer?->reference ?: $line->transfer?->transfer_uuid }}</td>
                            <td>{{ $line->accessory?->code_acces ?? '-' }}</td>
                            <td>{{ $line->name }}</td>
                            <td>{{ formatRupiah($line->accessory?->price ?? 0) }}</td>
                            <td>{{ $line->quantity }}</td>
                            <td>{{ formatRupiah(($line->accessory?->price ?? 0) * $line->quantity) }}</td>
                            <td>RentalAdhijasa</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('head')

@endpush
@push('js')

@endpush
