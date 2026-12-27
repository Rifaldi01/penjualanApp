@extends('layouts.master')
@section('title', 'Mapping RentalAdhijasa')
@section('content')
<div class="container-fluid">
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h3>Mapping Accessories RentalAdhijasa</h3><p class="text-muted mb-0">Accessories membutuhkan mapping antar aplikasi. Item tidak dimapping; katalog Item ditampilkan langsung berdasarkan nomor seri.</p></div><a href="{{ route('gudang.rental-integration.index') }}" class="btn btn-light">Kembali</a></div>
    <div class="row"><div class="col-lg-7"><div class="card"><div class="card-header">Mapping Accessories</div><div class="card-body">
        <form method="POST" action="{{ route('gudang.rental-integration.mapping.accessory') }}">@csrf
            <div class="mb-3"><label class="form-label">Accessories PenjualanApp</label><select name="accessories_id" class="form-select" required><option value="">Pilih Accessories</option>@foreach($accessories as $item)<option value="{{ $item->id }}">{{ $item->name }} — {{ $item->code_acces }} (ID: {{ $item->id }}, Stok {{ $item->stok }})</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label">ID Accessories RentalAdhijasa</label><input type="number" min="1" name="remote_accessories_id" value="{{ old('remote_accessories_id') }}" class="form-control" required></div>
            <button class="btn btn-primary">Simpan Mapping</button>
        </form><hr>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Accessories</th><th>UUID</th><th></th></tr></thead><tbody>
        @forelse($accessoryMappings as $mapping)<tr><td>{{ $mapping->accessory?->name }}</td><td><code>{{ $mapping->integration_uuid }}</code></td><td><form method="POST" action="{{ route('gudang.rental-integration.mapping.accessory.destroy',$mapping) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>@empty<tr><td colspan="3">Belum ada mapping.</td></tr>@endforelse
        </tbody></table></div>
    </div></div></div>
</div>
@endsection
