@extends('layouts.master')
@section('title', $direction === 'incoming' ? 'Permintaan dari Aplikasi Lain' : 'Permintaan ke Aplikasi Lain')
@section('content')
@php
    $isIncoming = $direction === 'incoming';
    $pageTitle = $isIncoming ? 'Permintaan Barang dari Aplikasi Lain' : 'Permintaan Barang ke Aplikasi Lain';
    $pageDescription = $isIncoming
        ? 'Kelola permintaan barang yang dikirim oleh RentalAdhijasa ke divisi PenjualanApp.'
        : 'Pantau permintaan barang yang diajukan PenjualanApp kepada RentalAdhijasa.';
    $pendingCount = $transfers->where('status', 'pending')->count();
    $shippedCount = $transfers->where('status', 'shipped')->count();
    $returnCount = $transfers->whereIn('status', ['return_requested', 'return_accepted'])->count();
    $statusLabels = [
        'sync_pending' => 'Menunggu Sinkronisasi',
        'pending' => 'Menunggu Persetujuan',
        'shipped' => 'Dikirim',
        'received' => 'Diterima',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
        'return_requested' => 'Menunggu Konfirmasi Retur',
        'return_accepted' => 'Retur Diterima',
        'returned' => 'Dikembalikan',
    ];
    $statusClasses = [
        'sync_pending' => 'status-muted',
        'pending' => 'status-warning',
        'shipped' => 'status-info',
        'received' => 'status-success',
        'rejected' => 'status-danger',
        'cancelled' => 'status-muted',
        'return_requested' => 'status-warning',
        'return_accepted' => 'status-success',
        'returned' => 'status-muted',
    ];
@endphp

