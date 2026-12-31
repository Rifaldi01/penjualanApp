@extends('layouts.master')
@section('title', 'Pemetaan Barang Antar Aplikasi')
@section('content')
<style>
.mapping-page .mapping-hero{background:linear-gradient(120deg,#fff 0%,#f4f7ff 100%);border:1px solid #e8edf5;border-radius:16px;padding:24px}
.mapping-page .mapping-panel{border:1px solid #e8edf2;border-radius:14px;box-shadow:0 5px 18px rgba(20,35,70,.045);overflow:hidden}
.mapping-page .mapping-panel .card-header{background:#fff;border-bottom:1px solid #edf0f4;padding:17px 20px}
.mapping-page .mapping-panel .card-body{padding:22px}
.mapping-page .mapping-step{display:flex;gap:12px;align-items:flex-start}
.mapping-page .mapping-step-number{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:#fff0e7;color:#ed741d;font-weight:700;flex:0 0 30px}
.mapping-page .mapping-help{background:#f5f8fc;border:1px solid #e8eef6;border-radius:10px;padding:12px 14px}
.mapping-page .form-label{font-weight:600;color:#344054}
.mapping-page .table thead th{font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#667085;background:#f8fafc;border-bottom:1px solid #e9edf3}
.mapping-page .mapping-uuid{font-size:11px;word-break:break-all;color:#667085}
</style>
<div class="container-fluid mapping-page">
    <div class="mapping-hero mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="small text-uppercase fw-bold text-warning mb-2">Integrasi antar aplikasi</div>
            <h3 class="fw-bold mb-1">Pemetaan Accessories</h3>
            <p class="text-muted mb-0">Hubungkan barang PenjualanApp dengan barang pasangannya pada aplikasi tujuan.</p>
        </div>
        <a href="{{ route('gudang.rental-integration.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
    </div>
    @if($errors->any())<div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-exclamation-circle me-1"></i> {{ $errors->first() }}</div>@endif
    @if(session('success'))<div class="alert alert-success border-0 shadow-sm"><i class="fas fa-check-circle me-1"></i> {{ session('success') }}</div>@endif
    @if($catalogError)<div class="alert alert-warning border-0 shadow-sm"><strong>Koneksi katalog:</strong> {{ $catalogError }}</div>@endif

    <div class="row g-4">
        <div class="col-xl-7 col-lg-8">
            <div class="card mapping-panel">
                <div class="card-header">
                    <div class="d-flex align-items-center gap-2"><span class="mapping-step-number"><i class="fas fa-link"></i></span><div><h5 class="mb-0 fw-bold">Buat pasangan barang</h5><small class="text-muted">Ikuti tiga langkah berikut untuk menyimpan mapping.</small></div></div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('gudang.rental-integration.mapping.accessory') }}">@csrf
                        <div class="mapping-step mb-4">
                            <span class="mapping-step-number">1</span>
                            <div class="flex-grow-1">
                                <label class="form-label" for="mapping-target-app">Aplikasi tujuan</label>
                                <select id="mapping-target-app" name="target_system" class="form-select" required><option value="">Pilih aplikasi tujuan</option>@foreach($partners as $partner)<option value="{{ $partner->system_code }}" @selected($selectedTarget === $partner->system_code)>{{ $partner->name }}</option>@endforeach</select>
                                <small class="text-muted">Pilih sistem yang memiliki barang pasangan.</small>
                            </div>
                        </div>
                        <div class="mapping-step mb-4" id="mapping-local-wrap" style="display:none">
                            <span class="mapping-step-number">2</span>
                            <div class="flex-grow-1">
                                <label class="form-label" for="mapping-local-accessory">Barang di PenjualanApp</label>
                                <select name="accessories_id" id="mapping-local-accessory" class="form-select select2" data-placeholder="Cari nama atau kode Accessories PenjualanApp"><option value="">Cari Accessories PenjualanApp</option>@foreach($accessories as $item)<option value="{{ $item->id }}" @selected(old('accessories_id') == $item->id)>{{ $item->name }} — {{ $item->code_acces }}</option>@endforeach</select>
                                <small class="text-muted">Daftar ini otomatis mengikuti divisi akun Gudang yang sedang login.</small>
                            </div>
                        </div>
                        <div class="mapping-step mb-4" id="mapping-remote-wrap" style="display:none">
                            <span class="mapping-step-number">3</span>
                            <div class="flex-grow-1">
                                <label class="form-label" for="mapping-remote-accessory">Barang pasangan di aplikasi tujuan</label>
                                <select name="remote_accessories_id" id="mapping-remote-accessory" class="form-select select2" data-placeholder="Cari nama Accessories aplikasi tujuan"><option value="">Cari Accessories aplikasi tujuan</option>@foreach($remoteAccessories as $item)<option value="{{ $item['remote_item_id'] }}" @selected(old('remote_accessories_id') == $item['remote_item_id'])>{{ $item['name'] }}@if(!empty($item['code'])) — {{ $item['code'] }}@endif</option>@endforeach</select>
                                <small class="text-muted">Katalog aplikasi rental tidak menggunakan pembagian divisi.</small>
                            </div>
                        </div>
                        <div class="mapping-help small mb-3"><i class="fas fa-info-circle text-primary me-1"></i> Mapping hanya menghubungkan identitas barang antar-aplikasi. Proses ini <strong>tidak mengubah stok</strong>.</div>
                        <div id="mapping-suggestion" class="small text-primary mb-3" aria-live="polite"></div>
                        <div class="d-flex justify-content-end"><button class="btn btn-primary px-4" {{ empty($remoteAccessories) ? 'disabled' : '' }}><i class="fas fa-check me-1"></i> Simpan Mapping</button></div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-5 col-lg-4">
            <div class="card mapping-panel h-100">
                <div class="card-header"><h6 class="fw-bold mb-0">Panduan mapping</h6></div>
                <div class="card-body">
                    <div class="d-flex gap-3 mb-3"><i class="fas fa-search text-primary mt-1"></i><div><strong class="d-block">Cari berdasarkan nama/kode</strong><small class="text-muted">Gunakan kolom pencarian untuk menemukan barang dengan cepat.</small></div></div>
                    <div class="d-flex gap-3 mb-3"><i class="fas fa-magic text-primary mt-1"></i><div><strong class="d-block">Periksa saran kecocokan</strong><small class="text-muted">Sistem memberi saran pasangan berdasarkan kemiripan nama barang.</small></div></div>
                    <div class="d-flex gap-3"><i class="fas fa-shield-alt text-primary mt-1"></i><div><strong class="d-block">Identitas tersinkron</strong><small class="text-muted">UUID integrasi digunakan untuk mengenali barang yang sama di kedua aplikasi.</small></div></div>
                    <hr>
                    <div class="d-flex justify-content-between small"><span class="text-muted">Katalog tujuan</span><strong>{{ count($remoteAccessories) }} accessories</strong></div>
                    <div class="d-flex justify-content-between small mt-2"><span class="text-muted">Mapping tersimpan</span><strong>{{ $accessoryMappings->count() }}</strong></div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card mapping-panel">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div><h5 class="fw-bold mb-0">Mapping tersimpan</h5><small class="text-muted">Daftar pasangan barang yang sudah terhubung.</small></div>
                    <span class="badge bg-light text-dark border">{{ $accessoryMappings->count() }} mapping</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="savedAccessoryMappings" class="table table-hover align-middle mb-0">
                            <thead><tr><th class="ps-3">Accessories PenjualanApp</th><th>Accessories Aplikasi Tujuan</th><th>UUID Integrasi</th><th class="text-end pe-3">Aksi</th></tr></thead>
                            <tbody>
                            @forelse($accessoryMappings as $mapping)
                                @php($remoteMatch = collect($remoteAccessories)->firstWhere('remote_item_id', $mapping->remote_accessories_id))
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $mapping->accessory?->name ?? 'Barang tidak tersedia' }}</td>
                                    <td>{{ $remoteMatch['name'] ?? 'ID '.$mapping->remote_accessories_id }}</td>
                                    <td><span class="mapping-uuid">{{ $mapping->integration_uuid }}</span></td>
                                    <td class="text-end pe-3"><form method="POST" action="{{ route('gudang.rental-integration.mapping.accessory.destroy',$mapping) }}" onsubmit="return confirm('Hapus mapping ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-alt me-1"></i> Hapus</button></form></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-5"><i class="fas fa-link fa-2x d-block mb-2 opacity-50"></i>Belum ada mapping. Buat pasangan barang melalui form di atas.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const local = document.getElementById('mapping-local-accessory');
    const remote = document.getElementById('mapping-remote-accessory');
    const output = document.getElementById('mapping-suggestion');
    const target = document.getElementById('mapping-target-app');
    const remoteWrap = document.getElementById('mapping-remote-wrap');
    const localWrap = document.getElementById('mapping-local-wrap');
    if (!local || !remote || !output || !target || !localWrap || !remoteWrap) return;
    const refreshTarget = function () {
        const enabled = target.value !== '';
        localWrap.style.display = enabled ? '' : 'none';
        remoteWrap.style.display = enabled ? '' : 'none';
        local.required = enabled;
        remote.required = enabled;
        local.value = '';
        remote.value = '';
        output.textContent = '';
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
            window.jQuery(local).trigger('change.select2');
            window.jQuery(remote).trigger('change.select2');
        }
    };
    const reloadTarget = function () {
        const url = new URL(window.location.href);
        if (target.value) url.searchParams.set('target_system', target.value);
        else url.searchParams.delete('target_system');
        window.location.href = url.toString();
    };
    if (window.jQuery) window.jQuery(target).off('change.rentalMapping').on('change.rentalMapping', reloadTarget);
    else target.addEventListener('change', reloadTarget);
    refreshTarget();
    const normalize = value => (value || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, ' ').trim();
    const score = (left, right) => {
        const a = normalize(left).split(' ').filter(Boolean);
        const b = new Set(normalize(right).split(' ').filter(Boolean));
        if (!a.length || !b.size) return 0;
        return a.filter(token => b.has(token)).length / Math.max(a.length, b.size);
    };
    local.addEventListener('change', function () {
        const selected = local.options[local.selectedIndex];
        if (!selected || !selected.value) { output.textContent = ''; return; }
        let best = null, bestScore = 0;
        Array.from(remote.options).forEach(option => {
            if (!option.value || option.disabled) return;
            const current = score(selected.textContent, option.textContent);
            if (current > bestScore) { best = option; bestScore = current; }
        });
        if (best && bestScore >= 0.5) {
            output.textContent = 'Saran kecocokan (' + Math.round(bestScore * 100) + '%): ';
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-link p-0 align-baseline';
            button.textContent = best.textContent.trim();
            button.addEventListener('click', function () {
                remote.value = best.value;
                if (window.jQuery) window.jQuery(remote).trigger('change');
                else remote.dispatchEvent(new Event('change', { bubbles: true }));
            });
            output.appendChild(button);
        } else {
            output.textContent = 'Belum ditemukan pasangan yang cukup mirip. Silakan pilih secara manual.';
        }
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.DataTable) {
        const table = window.jQuery('#savedAccessoryMappings');
        if (table.length && !window.jQuery.fn.DataTable.isDataTable(table[0])) {
            table.DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']],
                ordering: true,
                searching: true,
                responsive: true,
                autoWidth: false,
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_–_END_ dari _TOTAL_ mapping',
                    infoEmpty: 'Belum ada mapping',
                    zeroRecords: 'Mapping tidak ditemukan',
                    emptyTable: 'Belum ada mapping tersimpan',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                },
                columnDefs: [{ targets: -1, orderable: false, searchable: false }]
            });
        }
    }
});
</script>
@endsection