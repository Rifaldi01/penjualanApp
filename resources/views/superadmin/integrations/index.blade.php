@extends('layouts.master')

@section('title', 'Integrasi Antar Aplikasi')
@section('breadcrumb', 'Integrasi Antar Aplikasi')

@section('content')

@php
    $totalPartners = $partners->count();
    $activePartners = $partners->where('is_active', true)->count();
    $healthyPartners = $partners->where('remote_health', 'healthy')->count();
    $activeConnections = $connections->where('is_active', true)->count();

    $applicationNames = $systems + [
        'penjualan' => 'PenjualanApp',
    ];
@endphp

{{-- HEADER --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Integrasi Antar Aplikasi</h3>
        <p class="text-muted mb-0">Kelola seluruh koneksi aplikasi melalui PenjualanApp.</p>
    </div>

    <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#addApplication">
        <i class="bx bx-plus-circle me-1"></i>Tambah Aplikasi
    </button>
</div>

{{-- NOTIFICATIONS --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bx bx-check-circle me-1"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if(session('new_integration_key'))
    <div class="alert alert-warning border-0 shadow-sm">
        <h6 class="fw-bold"><i class="bx bx-key me-1"></i>API Key berhasil dibuat</h6>
        <p class="small mb-2">Salin dan simpan API Key ini. Berikan kepada administrator aplikasi partner yang bersangkutan.</p>
        <div class="input-group">
            <input id="newIntegrationKey" class="form-control font-monospace" readonly value="{{ session('new_integration_key') }}">
            <button class="btn btn-dark" type="button" onclick="copyIntegrationKey('newIntegrationKey', this)">
                <i class="bx bx-copy me-1"></i>Salin
            </button>
        </div>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <strong>Terjadi kesalahan:</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- SUMMARY --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1 small">Aplikasi Terdaftar</p>
                        <h3 class="fw-bold mb-0">{{ $totalPartners }}</h3>
                    </div>
                    <div class="rounded-3 bg-primary bg-opacity-10 p-3 text-primary"><i class="bx bx-grid-alt fs-3"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1 small">Aplikasi Aktif</p>
                        <h3 class="fw-bold mb-0">{{ $activePartners }}</h3>
                    </div>
                    <div class="rounded-3 bg-success bg-opacity-10 p-3 text-success"><i class="bx bx-check-circle fs-3"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1 small">Koneksi Aktif</p>
                        <h3 class="fw-bold mb-0">{{ $activeConnections }}</h3>
                    </div>
                    <div class="rounded-3 bg-info bg-opacity-10 p-3 text-info"><i class="bx bx-network-chart fs-3"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1 small">Aplikasi Sehat</p>
                        <h3 class="fw-bold mb-0">{{ $healthyPartners }}</h3>
                    </div>
                    <div class="rounded-3 bg-success bg-opacity-10 p-3 text-success"><i class="bx bx-shield-quarter fs-3"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- CENTRAL HUB --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3"><i class="bx bx-server fs-2"></i></div>
            <div class="flex-grow-1">
                <h5 class="fw-bold mb-1">Central Integration Hub</h5>
                <p class="text-muted small mb-0">PenjualanApp merupakan pusat pengelolaan konfigurasi integrasi seluruh aplikasi rental.</p>
            </div>
            <span class="badge bg-primary">Pusat Integrasi</span>
        </div>
    </div>
</div>

{{-- ADD APPLICATION --}}
<div class="collapse mb-4" id="addApplication">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-1">Daftarkan Aplikasi Baru</h5>
            <small class="text-muted">Masukkan informasi aplikasi yang akan dihubungkan.</small>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('superadmin.integrations.store') }}" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nama Aplikasi</label>
                    <select name="system_code" class="form-select" required>
                        <option value="">Pilih aplikasi</option>
                        @foreach($systems as $code => $name)
                            @if(!$partners->contains('system_code', $code))
                                <option value="{{ $code }}" @selected(old('system_code') === $code)>{{ $name }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Base URL</label>
                    <input type="url" name="base_url" class="form-control" value="{{ old('base_url') }}" placeholder="https://domain-aplikasi.com">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">API Key Aplikasi Tujuan</label>
                    <input type="password" name="remote_api_key" class="form-control" autocomplete="new-password" placeholder="Masukkan API Key aplikasi partner">
                    <small class="text-muted">Key ini digunakan PenjualanApp untuk mengakses API partner.</small>
                </div>
                <div class="col-12"><label class="form-label fw-semibold">Hak Akses</label></div>
                @foreach([
                    'can_request_accessories' => 'Meminta Accessories',
                    'can_request_items' => 'Meminta Item',
                    'can_provide_accessories' => 'Menyediakan Accessories',
                    'can_provide_items' => 'Menyediakan Item'
                ] as $field => $label)
                    <div class="col-md-6 col-xl-3">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1">
                            <span class="form-check-label">{{ $label }}</span>
                        </label>
                    </div>
                @endforeach
                <div class="col-12">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1">
                        <span class="form-check-label">Aktifkan aplikasi</span>
                    </label>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary" type="submit"><i class="bx bx-save me-1"></i>Simpan Aplikasi</button>
                    <button class="btn btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#addApplication">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- APPLICATION LIST --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="fw-bold mb-1">Aplikasi Terhubung</h5>
        <p class="text-muted small mb-0">Kelola API Key, status, dan konfigurasi masing-masing aplikasi.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    @forelse($partners as $partner)
        @php
            $appIcon = match($partner->system_code) {
                'rentaladhijasa' => 'bx-building-house',
                'rentaldhyas' => 'bx-package',
                'rentaldnd' => 'bx-warehouse',
                default => 'bx-grid-alt',
            };
            $isHealthy = ($partner->remote_health ?? '') === 'healthy';
        @endphp

        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3"><i class="bx {{ $appIcon }} fs-2"></i></div>
                        <div class="flex-grow-1">
                            <h5 class="fw-bold mb-1">{{ $partner->name }}</h5>
                            <small class="text-muted">{{ $partner->system_code }}</small>
                        </div>
                        <span class="badge {{ $partner->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $partner->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="rounded bg-light p-2">
                                <small class="text-muted d-block">Central Hub</small>
                                <strong class="small">{{ $partner->central_management_enabled ? 'Aktif' : 'Belum diterapkan' }}</strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded bg-light p-2">
                                <small class="text-muted d-block">Kesehatan API</small>
                                <strong class="small">{{ $isHealthy ? 'Sehat' : ucfirst($partner->remote_health ?? 'Belum diketahui') }}</strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded bg-light p-2">
                                <small class="text-muted d-block">Versi Konfigurasi</small>
                                <strong class="small">v{{ $partner->central_config_version ?? 1 }}</strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded bg-light p-2">
                                <small class="text-muted d-block">Sinkronisasi Terakhir</small>
                                <strong class="small">{{ $partner->last_heartbeat_at?->format('d/m/Y H:i') ?? 'Belum ada' }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <small class="text-muted">Status pendaftaran Central Hub</small>
                        <span class="badge {{ ($partner->enrollment_status ?? 'legacy') === 'active' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($partner->enrollment_status ?? 'legacy') }}</span>
                    </div>

                    <hr>

                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#applicationDetail{{ $partner->id }}">
                            <i class="bx bx-cog me-1"></i>Pengaturan Aplikasi
                        </button>

                        <form method="POST" action="{{ route('superadmin.integrations.test', $partner) }}">
                            @csrf
                            <button class="btn btn-outline-success btn-sm" type="submit"><i class="bx bx-link-external me-1"></i>Uji Koneksi</button>
                        </form>
                    </div>

                    {{-- DETAILS --}}
                    <div class="collapse mt-3" id="applicationDetail{{ $partner->id }}">
                        <div class="border rounded-3 p-3">
                            <h6 class="fw-bold mb-3"><i class="bx bx-cog me-1"></i>Detail Konfigurasi</h6>

                            <form method="POST" action="{{ route('superadmin.integrations.update', $partner) }}" class="row g-3">
                                @csrf
                                @method('PUT')

                                <div class="col-12">
                                    <label class="form-label fw-semibold">Base URL</label>
                                    <input type="url" name="base_url" class="form-control" value="{{ $partner->base_url }}" placeholder="https://domain-aplikasi.com">
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold">Kunci Akses dari PenjualanApp</label>
                                    @if(filled($partner->api_key))
                                        <div class="input-group">
                                            <input id="localIntegrationKey{{ $partner->id }}" type="password" class="form-control font-monospace" value="{{ $partner->api_key }}" readonly autocomplete="off">
                                            <button class="btn btn-outline-secondary" type="button" data-toggle-secret="localIntegrationKey{{ $partner->id }}">Lihat</button>
                                            <button class="btn btn-outline-primary" type="button" data-copy-secret="localIntegrationKey{{ $partner->id }}">Salin</button>
                                        </div>
                                    @else
                                        <div class="alert alert-warning small mb-0">API Key belum tersedia. Gunakan tombol Buat Ulang API Key di bagian bawah.</div>
                                    @endif
                                    <small class="text-muted">Masukkan key ini ke .env aplikasi partner sebagai CENTRAL_INTEGRATION_HUB_KEY.</small>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold">Kunci Akses Aplikasi Partner</label>
                                    @if(filled($partner->remote_api_key))
                                        <div class="input-group">
                                            <input id="remoteIntegrationKey{{ $partner->id }}" type="password" class="form-control font-monospace" value="{{ $partner->remote_api_key }}" readonly autocomplete="off">
                                            <button class="btn btn-outline-secondary" type="button" data-toggle-secret="remoteIntegrationKey{{ $partner->id }}">Lihat</button>
                                        </div>
                                    @else
                                        <div class="alert alert-warning small mb-0">API Key aplikasi partner belum diatur.</div>
                                    @endif
                                    <small class="text-muted">Key ini digunakan PenjualanApp untuk mengakses API aplikasi partner.</small>
                                    <input type="password" name="remote_api_key" class="form-control mt-2" autocomplete="new-password" placeholder="Masukkan API Key baru jika ingin mengganti">
                                </div>

                                <div class="col-12">
                                    <div class="alert alert-info mb-0">
                                        <label class="form-check mb-1">
                                            <input class="form-check-input" type="checkbox" name="central_management_enabled" value="1" @checked($partner->central_management_enabled)>
                                            <span class="form-check-label fw-bold">Gunakan Central Integration Hub</span>
                                        </label>
                                        <small class="text-muted">Aktifkan hanya setelah seluruh koneksi aplikasi ini sudah diatur pada matriks pusat.</small>
                                    </div>
                                </div>

                                <div class="col-12"><label class="form-label fw-semibold">Hak Akses</label>
                                    <div class="row g-2">
                                        @foreach([
                                            'request_accessories' => 'Meminta Accessories',
                                            'request_items' => 'Meminta Item',
                                            'provide_accessories' => 'Menyediakan Accessories',
                                            'provide_items' => 'Menyediakan Item'
                                        ] as $permission => $label)
                                            <div class="col-md-6">
                                                <label class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="can_{{ $permission }}" value="1" @checked(data_get($partner->permissions, $permission, false))>
                                                    <span class="form-check-label small">{{ $label }}</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($partner->is_active)>
                                        <span class="form-check-label">Aktifkan koneksi aplikasi</span>
                                    </label>
                                </div>

                                <div class="col-12">
                                    <button class="btn btn-primary btn-sm" type="submit"><i class="bx bx-save me-1"></i>Simpan Pengaturan</button>
                                </div>
                            </form>

                            <hr>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <strong class="small">API Key PenjualanApp</strong>
                                    <p class="text-muted small mb-0">Terbitkan ulang jika key tidak tersedia atau perlu diganti.</p>
                                </div>
                                <form method="POST" action="{{ route('superadmin.integrations.key', $partner) }}" onsubmit="return confirm('API Key lama akan langsung tidak berlaku. Lanjutkan?')">
                                    @csrf
                                    <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bx bx-key me-1"></i>Buat Ulang API Key</button>
                                </form>
                            </div>

                            <hr>

                            <div class="small text-muted">
                                <div class="d-flex justify-content-between mb-1"><span>Versi konfigurasi pusat</span><strong>v{{ $partner->central_config_version ?? 1 }}</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span>Versi diterapkan aplikasi</span><strong>v{{ $partner->remote_config_version ?? 0 }}</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span>Versi aplikasi</span><strong>{{ $partner->remote_app_version ?: '-' }}</strong></div>
                                <div class="d-flex justify-content-between"><span>Heartbeat terakhir</span><strong>{{ $partner->last_heartbeat_at?->format('d/m/Y H:i:s') ?? '-' }}</strong></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bx bx-network-chart fs-1 text-muted"></i>
                    <h5 class="mt-3">Belum Ada Aplikasi</h5>
                    <p class="text-muted">Daftarkan aplikasi rental untuk mulai mengelola integrasi.</p>
                    <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#addApplication">Tambah Aplikasi</button>
                </div>
            </div>
        </div>
    @endforelse
</div>

{{-- CONNECTION MATRIX --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-1"><i class="bx bx-network-chart me-1"></i>Peta Koneksi Antar Aplikasi</h5>
                <small class="text-muted">Atur hubungan dan hak akses antar aplikasi.</small>
            </div>
            <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#connectionManagement">
                <i class="bx bx-cog me-1"></i>Kelola Koneksi
            </button>
        </div>
    </div>

    <div class="card-body">
        @forelse($connections as $connection)
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border rounded-3 p-3 mb-2">
                <div>
                    <div class="fw-semibold">
                        {{ $applicationNames[$connection->source_system] ?? $connection->source_system }}
                        <i class="bx bx-right-arrow-alt mx-2 text-muted"></i>
                        {{ $applicationNames[$connection->target_system] ?? $connection->target_system }}
                    </div>
                    <small class="text-muted">Konfigurasi v{{ $connection->config_version }} · Diperbarui: {{ $connection->last_updated_by_hub_at?->format('d/m/Y H:i') ?? '-' }}</small>
                </div>
                <span class="badge {{ $connection->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $connection->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
        @empty
            <div class="text-center text-muted py-4">
                <i class="bx bx-network-chart fs-2"></i>
                <p class="mb-0">Belum ada konfigurasi koneksi.</p>
            </div>
        @endforelse

        <div class="collapse mt-4" id="connectionManagement">
            <hr>
            <h6 class="fw-bold mb-3">Tambah Koneksi Baru</h6>

            <form method="POST" action="{{ route('superadmin.integrations.connections.store') }}" class="row g-3 border rounded-3 p-3 mb-4">
                @csrf
                <div class="col-md-6">
                    <label class="form-label">Aplikasi Sumber</label>
                    <select name="source_system" class="form-select" required>
                        <option value="">Pilih aplikasi sumber</option>
                        @foreach($applicationNames as $code => $name)
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Aplikasi Tujuan</label>
                    <select name="target_system" class="form-select" required>
                        <option value="">Pilih aplikasi tujuan</option>
                        @foreach($applicationNames as $code => $name)
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Base URL Tujuan</label>
                    <input type="url" name="target_base_url" class="form-control" placeholder="https://domain-aplikasi.com">
                </div>
                <div class="col-md-6">
                    <label class="form-label">API Key Tujuan</label>
                    <input type="password" name="target_api_key" class="form-control" autocomplete="new-password" placeholder="API Key aplikasi tujuan">
                </div>
                <div class="col-12"><label class="form-label fw-semibold">Hak Akses Koneksi</label></div>
                @foreach([
                    'can_request_accessories' => 'Meminta Accessories',
                    'can_request_items' => 'Meminta Item',
                    'can_provide_accessories' => 'Menyediakan Accessories',
                    'can_provide_items' => 'Menyediakan Item'
                ] as $field => $label)
                    <div class="col-md-6 col-xl-3">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1">
                            <span class="form-check-label small">{{ $label }}</span>
                        </label>
                    </div>
                @endforeach
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <label class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1">
                        <span class="form-check-label">Aktifkan koneksi</span>
                    </label>
                    <button class="btn btn-primary btn-sm" type="submit"><i class="bx bx-plus-circle me-1"></i>Tambah Koneksi</button>
                </div>
            </form>

            <h6 class="fw-bold mb-3">Pengaturan Koneksi</h6>

            @forelse($connections as $connection)
                <div class="border rounded-3 p-3 mb-3">
                    <div class="fw-semibold mb-3">
                        {{ $applicationNames[$connection->source_system] ?? $connection->source_system }}
                        <i class="bx bx-right-arrow-alt mx-1"></i>
                        {{ $applicationNames[$connection->target_system] ?? $connection->target_system }}
                    </div>

                    <form method="POST" action="{{ route('superadmin.integrations.connections.update', $connection) }}" class="row g-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="source_system" value="{{ $connection->source_system }}">
                        <input type="hidden" name="target_system" value="{{ $connection->target_system }}">

                        <div class="col-md-6">
                            <label class="form-label">Base URL Tujuan</label>
                            <input type="url" name="target_base_url" class="form-control" value="{{ $connection->target_base_url }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ganti API Key</label>
                            <input type="password" name="target_api_key" class="form-control" autocomplete="new-password" placeholder="Kosongkan jika tidak berubah">
                        </div>

                        <div class="col-12"><label class="form-label fw-semibold">Hak Akses</label></div>
                        @foreach([
                            'request_accessories' => 'Meminta Accessories',
                            'request_items' => 'Meminta Item',
                            'provide_accessories' => 'Menyediakan Accessories',
                            'provide_items' => 'Menyediakan Item'
                        ] as $permission => $label)
                            <div class="col-md-6 col-xl-3">
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="can_{{ $permission }}" value="1" @checked(data_get($connection->permissions, $permission, false))>
                                    <span class="form-check-label small">{{ $label }}</span>
                                </label>
                            </div>
                        @endforeach

                        <div class="col-12 d-flex justify-content-between align-items-center">
                            <label class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($connection->is_active)>
                                <span class="form-check-label">Koneksi aktif</span>
                            </label>
                            <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bx bx-save me-1"></i>Simpan</button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('superadmin.integrations.connections.destroy', $connection) }}" class="mt-2" onsubmit="return confirm('Nonaktifkan koneksi ini? Riwayat tetap disimpan.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bx bx-power-off me-1"></i>Nonaktifkan Koneksi</button>
                    </form>
                </div>
            @empty
                <p class="text-muted small">Belum ada koneksi untuk diatur.</p>
            @endforelse
        </div>
    </div>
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

function copyIntegrationKey(inputId, button) {
    const input = document.getElementById(inputId);
    if (!input) return;

    navigator.clipboard.writeText(input.value).then(() => {
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="bx bx-check me-1"></i>Tersalin';
        setTimeout(() => button.innerHTML = originalText, 1500);
    }).catch(() => {
        input.type = 'text';
        input.select();
        document.execCommand('copy');
        input.type = 'password';
    });
}
</script>

@endsection
