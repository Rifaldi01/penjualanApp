@extends('layouts.app')
@section('title','Detail Transfer Integrasi')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h3>{{ $transfer->external_request_id }}</h3><p class="text-muted mb-0">{{ $transfer->source_division_code }} → {{ $transfer->destination_division_code }} · {{ ucfirst($transfer->direction) }}</p></div><a href="{{ route('manager.integration-transfers.index') }}" class="btn btn-light">Kembali</a></div>
    <div class="card"><div class="card-body">
        <p>Status: <span class="badge bg-secondary">{{ ucfirst($transfer->status) }}</span></p>
        @if($transfer->notes)<p>{{ $transfer->notes }}</p>@endif
        <div class="table-responsive"><table class="table"><thead><tr><th>Jenis</th><th>Kode / Serial</th><th>Nama</th><th>Kategori</th><th>Qty</th></tr></thead><tbody>
        @foreach($transfer->details as $detail)<tr><td>{{ ucfirst($detail->item_type) }}</td><td>{{ $detail->serial_number ?: $detail->item_code }}</td><td>{{ $detail->item_name }}</td><td>{{ $detail->category_name ?: '—' }}</td><td>{{ $detail->quantity }}</td></tr>@endforeach
        </tbody></table></div>
        <div class="d-flex gap-2 mt-3">
        @if($transfer->status==='pending')
            <form method="POST" action="{{ route('manager.integration-transfers.approve',$transfer) }}">@csrf @method('PATCH')<button class="btn btn-success">Setujui</button></form>
            <form method="POST" action="{{ route('manager.integration-transfers.reject',$transfer) }}">@csrf @method('PATCH')<button class="btn btn-outline-danger">Tolak</button></form>
        @endif
        @if($transfer->direction==='outbound' && $transfer->status==='approved')
            <form method="POST" action="{{ route('manager.integration-transfers.ship',$transfer) }}">@csrf @method('PATCH')<button class="btn btn-primary">Kirim & Kurangi Stok</button></form>
        @endif
        @if($transfer->direction==='inbound' && $transfer->status==='shipped')
            <form method="POST" action="{{ route('manager.integration-transfers.receive',$transfer) }}">@csrf @method('PATCH')<button class="btn btn-primary">Terima & Tambah Stok</button></form>
        @endif
        </div>
    </div></div>
</div>
@endsection
