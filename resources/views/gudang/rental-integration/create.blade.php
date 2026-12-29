@extends('layouts.master')
@section('title', 'Buat Permintaan Stok')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h3>Buat Permintaan Stok</h3><p class="text-muted mb-0">Pilih aplikasi tujuan, lalu pilih Accessories hasil mapping atau Item berdasarkan nomor seri.</p></div><a href="{{ route('gudang.rental-integration.outgoing') }}" class="btn btn-light">Kembali</a></div>
    @if($catalogError)<div class="alert alert-warning"><strong>Katalog belum tersedia.</strong> {{ $catalogError }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('gudang.rental-integration.store') }}">@csrf
        <div class="card mb-3"><div class="card-body">
            <div class="mb-3"><label class="form-label">Aplikasi Tujuan</label>
                <select name="target_system" id="target-system" class="form-select" required onchange="window.location.href='{{ route('gudang.rental-integration.create') }}?target_system='+encodeURIComponent(this.value)">
                    @foreach($partners as $partner)
                        <option value="{{ $partner->system_code }}" {{ $selectedTarget === $partner->system_code ? 'selected' : '' }}>{{ $partner->name }}</option>
                    @endforeach
                </select>
                <small class="text-muted">Katalog akan dimuat ulang sesuai aplikasi tujuan.</small>
            </div>
            <div class="mb-3"><label class="form-label">Referensi</label><input name="reference" class="form-control" value="{{ old('reference') }}"></div>
            <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea></div>
        </div></div>
        <div id="integration-lines">
            <div class="card mb-3 integration-line"><div class="card-body">
                <div class="d-flex justify-content-between mb-2"><strong>Barang diminta</strong><button type="button" class="btn btn-sm btn-outline-danger remove-line">Hapus</button></div>
                <div class="row">
                    <div class="col-lg-6 mb-2"><label class="form-label">Barang dari {{ $partners->firstWhere('system_code', $selectedTarget)?->name ?? $selectedTarget }}</label>
                        <select class="form-select catalog-item" required {{ $catalogError ? 'disabled' : '' }}>
                            <option value="">Pilih barang</option>
                            <optgroup label="Accessories">
                                @foreach($catalog['accessories'] as $item)
                                <option value="accessory:{{ $item['remote_item_id'] }}:{{ $item['integration_uuid'] }}" data-type="accessory" data-remote-id="{{ $item['remote_item_id'] }}" data-uuid="{{ $item['integration_uuid'] }}" data-name="{{ $item['name'] }}" data-serial="" data-stock="{{ $item['quantity'] }}">{{ $item['name'] }} — stok tersedia: {{ $item['quantity'] }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Item (Nomor Seri)">
                                @foreach($catalog['items'] as $item)
                                <option value="item:{{ $item['remote_item_id'] }}:{{ $item['serial_number'] }}" data-type="item" data-remote-id="{{ $item['remote_item_id'] }}" data-uuid="" data-name="{{ $item['name'] }}" data-category="{{ $item['category_name'] ?? '' }}" data-serial="{{ $item['serial_number'] }}" data-stock="1">{{ $item['name'] }} — {{ $item['serial_number'] }}</option>
                                @endforeach
                            </optgroup>
                        </select><small class="text-muted catalog-stock"></small>
                    </div>
                    <div class="col-lg-2 col-md-4 mb-2"><label class="form-label">Jenis</label><input class="form-control item-type-label" readonly><input type="hidden" class="field-type" name="lines[0][item_type]"></div>
                    <div class="col-lg-2 col-md-4 mb-2"><label class="form-label">Jumlah</label><input type="number" min="1" value="1" class="form-control field-quantity" name="lines[0][quantity]" required></div>
                    <div class="col-lg-2 col-md-4 mb-2"><label class="form-label">Nomor Seri</label><input class="form-control field-serial" readonly><input type="hidden" class="field-remote-id" name="lines[0][remote_item_id]"><input type="hidden" class="field-name" name="lines[0][name]"><input type="hidden" class="field-uuid" name="lines[0][integration_uuid]"><input type="hidden" class="field-serial-hidden" name="lines[0][serial_number]"><input type="hidden" class="field-category" name="lines[0][category_name]"></div>
                </div>
            </div></div>
        </div>
        <button type="button" id="add-line" class="btn btn-outline-primary" {{ $catalogError ? 'disabled' : '' }}>Tambah Barang</button>
        <div class="text-end mt-4"><button class="btn btn-primary" {{ $catalogError ? 'disabled' : '' }}>Kirim Permintaan ke {{ $partners->firstWhere('system_code', $selectedTarget)?->name ?? $selectedTarget }}</button></div>
    </form>
</div>
@endsection
@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const wrapper = document.getElementById('integration-lines');
    const addButton = document.getElementById('add-line');
    const targetSelect = document.getElementById('target-system');
    if (targetSelect) targetSelect.addEventListener('change', function () {
        const url = new URL(window.location.href);
        url.searchParams.set('target_system', targetSelect.value);
        window.location.href = url.toString();
    });
    let index = 1;
    function updateRow(row) {
        const select = row.querySelector('.catalog-item');
        const option = select.options[select.selectedIndex];
        const type = option && option.dataset.type;
        row.querySelector('.field-type').value = type || '';
        row.querySelector('.item-type-label').value = type === 'item' ? 'Item' : (type === 'accessory' ? 'Accessories' : '');
        row.querySelector('.field-remote-id').value = type ? option.dataset.remoteId : '';
        row.querySelector('.field-name').value = type ? option.dataset.name : '';
        row.querySelector('.field-uuid').value = type === 'accessory' ? option.dataset.uuid : '';
        row.querySelector('.field-serial').value = type === 'item' ? option.dataset.serial : '';
        row.querySelector('.field-serial-hidden').value = type === 'item' ? option.dataset.serial : '';
        row.querySelector('.field-category').value = type === 'item' ? (option.dataset.category || '') : '';
        const quantity = row.querySelector('.field-quantity');
        quantity.max = type === 'accessory' ? option.dataset.stock : 1;
        quantity.value = type === 'item' ? 1 : (quantity.value || 1);
        quantity.readOnly = type === 'item';
        row.querySelector('.catalog-stock').textContent = type === 'accessory' ? 'Stok katalog: ' + option.dataset.stock : (type === 'item' ? 'Satu unit per nomor seri.' : '');
    }
    wrapper.addEventListener('change', e => { if (e.target.matches('.catalog-item')) updateRow(e.target.closest('.integration-line')); });
    if (window.jQuery) {
        window.jQuery(wrapper).on('select2:select select2:clear', '.catalog-item', function () {
            updateRow(this.closest('.integration-line'));
        });
    }
    const requestForm = wrapper.closest('form');
    requestForm.addEventListener('submit', function () {
        wrapper.querySelectorAll('.integration-line').forEach(function (row) {
            updateRow(row);
        });
    });

    addButton.addEventListener('click', function () {
        const clone = wrapper.querySelector('.integration-line').cloneNode(true);
        clone.querySelectorAll('[name]').forEach(field => field.name = field.name.replace(/lines\[0\]/, 'lines[' + index + ']'));
        clone.querySelectorAll('input').forEach(field => field.value = field.classList.contains('field-quantity') ? 1 : '');
        clone.querySelector('.catalog-item').selectedIndex = 0;
        clone.querySelector('.catalog-stock').textContent = '';
        clone.querySelectorAll('select').forEach(function (select) {
            select.classList.remove('select2-hidden-accessible');
            select.removeAttribute('data-select2-id');
            select.removeAttribute('aria-hidden');
            select.removeAttribute('tabindex');
        });
        wrapper.appendChild(clone);
        if (window.initializeSelect2) window.initializeSelect2(clone); index++;
    });
    wrapper.addEventListener('click', e => {
        if (e.target.closest('.remove-line') && wrapper.querySelectorAll('.integration-line').length > 1) e.target.closest('.integration-line').remove();
    });
    wrapper.querySelectorAll('.integration-line').forEach(updateRow);
});
</script>
@endpush
