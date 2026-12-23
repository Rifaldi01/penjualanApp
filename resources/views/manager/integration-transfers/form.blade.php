@extends('layouts.app')
@section('title','Buat Transfer ke AdhijasaRental')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h3>Buat Transfer ke AdhijasaRental</h3><p class="text-muted mb-0">Pilih stok dari divisi PenjualanApp untuk dikirim ke divisi AdhijasaRental.</p></div><a href="{{ route('manager.integration-transfers.index') }}" class="btn btn-light">Kembali</a></div>
    <div class="card"><div class="card-body"><form method="POST" action="{{ route('manager.integration-transfers.store') }}">@csrf
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Divisi asal PenjualanApp *</label><select name="source_division_id" class="form-select" required><option value="">Pilih divisi</option>@foreach($divisions as $division)<option value="{{ $division->id }}">{{ $division->name }} ({{ $division->kode }})</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Kode divisi tujuan Adhijasa *</label><input name="destination_division_code" class="form-control" required placeholder="Kode divisi yang sama di AdhijasaRental"></div>
            <div class="col-12"><label class="form-label">Item / nomor seri</label><div class="row g-2">@foreach($items as $item)<div class="col-md-6"><label class="border rounded p-2 d-flex gap-2"><input type="checkbox" name="items[]" value="{{ $item->no_seri }}"><span><strong>{{ $item->name }}</strong><small class="d-block text-muted">{{ $item->no_seri }} · {{ $item->divisi?->kode }}</small></span></label></div>@endforeach</div></div>
            <div class="col-12"><label class="form-label">Accessories</label><div class="table-responsive"><table class="table"><thead><tr><th>Nama</th><th>Kode</th><th>Divisi</th><th>Stok</th><th>Qty</th></tr></thead><tbody>@foreach($accessories as $accessory)<tr><td>{{ $accessory->name }}</td><td>{{ $accessory->code_acces }}</td><td>{{ $accessory->divisi?->kode }}</td><td>{{ $accessory->stok }}</td><td><input type="hidden" name="accessories[{{ $loop->index }}][code]" value="{{ $accessory->code_acces }}"><input type="number" name="accessories[{{ $loop->index }}][quantity]" min="0" max="{{ $accessory->stok }}" value="0" class="form-control form-control-sm" style="max-width:120px"></td></tr>@endforeach</tbody></table></div></div>
            <div class="col-12"><label class="form-label">Catatan</label><textarea name="notes" class="form-control"></textarea></div>
        </div><div class="text-end mt-3"><button class="btn btn-primary">Buat Permintaan Transfer</button></div>
    </form></div></div>
</div>
@endsection
