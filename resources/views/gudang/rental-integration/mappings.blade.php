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
            <div class="mb-3"><label class="form-label">Accessories PenjualanApp</label><select name="accessories_id" id="mapping-local-accessory" class="form-select select2" data-placeholder="Cari nama atau kode Accessories PenjualanApp" required><option value="">Cari Accessories PenjualanApp</option>@foreach($accessories as $item)<option value="{{ $item->id }}" @selected(old('accessories_id') == $item->id)>{{ $item->name }} — {{ $item->code_acces }}</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label">Aplikasi Tujuan</label><select id="mapping-target-app" class="form-select" required><option value="">Pilih aplikasi tujuan</option><option value="rentaladhijasa">RentalAdhijasa</option></select></div>
            <div class="mb-3" id="mapping-remote-wrap" style="display:none"><label class="form-label">Pasangan Accessories RentalAdhijasa</label><select name="remote_accessories_id" id="mapping-remote-accessory" class="form-select select2" data-placeholder="Cari nama Accessories RentalAdhijasa" required><option value="">Cari Accessories RentalAdhijasa</option>@foreach($remoteAccessories as $item)<option value="{{ $item['remote_item_id'] }}" @selected(old('remote_accessories_id') == $item['remote_item_id'])>{{ $item['name'] }}@if(!empty($item['code'])) — {{ $item['code'] }}@endif</option>@endforeach</select></div>
            <div class="alert alert-info py-2 small">Sistem akan menyarankan pasangan berdasarkan kemiripan nama/kode. Pastikan kedua barang memang sama sebelum menyimpan. Stok tidak berubah saat mapping.</div>
            <div id="mapping-suggestion" class="small text-primary mb-3" aria-live="polite"></div>
            <button class="btn btn-primary" {{ empty($remoteAccessories) ? 'disabled' : '' }}>Konfirmasi Mapping</button>
        </form><hr>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Accessories PenjualanApp</th><th>UUID Integrasi</th><th></th></tr></thead><tbody>
        @forelse($accessoryMappings as $mapping)<tr><td>{{ $mapping->accessory?->name }}</td><td><code>{{ $mapping->integration_uuid }}</code></td><td><form method="POST" action="{{ route('gudang.rental-integration.mapping.accessory.destroy',$mapping) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>@empty<tr><td colspan="3" class="text-center text-muted">Belum ada mapping.</td></tr>@endforelse
        </tbody></table></div>
    </div></div></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const local = document.getElementById('mapping-local-accessory');
    const remote = document.getElementById('mapping-remote-accessory');
    const output = document.getElementById('mapping-suggestion');
    const target = document.getElementById('mapping-target-app');
    const remoteWrap = document.getElementById('mapping-remote-wrap');
    if (!local || !remote || !output || !target) return;
    target.addEventListener('change', function () { remoteWrap.style.display = target.value === 'rentaladhijasa' ? '' : 'none'; remote.value = ''; output.textContent = ''; });
    const normalize = value => (value || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, ' ').trim();
    const score = (left, right) => {
        const a = normalize(left).split(' ').filter(Boolean);
        const b = new Set(normalize(right).split(' ').filter(Boolean));
        if (!a.length || !b.size) return 0;
        const overlap = a.filter(token => b.has(token)).length;
        return overlap / Math.max(a.length, b.size);
    };
    local.addEventListener('change', function () {
        const selected = local.options[local.selectedIndex];
        if (!selected || !selected.value) { output.textContent = ''; return; }
        let best = null, bestScore = 0;
        Array.from(remote.options).forEach(option => {
            if (!option.value || option.hidden) return;
            const current = score(selected.textContent, option.textContent);
            if (current > bestScore) { best = option; bestScore = current; }
        });
        if (best && bestScore >= 0.5) {
            output.innerHTML = 'Saran kecocokan (' + Math.round(bestScore * 100) + '%): <button type="button" class="btn btn-sm btn-link p-0 align-baseline" id="apply-mapping-suggestion"></button>';
            document.getElementById('apply-mapping-suggestion').textContent = best.textContent.trim();
            document.getElementById('apply-mapping-suggestion').addEventListener('click', function () {
                remote.value = best.value;
                remote.dispatchEvent(new Event('change', { bubbles: true }));
            });
        } else {
            output.textContent = 'Belum ditemukan pasangan dengan tingkat kemiripan yang cukup. Silakan cari dan pilih secara manual.';
        }
    });
});
</script>
@endsection
