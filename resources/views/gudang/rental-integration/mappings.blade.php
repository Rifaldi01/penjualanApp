@extends('layouts.master')
@section('title', 'Mapping RentalAdhijasa')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h3>Mapping Barang RentalAdhijasa</h3><p class="text-muted mb-0">Gunakan UUID yang sama pada kedua aplikasi. Salin UUID dari salah satu aplikasi ke aplikasi lainnya.</p></div><a href="{{ route('gudang.rental-integration.index') }}" class="btn btn-light">Kembali</a></div>
    <div class="row g-3">
        <div class="col-lg-6"><div class="card"><div class="card-header">Mapping Accessories</div><div class="card-body">
            <form method="POST" action="{{ route('gudang.rental-integration.mapping.accessory') }}">@csrf
                <div class="mb-3"><label class="form-label">Accessories PenjualanApp</label><select name="accessories_id" id="mapping-accessory-id" class="form-select" required><option value="">Pilih Accessories</option>@foreach($accessories as $item)<option value="{{ $item->id }}" data-id="{{ $item->id }}">{{ $item->name }} — {{ $item->code_acces }} (ID: {{ $item->id }}, Stok {{ $item->stok }})</option>@endforeach</select><small class="text-primary d-block mt-1">ID Accessories PenjualanApp terpilih: <strong id="selected-accessory-id">-</strong></small></div>
                <div class="mb-3"><label class="form-label">Integration UUID (harus sama dengan Rental)</label><input name="integration_uuid" class="form-control" required placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"></div>
                <button class="btn btn-primary">Simpan Mapping</button>
            </form>
            <hr><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Accessories</th><th>UUID</th><th></th></tr></thead><tbody>
            @forelse($accessoryMappings as $mapping)<tr><td>{{ $mapping->accessory?->name }}</td><td><code>{{ $mapping->integration_uuid }}</code></td><td><form method="POST" action="{{ route('gudang.rental-integration.mapping.accessory.destroy',$mapping) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>@empty<tr><td colspan="3">Belum ada mapping.</td></tr>@endforelse
            </tbody></table></div>
        </div></div></div>
        <div class="col-lg-6"><div class="card"><div class="card-header">Mapping Item (Serial)</div><div class="card-body">
            <form method="POST" action="{{ route('gudang.rental-integration.mapping.item') }}">@csrf
                <div class="mb-3"><label class="form-label">Item PenjualanApp</label><select name="item_id" id="mapping-item-id" class="form-select" required><option value="">Pilih Item</option>@foreach($items as $item)<option value="{{ $item->id }}" data-id="{{ $item->id }}">{{ $item->name }} — {{ $item->no_seri }} (ID: {{ $item->id }})</option>@endforeach</select><small class="text-primary d-block mt-1">ID Item PenjualanApp terpilih: <strong id="selected-item-id">-</strong></small></div>
                <div class="mb-3"><label class="form-label">Integration UUID (harus sama dengan Rental)</label><input name="integration_uuid" class="form-control" required placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"></div>
                <button class="btn btn-primary">Simpan Mapping</button>
            </form>
            <hr><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Item</th><th>Serial</th><th>UUID</th><th></th></tr></thead><tbody>
            @forelse($itemMappings as $mapping)<tr><td>{{ $mapping->item?->name }}</td><td>{{ $mapping->serial_number }}</td><td><code>{{ $mapping->integration_uuid }}</code></td><td><form method="POST" action="{{ route('gudang.rental-integration.mapping.item.destroy',$mapping) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>@empty<tr><td colspan="4">Belum ada mapping.</td></tr>@endforelse
            </tbody></table></div>
        </div></div></div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    [
        ['mapping-accessory-id', 'selected-accessory-id'],
        ['mapping-item-id', 'selected-item-id']
    ].forEach(function ([selectId, outputId]) {
        const select = document.getElementById(selectId);
        const output = document.getElementById(outputId);
        if (!select || !output) return;
        const updateId = () => output.textContent = select.value || '-';
        select.addEventListener('change', updateId);
        updateId();
    });
});
</script>
@endsection
