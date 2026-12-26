@php
    $rentalIntegrationNotifications = collect();
    if (Auth::check() && Auth::user()->hasRole('gudang') && Auth::user()->divisi_id) {
        $incomingIntegrationNotifications = \App\Models\RentalIntegrationTransfer::with('lines')
            ->where('direction', 'incoming')
            ->where('source_division_id', Auth::user()->divisi_id)
            ->whereIn('status', ['pending', 'approved', 'preparing', 'shipped'])
            ->latest()->take(6)->get();
        $outgoingIntegrationNotifications = \App\Models\RentalIntegrationTransfer::with('lines')
            ->where('direction', 'outgoing')
            ->where('source_division_id', Auth::user()->divisi_id)
            ->whereIn('status', ['pending', 'approved', 'preparing', 'shipped', 'sync_pending'])
            ->latest()->take(6)->get();
        $rentalIntegrationNotifications = $incomingIntegrationNotifications
            ->concat($outgoingIntegrationNotifications)->sortByDesc('created_at')->take(6)->values();
    }
@endphp
<header>
    <div class="topbar d-flex align-items-center">
        <nav class="navbar navbar-expand gap-3 bg-gradient-orange">
            <div class="mobile-toggle-menu"><i class='bx bx-menu'></i>
            </div>
                <a href="avascript:;" class="btn d-flex align-items-center"></a>
            <h4 class="text-white card-title">
                @yield('title', 'DASHBOARD')
            </h4>
            <div class="top-menu ms-auto">
                <ul class="navbar-nav align-items-center gap-1">


                    <li class="nav-item dropdown dropdown-app">
                        <div class="dropdown-menu dropdown-menu-end p-0">
                            <div class="app-container p-2 my-2">
                            </div>
                        </div>
                    </li>

                    <li class="nav-item dropdown dropdown-large">
                        <a class="nav-link position-relative" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi permintaan Rental">
                            <i class="bx bx-bell fs-4 text-white"></i>
                            @if($rentalIntegrationNotifications->count())
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $rentalIntegrationNotifications->count() }}</span>
                            @endif
                        </a>
                        <div class="dropdown-menu dropdown-menu-end p-2" style="min-width: 320px; max-width: 380px;">
                            <h6 class="px-2 py-1 mb-1">Permintaan Rental</h6>
                            <div class="header-notifications-list">
                                @forelse($rentalIntegrationNotifications as $notification)
                                    <a class="dropdown-item text-wrap border-bottom py-2" href="{{ route('gudang.rental-integration.index') }}">
                                        <div class="fw-semibold">{{ $notification->reference ?: ($notification->direction === 'incoming' ? 'Permintaan Rental #' : 'Permintaan ke Rental #').$notification->id }}</div>
                                        <small class="text-muted">{{ $notification->direction === 'incoming' ? 'Masuk dari Rental' : 'Keluar ke Rental' }} · {{ $notification->lines->count() }} jenis barang · Status: {{ ucfirst($notification->status) }}</small>
                                    </a>
                                @empty
                                    <div class="dropdown-item text-muted small">Tidak ada permintaan Rental yang perlu diproses.</div>
                                @endforelse
                            </div>
                            <a class="dropdown-item text-center small fw-semibold mt-1" href="{{ route('gudang.rental-integration.index') }}">Lihat semua permintaan</a>
                        </div>
                    </li>
                    <li>
                        <div>
                            <a href="javascript:;"></a>
                            <div class="header-message-list">
                            </div>
                            <a href="javascript:;"></a>
                        </div>
                    </li>
                </ul>
            </div>
            <div class="user-box dropdown px-3">
                <a class="d-flex align-items-center nav-link dropdown-toggle gap-3 dropdown-toggle-nocaret" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="{{asset('images/profile/'. Auth::user()->image)}}" class="user-img" alt="user avatar">
                    <div class="user-info">
                        <p class="user-name mb-0">{{Auth::user()->name}}</p>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">

                    <li>
                        <a class="dropdown-item d-flex align-items-center" href="{{route('profile.edit.edit', Auth::user()->id)}}">
                            <i class="bx bx-user fs-5"></i><span>Edit Profile</span></a>
                    </li>
                    <li>
                        <div class="dropdown-divider mb-0"></div>
                    </li>
                    <li><a class="dropdown-item d-flex align-items-center" href="{{ route('logout') }}"
                           onclick="event.preventDefault();
						document.getElementById('logout-form').submit();"><i class="bx bx-log-out-circle"></i><span>Logout</span></a>
                    </li>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </ul>
            </div>
        </nav>
    </div>
</header>

@auth
@if(auth()->user()->hasRole('gudang') && auth()->user()->divisi_id)
@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.Echo) {
        window.Echo.private('integration.division.{{ (int) auth()->user()->divisi_id }}')
            .listen('.integration.transfer.updated', function () {
                window.location.reload();
            });
    }
});
</script>
@endpush
@endif
@endauth
