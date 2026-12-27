@extends('layouts.master')
@section('title', 'Mapping RentalAdhijasa')
@section('content')
<div class="container-fluid">
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h3>Mapping Accessories RentalAdhijasa</h3><p class="text-muted mb-0">Pilih barang berdasarkan nama dan kode. ID antar-aplikasi diisi otomatis oleh sistem.</p></div><a href="{{ route('gudang.rental-integration.index') }}" class="btn btn-light">Kembali</a></div>
    @if($catalogError)<div class="alert alert-warning">{{ $catalogError }}</div>@endif
    <div class="row"><div class="col-lg-8"><div class="card"><div class="card-header">Hubungkan Accessories</div><div class="card-body">
        <form method="POST" action="{{ route('gudang.rental-integration.mapping.accessory') }}">@csrf
            <div class="mb-3"><label class="form-label">Accessories PenjualanApp</label><select name="accessories_id" class="form-select select2" data-placeholder="Cari nama atau kode Accessories PenjualanApp" required><option value="">Cari Accessories PenjualanApp</option>@foreach($accessories as $item)<option value="{{ $item->id }}" @selected(old('accessories_id') == $item->id)>{{ $item->name }} — {{ $item->code_acces }}</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label">Pasangan Accessories RentalAdhijasa</label><select name="remote_accessories_id" class="form-select select2" data-placeholder="Cari nama Accessories RentalAdhijasa" required><option value="">Cari Accessories RentalAdhijasa</option>@foreach($remoteAccessories as $item)<option value="{{ $item['remote_item_id'] }}" @selected(old('remote_accessories_id') == $item['remote_item_id'])>{{ $item['name'] }}@if(!empty($item['code'])) — {{ $item['code'] }}@endif</option>@endforeach</select></div>
            <div class="alert alert-info py-2 small">Sistem menyarankan pasangan berdasarkan kemiripan nama/kode. Pastikan kedua barang memang sama sebelum menyimpan. Stok tidak berubah saat mapping.</div>
            <button class="btn btn-primary" {{ empty($remoteAccessories) ? 'disabled' : '' }}>Konfirmasi Mapping</button>
        </form><hr>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Accessories PenjualanApp</th><th>UUID Integrasi</th><th></th></tr></thead><tbody>
        @forelse($accessoryMappings as $mapping)<tr><td>{{ $mapping->accessory?->name }}</td><td><code>{{ $mapping->integration_uuid }}</code></td><td><form method="POST" action="{{ route('gudang.rental-integration.mapping.accessory.destroy',$mapping) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>@empty<tr><td colspan="3" class="text-center text-muted">Belum ada mapping.</td></tr>@endforelse
        </tbody></table></div>
    </div></div></div>
</div>
@endsection
