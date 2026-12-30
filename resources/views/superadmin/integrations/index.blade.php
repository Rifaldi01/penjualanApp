@extends('layouts.master')

@section('title', 'Integrasi Antar Aplikasi')
@section('breadcrumb', 'Integrasi Antar Aplikasi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Integrasi Antar Aplikasi</h3>
        <p class="text-muted mb-0">Kelola koneksi API PenjualanApp dengan RentalAdhijasa, RentalDhyas, dan RentalDnd.</p>
    </div>
</div>

@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
@if(session('new_integration_key'))
    <div class="alert alert-warning">
        <strong>API Key PenjualanApp baru berhasil dibuat.</strong>
        <p class="mb-2 small">Berikan key ini kepada administrator aplikasi tujuan untuk mengautentikasi permintaan ke PenjualanApp. Key tersimpan terenkripsi dan tetap dapat dilihat pada kartu aplikasi di bawah.</p>
        <div class="input-group">
            <input id="newIntegrationKey" class="form-control font-monospace" readonly value="{{ session('new_integration_key') }}">
            <button class="btn btn-outline-dark" type="button" onclick="navigator.clipboard.writeText(document.getElementById('newIntegrationKey').value)">Salin</button>
        </div>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5 class="mb-3">Daftarkan aplikasi tujuan</h5>
        <form method="POST" action="{{ route('superadmin.integrations.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label">Aplikasi</label>
                <select name="system_code" class="form-select" required>
                    <option value="">Pilih aplikasi</option>
                    @foreach($systems as $code => $name)
                        @if(!$partners->contains('system_code', $code))
                            <option value="{{ $code }}" @selected(old('system_code') === $code)>{{ $name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label">Base URL aplikasi tujuan</label>
                <input type="url" name="base_url" class="form-control" value="{{ old('base_url') }}" placeholder="https://domain-aplikasi.com">
            </div>
            <div class="col-12">
                <label class="form-label">API Key dari aplikasi tujuan</label>
                <input type="password" name="remote_api_key" class="form-control" autocomplete="new-password" placeholder="Masukkan API Key yang diterbitkan aplikasi tujuan">
                <small class="text-muted">Disimpan terenkripsi dan digunakan PenjualanApp untuk mengakses API aplikasi tujuan.</small>
            </div>
            <div class="col-12"><strong>Hak akses aplikasi ini</strong></div>
            @foreach(['can_request_accessories' => 'Boleh meminta Accessories', 'can_request_items' => 'Boleh meminta Item', 'can_provide_accessories' => 'Boleh menyediakan Accessories', 'can_provide_items' => 'Boleh menyediakan Item'] as $field => $label)
                <div class="col-md-6 col-xl-3"><label class="form-check"><input class="form-check-input" type="checkbox" name="{{ $field }}" value="1"><span class="form-check-label">{{ $label }}</span></label></div>
            @endforeach
            <div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1"><span class="form-check-label">Aktifkan koneksi</span></label></div>
            <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bx bx-plus-circle me-1"></i>Daftarkan aplikasi</button></div>
        </form>
    </div>
</div>

<div class="row g-3">
@forelse($partners as $partner)
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">


                    <div><h5 class="mb-1">{{ $partner->name }}</h5><small class="text-muted">{{ $partner->system_code }}</small></div>
                    <span class="badge {{ $partner->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $partner->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-lg-6">
                        <label class="form-label fw-semibold">API Key PenjualanApp (untuk aplikasi partner)</label>
                        @if(filled($partner->api_key))
                            <div class="input-group">
                                <input id="localIntegrationKey{{ $partner->id }}" type="password" class="form-control font-monospace" value="{{ $partner->api_key }}" readonly autocomplete="off">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-secret="localIntegrationKey{{ $partner->id }}">Lihat</button>
                                <button class="btn btn-outline-primary" type="button" data-copy-secret="localIntegrationKey{{ $partner->id }}">Salin</button>
                            </div>
                        @else
                            <div class="alert alert-warning py-2 mb-0 small">API Key belum tersimpan. Gunakan tombol Buat ulang API Key untuk menerbitkan key yang dapat dilihat kembali.</div>
                        @endif
                        <small class="text-muted">Key ini diterbitkan oleh PenjualanApp dan dipakai aplikasi partner untuk mengakses API PenjualanApp.</small>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label fw-semibold">API Key aplikasi partner (untuk koneksi keluar)</label>
                        @if(filled($partner->remote_api_key))
                            <div class="input-group">
                                <input id="remoteIntegrationKey{{ $partner->id }}" type="password" class="form-control font-monospace" value="{{ $partner->remote_api_key }}" readonly autocomplete="off">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-secret="remoteIntegrationKey{{ $partner->id }}">Lihat</button>
                                <button class="btn btn-outline-primary" type="button" data-copy-secret="remoteIntegrationKey{{ $partner->id }}">Salin</button>
                            </div>
                        @else
                            <div class="alert alert-warning py-2 mb-0 small">API Key aplikasi partner belum diatur.</div>
                        @endif
                        <small class="text-muted">Key terenkripsi dan digunakan PenjualanApp untuk mengakses API aplikasi partner.</small>
                    </div>
                </div>
                <form method="POST" action="{{ route('superadmin.integrations.update', $partner) }}" class="row g-3">
                    @csrf @method('PUT')
                    <div class="col-md-8">
                        <label class="form-label">Base URL</label>
                        <input type="url" name="base_url" class="form-control" value="{{ $partner->base_url }}" placeholder="https://...">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($partner->is_active)><span class="form-check-label">Koneksi aktif</span></label>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Ganti API Key aplikasi tujuan <span class="text-muted">(kosongkan jika tidak berubah)</span></label>
                        <input type="password" name="remote_api_key" class="form-control" autocomplete="new-password" placeholder="API Key baru">
                    </div>
                    <div class="col-12"><strong>Hak akses</strong></div>
                    @foreach(['request_accessories' => 'Boleh meminta Accessories', 'request_items' => 'Boleh meminta Item', 'provide_accessories' => 'Boleh menyediakan Accessories', 'provide_items' => 'Boleh menyediakan Item'] as $permission => $label)
                        <div class="col-md-6 col-xl-3"><label class="form-check"><input class="form-check-input" type="checkbox" name="can_{{ $permission }}" value="1" @checked(data_get($partner->permissions, $permission, false))><span class="form-check-label">{{ $label }}</span></label></div>
                    @endforeach
                    <div class="col-12 d-flex flex-wrap gap-2 align-items-center">
                        <button class="btn btn-primary btn-sm" type="submit">Simpan pengaturan</button>
                        <small class="text-muted">Terakhir terhubung: {{ $partner->last_connected_at?->format('d/m/Y H:i') ?? 'Belum pernah diuji' }}</small>
                        <small class="text-muted">Versi konfigurasi pusat: v{{ $partner->central_config_version ?? 1 }} · Versi aplikasi: v{{ $partner->remote_config_version ?? 0 }}</small>
                        <span class="badge {{ ($partner->enrollment_status ?? 'legacy') === 'active' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($partner->enrollment_status ?? 'legacy') }}</span>
                        <small class="text-muted">Heartbeat: {{ $partner->last_heartbeat_at?->format('d/m/Y H:i') ?? 'Belum ada' }}</small>
                    </div>
                </form>
                <hr>
                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('superadmin.integrations.test', $partner) }}">
                        @csrf
                        <button class="btn btn-outline-success btn-sm" type="submit"><i class="bx bx-link-external me-1"></i>Uji koneksi</button>
                    </form>
                    <form method="POST" action="{{ route('superadmin.integrations.key', $partner) }}" onsubmit="return confirm('API Key PenjualanApp yang lama akan langsung tidak berlaku. Lanjutkan?')">
                        @csrf
                        <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bx bx-key me-1"></i>Buat ulang API Key PenjualanApp</button>
                    </form>
                </div>
                <small class="text-muted d-block mt-2">API Key PenjualanApp disimpan dalam bentuk hash. Buat ulang key jika key lama hilang.</small>
            </div>
        </div>
    </div>
@empty
    <div class="col-12"><div class="card border-0"><div class="card-body text-center text-muted py-5">Belum ada aplikasi eksternal yang didaftarkan.</div></div></div>
@endforelse
</div>
<script>
document.addEventListener('click', async function (event) {
    const toggle = event.target.closest('[data-toggle-secret]');
    if (toggle) {
        const input = document.getElementById(toggle.dataset.toggleSecret);
        if (input) {
            input.type = input.type === 'password' ? 'text' : 'password';
            toggle.textContent = input.type === 'password' ? 'Lihat' : 'Sembunyikan';
        }
    }
    const copy = event.target.closest('[data-copy-secret]');
    if (copy) {
        const input = document.getElementById(copy.dataset.copySecret);
        if (!input) return;
        try {
            await navigator.clipboard.writeText(input.value);
            const label = copy.textContent;
            copy.textContent = 'Tersalin';
            setTimeout(() => copy.textContent = label, 1500);
        } catch (error) {
            input.type = 'text';
            input.select();
            document.execCommand('copy');
            input.type = 'password';
            copy.textContent = 'Tersalin';
        }
    }
});
</script>
@endsection
