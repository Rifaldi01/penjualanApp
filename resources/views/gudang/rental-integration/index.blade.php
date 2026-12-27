@extends('layouts.master')
@section('title', 'Integrasi RentalAdhijasa')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h3 class="mb-1">Integrasi RentalAdhijasa</h3><p class="text-muted mb-0">Permintaan Accessories dan Item lintas aplikasi.</p></div>
        <div class="d-flex gap-2">
            <a href="{{ route('gudang.rental-integration.mappings') }}" class="btn btn-outline-secondary">Mapping Barang</a>
            <a href="{{ route('gudang.rental-integration.create') }}" class="btn btn-primary">Buat Permintaan ke Rental</a>
        </div>
    </div>
    <div class="card"><div class="table-responsive"><table id="rentalIntegrationTable" class="table table-hover table-striped align-middle w-100 mb-0">
        <thead><tr><th>UUID Transfer</th><th>Arah</th><th>Barang</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($transfers as $transfer)
            <tr>
                <td><code>{{ $transfer->transfer_uuid }}</code><br><small>{{ $transfer->reference ?: 'Tanpa referensi' }}</small></td>
                <td>{{ $transfer->direction === 'incoming' ? 'Dari Rental' : 'Ke Rental' }}</td>
                <td><ul class="mb-0 ps-3">@foreach($transfer->lines as $line)<li>{{ $line->name }} — {{ $line->item_type === 'item' ? $line->serial_number : 'Qty '.$line->quantity }}</li>@endforeach</ul></td>
                <td><span class="badge bg-secondary">{{ ucfirst(str_replace('_',' ',$transfer->status)) }}</span>
                    @if((data_get($transfer->metadata,'sync_error') || data_get($transfer->metadata,'status_sync_error')))<div class="text-danger small">{{ data_get($transfer->metadata,'sync_error') }}</div>@endif
                    @if(data_get($transfer->metadata,'status_sync_error'))<div class="text-danger small">{{ data_get($transfer->metadata,'status_sync_error') }}</div>@endif
                </td>
                <td><span data-order="{{ $transfer->created_at?->timestamp }}">{{ $transfer->created_at?->format('d/m/Y H:i') }}</span></td>
                <td><div class="d-flex flex-wrap gap-1">
                    @if($transfer->direction === 'outgoing' && in_array($transfer->status, ['pending', 'sync_pending']) && data_get($transfer->metadata,'sync_error'))
                        <form method="POST" action="{{ route('gudang.rental-integration.retry',$transfer) }}">@csrf<button class="btn btn-sm btn-outline-primary">Coba Sinkronkan Ulang</button></form>
                    @endif
                    @if($transfer->direction === 'incoming' && $transfer->status === 'return_requested')
                        <form method="POST" action="{{ route('gudang.rental-integration.confirm-return',$transfer) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-success" onclick="return confirm('Konfirmasi barang retur dari Rental sudah diterima dan sesuai?')">Konfirmasi Retur</button></form>
                    @endif
                    @if($transfer->direction === 'incoming' && $transfer->status === 'pending')
                        <form method="POST" action="{{ route('gudang.rental-integration.approve',$transfer) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-success">Setujui</button></form>
                        <form method="POST" action="{{ route('gudang.rental-integration.reject',$transfer) }}">@csrf @method('PATCH')<input type="hidden" name="reason" value="Ditolak oleh Gudang"><button class="btn btn-sm btn-outline-danger">Tolak</button></form>
                    @endif
                    @if($transfer->direction === 'outgoing' && $transfer->status === 'shipped')
                        <form method="POST" action="{{ route('gudang.rental-integration.receive',$transfer) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-success">Konfirmasi Terima</button></form>
                    @endif
                    @if($transfer->direction === 'outgoing' && $transfer->status === 'received' && !data_get($transfer->metadata,'status_sync_error'))
                        <form method="POST" action="{{ route('gudang.rental-integration.return',$transfer) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger" onclick="return confirm('Ajukan retur ke RentalAdhijasa? Stok baru berubah setelah dikonfirmasi Rental.')">Ajukan Retur ke Rental</button></form>
                    @elseif($transfer->direction === 'outgoing' && $transfer->status === 'return_requested')
                        <span class="text-warning">Menunggu konfirmasi retur Rental</span>
                    @elseif($transfer->direction === 'outgoing' && $transfer->status === 'return_accepted')
                        <span class="text-success">Retur dikonfirmasi kedua pihak</span>
                    @endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center py-4">Belum ada transfer integrasi.</td></tr>
        @endforelse
        </tbody>
    </table></div><div class="card-body"></div></div>
</div>

@push('js')
<script>
$(function () {
    var selector = '#rentalIntegrationTable';
    if ($.fn.DataTable && !$.fn.DataTable.isDataTable(selector)) {
        $(selector).DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            order: [[4, 'desc']],
            autoWidth: false,
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                zeroRecords: 'Data tidak ditemukan',
                emptyTable: 'Belum ada transfer integrasi.',
                paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
            },
            columnDefs: [{ targets: 5, orderable: false, searchable: false }]
        });
    }
});
</script>
@endpush
@endsection