@push('head')
<style>
    .rental-integration-page { --ri-ink:#17243a; --ri-muted:#718096; --ri-line:#e8edf4; color:var(--ri-ink); }
    .ri-hero { background:linear-gradient(120deg,#101d3f 0%,#1d3766 65%,#294c79 100%); border-radius:18px; padding:26px 28px; color:#fff; position:relative; overflow:hidden; box-shadow:0 12px 28px rgba(17,35,69,.13); }
    .ri-hero:after { content:""; position:absolute; width:230px; height:230px; border:1px solid rgba(255,255,255,.10); border-radius:50%; right:8%; top:-135px; box-shadow:0 0 0 28px rgba(255,255,255,.035),0 0 0 58px rgba(255,255,255,.025); pointer-events:none; }
    .ri-hero-content { position:relative; z-index:1; }
    .ri-eyebrow { color:#b9c9e2; text-transform:uppercase; letter-spacing:.12em; font-size:.68rem; font-weight:700; }
    .ri-hero h3 { color:#fff; font-weight:750; letter-spacing:-.025em; margin:.45rem 0 .35rem; }
    .ri-hero p { color:#d3deed; margin:0; max-width:620px; font-size:.92rem; }
    .ri-btn-light { background:#fff; border:1px solid #fff; color:#1a2c4c; font-weight:650; border-radius:9px; padding:.65rem 1rem; }
    .ri-btn-outline { background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.38); color:#fff; font-weight:600; border-radius:9px; padding:.65rem 1rem; }
    .ri-btn-outline:hover,.ri-btn-light:hover { background:#eef3fa; border-color:#eef3fa; color:#172b4d; }
    .ri-stat { background:#fff; border:1px solid var(--ri-line); border-radius:14px; padding:17px 19px; height:100%; box-shadow:0 3px 12px rgba(25,42,70,.035); }
    .ri-stat-label { color:var(--ri-muted); font-size:.78rem; font-weight:600; }
    .ri-stat-value { font-size:1.65rem; line-height:1.25; font-weight:750; color:var(--ri-ink); margin-top:5px; }
    .ri-stat-note { color:#8a97a9; font-size:.72rem; margin-top:3px; }
    .ri-stat-mark { width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1rem;font-weight:800; }
    .ri-mark-warning { background:#fff5df;color:#a66a00; } .ri-mark-info { background:#e8f3ff;color:#2767a8; } .ri-mark-success { background:#e7f7ef;color:#218354; }
    .ri-table-card { border:1px solid var(--ri-line); border-radius:15px; overflow:hidden; box-shadow:0 5px 20px rgba(25,42,70,.045); background:#fff; }
    .ri-table-head { padding:19px 22px; border-bottom:1px solid var(--ri-line); display:flex;justify-content:space-between;align-items:center;gap:12px; }
    .ri-table-head h5 { margin:0;font-weight:750;color:var(--ri-ink);font-size:1rem; }
    .ri-table-head p { margin:4px 0 0;color:var(--ri-muted);font-size:.78rem; }
    #rentalIntegrationTable { margin:0!important; border-color:var(--ri-line); }
    #rentalIntegrationTable thead th { background:#f7f9fc;color:#69788e;text-transform:uppercase;letter-spacing:.055em;font-size:.68rem;font-weight:750;border-bottom:1px solid var(--ri-line);padding:13px 14px;white-space:nowrap; }
    #rentalIntegrationTable tbody td { padding:14px;vertical-align:middle;border-color:#edf1f6;color:#34445b;font-size:.82rem; }
    #rentalIntegrationTable tbody tr:hover { background:#fafcff; }
    .ri-transfer-id { color:#233b61;font-size:.76rem;font-weight:700;overflow-wrap:anywhere; }
    .ri-reference { display:inline-block;margin-top:5px;color:#8a97a9;font-size:.72rem; }
    .ri-direction { display:inline-flex;padding:5px 9px;border-radius:7px;font-size:.72rem;font-weight:700;white-space:nowrap; }
    .ri-direction-in { background:#edf5ff;color:#2b639c; } .ri-direction-out { background:#f1efff;color:#6252a0; }
    .ri-item-list { list-style:none;padding:0;margin:0;display:grid;gap:5px;min-width:150px; }
    .ri-item-list li { display:flex;align-items:flex-start;gap:7px;color:#3b4c63; }
    .ri-item-dot { width:6px;height:6px;border-radius:50%;background:#91a6c2;flex:0 0 6px;margin-top:6px; }
    .ri-item-meta { color:#8492a6;font-size:.7rem;display:block;margin-top:2px; }
    .ri-status { display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:6px 9px;font-size:.7rem;font-weight:750;white-space:nowrap; }
    .ri-status:before { content:"";width:6px;height:6px;border-radius:50%;background:currentColor; }
    .status-muted { background:#f0f2f5;color:#697586; } .status-warning { background:#fff5df;color:#986300; } .status-info { background:#e8f3ff;color:#2767a8; } .status-success { background:#e7f7ef;color:#218354; } .status-danger { background:#fff0f0;color:#bb4141; }
    .ri-actions { display:flex;flex-wrap:wrap;gap:6px;min-width:145px; }
    .ri-actions .btn { border-radius:7px;font-size:.7rem;font-weight:650;padding:6px 9px; }
    .ri-date { white-space:nowrap;color:#63738a;font-size:.77rem; }
    .ri-error { color:#b54747;font-size:.7rem;margin-top:5px;max-width:190px; }
    .ri-table-wrap { padding:0 18px 14px; }
    .rental-integration-page .dataTables_wrapper { padding:15px 18px 0; }
    .rental-integration-page .dataTables_wrapper .dataTables_filter input,
    .rental-integration-page .dataTables_wrapper .dataTables_length select { border:1px solid #dce3ed;border-radius:8px;padding:6px 10px;outline:none; }
    .rental-integration-page .dataTables_wrapper .dataTables_filter input:focus { border-color:#6e8dbb;box-shadow:0 0 0 3px rgba(61,105,164,.10); }
    .rental-integration-page .dataTables_info { color:#8290a3!important;font-size:.75rem;padding-top:14px!important; }
    .rental-integration-page .pagination .page-link { border-radius:7px!important;margin:0 2px;color:#37577f;border-color:#e3e9f1; }
    .rental-integration-page .pagination .active .page-link { background:#203d68;border-color:#203d68; }
    .rental-integration-page .select2-container--bootstrap-5 .select2-selection { border-radius:8px;min-height:38px; }
    @media(max-width:767px){ .ri-hero{padding:21px;border-radius:14px}.ri-hero-actions{margin-top:18px}.ri-table-head{align-items:flex-start;flex-direction:column}.ri-table-wrap{padding:0 10px 10px}.rental-integration-page .dataTables_wrapper{padding:12px 10px 0} }
</style>
@endpush

<div class="container-fluid rental-integration-page">
    <section class="ri-hero mb-4">
        <div class="ri-hero-content d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="ri-eyebrow">Manajemen Persediaan · Integrasi Antar Aplikasi</div>
                <h3>{{ $pageTitle }}</h3>
                <p>{{ $pageDescription }}</p>
            </div>
            <div class="ri-hero-actions d-flex flex-wrap gap-2">
                <a href="{{ route('gudang.rental-integration.mappings') }}" class="btn ri-btn-outline">Mapping Barang</a>
                @if(!$isIncoming)<a href="{{ route('gudang.rental-integration.create') }}" class="btn ri-btn-light">+ Buat Permintaan</a>@endif
            </div>
        </div>
    </section>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('gudang.rental-integration.incoming') }}" class="btn {{ $isIncoming ? 'btn-primary' : 'btn-outline-primary' }}">Permintaan dari Aplikasi Lain</a>
        <a href="{{ route('gudang.rental-integration.outgoing') }}" class="btn {{ !$isIncoming ? 'btn-primary' : 'btn-outline-primary' }}">Permintaan ke Aplikasi Lain</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4"><div class="ri-stat"><div class="d-flex justify-content-between align-items-start"><div><div class="ri-stat-label">Menunggu Persetujuan</div><div class="ri-stat-value">{{ number_format($pendingCount) }}</div><div class="ri-stat-note">{{ $isIncoming ? 'Permintaan masuk dari RentalAdhijasa' : 'Permintaan yang dibuat PenjualanApp' }}</div></div><div class="ri-stat-mark ri-mark-warning">!</div></div></div></div>
        <div class="col-12 col-md-4"><div class="ri-stat"><div class="d-flex justify-content-between align-items-start"><div><div class="ri-stat-label">Menunggu Diterima</div><div class="ri-stat-value">{{ number_format($shippedCount) }}</div><div class="ri-stat-note">{{ $isIncoming ? 'Barang yang sudah dikirim dari Rental' : 'Barang yang sudah dikirim Rental' }}</div></div><div class="ri-stat-mark ri-mark-info">↗</div></div></div></div>
        <div class="col-12 col-md-4"><div class="ri-stat"><div class="d-flex justify-content-between align-items-start"><div><div class="ri-stat-label">Proses Retur</div><div class="ri-stat-value">{{ number_format($returnCount) }}</div><div class="ri-stat-note">Menunggu konfirmasi kedua pihak</div></div><div class="ri-stat-mark ri-mark-success">↩</div></div></div></div>
    </div>

    <section class="ri-table-card">
        <div class="ri-table-head">
            <div><h5>Daftar Transfer</h5><p>{{ $isIncoming ? 'Daftar permintaan yang berasal dari aplikasi lain dan perlu ditangani Gudang PenjualanApp.' : 'Daftar permintaan yang dibuat PenjualanApp dan proses lanjutannya di aplikasi tujuan.' }}</p></div>
            <span class="text-muted small">{{ number_format($transfers->count()) }} transaksi</span>
        </div>
        <div class="ri-table-wrap table-responsive">
            <table id="rentalIntegrationTable" class="table table-hover align-middle w-100 mb-0">
                <thead><tr><th>Transfer</th><th>Arah</th><th>Barang</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                <tbody>
                @foreach($transfers as $transfer)
                    @php
                        $status = $transfer->status;
                        $statusLabel = $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status));
                        $statusClass = $statusClasses[$status] ?? 'status-muted';
                    @endphp
                    <tr>
                        <td>
                            <div class="ri-transfer-id">{{ $transfer->transfer_uuid }}</div>
                            <span class="ri-reference">{{ $transfer->reference ?: 'Tanpa referensi' }}</span>
                        </td>
                        <td><span class="ri-direction {{ $transfer->direction === 'incoming' ? 'ri-direction-in' : 'ri-direction-out' }}">{{ $transfer->direction === 'incoming' ? 'Dari RentalAdhijasa' : 'Ke RentalAdhijasa' }}</span></td>
                        <td>
                            <ul class="ri-item-list">
                                @foreach($transfer->lines as $line)
                                    <li><span class="ri-item-dot"></span><span>{{ $line->name }}<span class="ri-item-meta">{{ $line->item_type === 'item' ? 'Item · SN '.$line->serial_number : 'Accessories · Qty '.$line->quantity }}</span></span></li>
                                @endforeach
                            </ul>
                        </td>
                        <td>
                            <span class="ri-status {{ $statusClass }}">{{ $statusLabel }}</span>
                            @if(data_get($transfer->metadata,'sync_error') || data_get($transfer->metadata,'status_sync_error'))
                                <div class="ri-error">{{ data_get($transfer->metadata,'sync_error') ?: data_get($transfer->metadata,'status_sync_error') }}</div>
                            @endif
                        </td>
                        <td><span class="ri-date" data-order="{{ $transfer->created_at?->timestamp }}">{{ $transfer->created_at?->format('d/m/Y H:i') }}</span></td>
                        <td><div class="ri-actions">
                            @if($transfer->direction === 'outgoing' && in_array($transfer->status, ['pending', 'sync_pending']) && data_get($transfer->metadata,'sync_error'))
                                <form method="POST" action="{{ route('gudang.rental-integration.retry',$transfer) }}">@csrf<button class="btn btn-sm btn-outline-primary">Coba Sinkronkan</button></form>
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
                                <form method="POST" action="{{ route('gudang.rental-integration.return',$transfer) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger" onclick="return confirm('Ajukan retur ke RentalAdhijasa? Stok baru berubah setelah dikonfirmasi Rental.')">Ajukan Retur</button></form>
                            @elseif($transfer->direction === 'outgoing' && $transfer->status === 'return_requested')
                                <span class="text-warning small">Menunggu konfirmasi Rental</span>
                            @elseif($transfer->direction === 'outgoing' && $transfer->status === 'return_accepted')
                                <span class="text-success small">Retur dikonfirmasi</span>
                            @endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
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
            scrollX: true,
            language: {
                search: 'Cari transaksi:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ transaksi',
                infoEmpty: 'Tidak ada transaksi',
                zeroRecords: 'Transaksi tidak ditemukan',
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
