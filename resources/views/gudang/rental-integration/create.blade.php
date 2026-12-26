@extends('layouts.master')
@section('title', 'Permintaan ke RentalAdhijasa')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h3>Buat Permintaan ke RentalAdhijasa</h3><p class="text-muted mb-0">Permintaan akan dikirim ke Rental berdasarkan UUID mapping.</p></div><a href="{{ route('gudang.rental-integration.index') }}" class="btn btn-light">Kembali</a></div>
    <form method="POST" action="{{ route('gudang.rental-integration.store') }}">@csrf
        <div class="card mb-3"><div class="card-body">
            <div class="mb-3"><label class="form-label">Referensi</label><input name="reference" class="form-control" value="{{ old('reference') }}"></div>
            <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea></div>
        </div></div>
        <div class="card mb-3"><div class="card-header">Accessories</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Nama</th><th>Stok lokal</th><th>Qty diminta</th></tr></thead><tbody>
        @forelse($accessoryMappings as $mapping)<tr><td>{{ $mapping->accessory?->name }} <small class="text-muted d-block">UUID: {{ $mapping->integration_uuid }}</small></td><td>{{ $mapping->accessory?->stok }}</td><td><input type="hidden" name="accessories[{{ $loop->index }}][mapping_id]" value="{{ $mapping->id }}"><input type="number" name="accessories[{{ $loop->index }}][quantity]" class="form-control" min="0" value="0" style="max-width:120px"></td></tr>@empty<tr><td colspan="3">Mapping Accessories belum tersedia.</td></tr>@endforelse
        </tbody></table></div></div>
        <div class="card mb-3"><div class="card-header">Item</div><div class="card-body">
        @forelse($itemMappings as $mapping)<div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="items[]" value="{{ $mapping->id }}" id="item-map-{{ $mapping->id }}"><label class="form-check-label" for="item-map-{{ $mapping->id }}">{{ $mapping->item?->name }} — {{ $mapping->serial_number }} <small class="text-muted">({{ $mapping->integration_uuid }})</small></label></div>@empty<p class="mb-0">Mapping Item belum tersedia.</p>@endforelse
        </div></div>
        <div class="text-end"><button class="btn btn-primary">Kirim Permintaan ke Rental</button></div>
    </form>
</div>
@endsection
