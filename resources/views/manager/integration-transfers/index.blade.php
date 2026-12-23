@extends('layouts.app')
@section('title','Transfer Integrasi')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h3 class="mb-1">Transfer AdhijasaRental</h3><p class="text-muted mb-0">Permintaan transfer accessories dan item antar sistem.</p></div><a href="{{ route('manager.integration-transfers.create') }}" class="btn btn-primary">Buat Transfer ke Adhijasa</a></div>
    <div class="card"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Request ID</th><th>Arah</th><th>Asal</th><th>Tujuan</th><th>Status</th><th>Tanggal</th><th></th></tr></thead><tbody>
    @forelse($transfers as $transfer)<tr><td>{{ $transfer->external_request_id }}</td><td>{{ ucfirst($transfer->direction) }}</td><td>{{ $transfer->source_division_code }}</td><td>{{ $transfer->destination_division_code }}</td><td><span class="badge bg-secondary">{{ ucfirst($transfer->status) }}</span></td><td>{{ $transfer->created_at->format('d/m/Y H:i') }}</td><td><a class="btn btn-sm btn-primary" href="{{ route('manager.integration-transfers.show',$transfer) }}">Detail</a></td></tr>@empty<tr><td colspan="7" class="text-center p-4">Belum ada transfer integrasi.</td></tr>@endforelse
    </tbody></table></div><div class="card-body">{{ $transfers->links() }}</div></div>
</div>
@endsection
