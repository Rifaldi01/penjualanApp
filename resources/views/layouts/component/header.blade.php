@php
    $rentalIntegrationNotifications = collect();
    $rentalIntegrationUnreadCount = 0;
    if (Auth::check() && Auth::user()->hasRole('gudang') && Auth::user()->divisi_id) {
        $rentalIntegrationNotifications = \\App\\Models\\RentalIntegrationTransfer::with('lines')
            ->where('direction', 'incoming')
            ->where('source_division_id', Auth::user()->divisi_id)
            ->whereIn('status', ['pending', 'return_requested'])
            ->latest()
            ->take(6)
            ->get();

        $rentalIntegrationUnreadCount = \\App\\Models\\RentalIntegrationTransfer::query()
            ->where('direction', 'incoming')
            ->where('source_division_id', Auth::user()->divisi_id)
            ->whereIn('status', ['pending', 'return_requested'])
            ->whereRaw("NOT EXISTS (SELECT 1 FROM rental_integration_notification_reads r WHERE r.user_id = ? AND r.transfer_id = rental_integration_transfers.id AND r.notification_type = CASE WHEN rental_integration_transfers.status = 'return_requested' THEN 'return' ELSE 'request' END)", [Auth::id()])
            ->count();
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

                    <li class="nav-item position-relative">
                        <a class="nav-link position-relative" href="#" role="button" aria-expanded="false" title="Notifikasi permintaan Rental" data-rental-integration-notification-trigger>
                            <i class="bx bx-bell fs-4 text-white"></i>
                            @if($rentalIntegrationUnreadCount)
                                <span id="rental-integration-notification-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $rentalIntegrationUnreadCount }}</span>
                            @else
                                <span id="rental-integration-notification-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none">0</span>
                            @endif
                        </a>
                        <div class="position-absolute end-0 mt-2 bg-white border rounded shadow-lg p-2 d-none" data-rental-integration-notification-panel style="z-index: 1080; min-width: 320px; max-width: min(380px, 90vw); max-height: 70vh; overflow-y: auto;">
                            <h6 class="px-2 py-1 mb-1">Permintaan Rental</h6>
                            <div class="header-notifications-list">
                                @forelse($rentalIntegrationNotifications as $notification)
                                    <a class="dropdown-item text-wrap border-bottom py-2" href="{{ route('gudang.rental-integration.index') }}">
                                        <div class="fw-semibold">{{ $notification->status === 'return_requested' ? 'Retur dari Rental #'.$notification->id : ($notification->reference ?: 'Permintaan Rental #'.$notification->id) }}</div>
                                        <small class="text-muted">{{ $notification->lines->count() }} jenis barang · {{ $notification->status === 'return_requested' ? 'Menunggu konfirmasi retur' : 'Status: '.ucfirst($notification->status) }}</small>
                                    </a>
                                @empty
                                    <div class="dropdown-item text-muted small">Belum ada permintaan baru dari Rental.</div>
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
<script>
document.addEventListener('DOMContentLoaded', function () {
    const trigger = document.querySelector('[data-rental-integration-notification-trigger]');
    const panel = document.querySelector('[data-rental-integration-notification-panel]');
    const badge = document.getElementById('rental-integration-notification-badge');
    let markedAsRead = false;

    if (trigger && panel) {
        trigger.addEventListener('click', async function (event) {
            event.preventDefault();
            const willOpen = panel.classList.contains('d-none');
            panel.classList.toggle('d-none', !willOpen);
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

            if (willOpen && !markedAsRead) {
                try {
                    const response = await fetch(@json(route('gudang.rental-integration.notifications.read')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    });
                    if (!response.ok) throw new Error('Gagal menandai notifikasi telah dibaca.');
                    markedAsRead = true;
                    if (badge) badge.classList.add('d-none');
                } catch (error) {
                    console.error(error);
                }
            }
        });

        document.addEventListener('click', function (event) {
            if (!panel.contains(event.target) && !trigger.contains(event.target)) {
                panel.classList.add('d-none');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                panel.classList.add('d-none');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    @if(auth()->user()->hasRole('gudang') && auth()->user()->divisi_id)
    if (window.Echo) {
        window.Echo.private('integration.division.{{ (int) auth()->user()->divisi_id }}')
            .listen('.integration.transfer.requested', function () { window.location.reload(); })
            .listen('.integration.transfer.return.requested', function () { window.location.reload(); });
    }
    @endif
});
</script>
@endauth
