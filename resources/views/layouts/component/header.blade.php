@php
    $rentalIntegrationNotifications = collect();
    $rentalIntegrationUnreadCount = 0;
    if (Auth::check() && Auth::user()->hasRole('gudang') && Auth::user()->divisi_id) {
        $rentalIntegrationNotifications = \App\Models\RentalIntegrationTransfer::with('lines')
            ->where('direction', 'incoming')
            ->where('source_division_id', Auth::user()->divisi_id)
            ->whereIn('status', ['pending', 'return_requested'])
            ->latest()
            ->take(6)
            ->get();

        $rentalIntegrationUnreadCount = \App\Models\RentalIntegrationTransfer::query()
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
                                <span id="rental-integration-notification-badge" class="integration-notification-badge badge rounded-pill bg-danger">{{ $rentalIntegrationUnreadCount }}</span>
                            @else
                                <span id="rental-integration-notification-badge" class="integration-notification-badge badge rounded-pill bg-danger d-none">0</span>
                            @endif
                        </a>
                        <div class="integration-notification-panel position-absolute end-0 mt-2 bg-white border rounded shadow-lg p-2 d-none" data-rental-integration-notification-panel role="region" aria-label="Permintaan Rental">
                            <h6 class="px-2 py-1 mb-1">Permintaan Rental</h6>
                            <button type="button" class="btn btn-sm btn-outline-primary w-100 mb-2" data-enable-desktop-notifications data-push-public-key="{{ config('webpush.vapid.public_key') }}" data-push-subscribe-url="{{ route('push.subscribe') }}" data-push-worker-url="{{ asset('sw.js') }}">Aktifkan notifikasi desktop</button>
                            <div class="integration-notification-items">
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
                <a class="d-flex align-items-center nav-link gap-3" href="#" role="button"
                   data-profile-dropdown-trigger aria-expanded="false">
                    <img src="{{asset('images/profile/'. Auth::user()->image)}}" class="user-img" alt="user avatar">
                    <div class="user-info">
                        <p class="user-name mb-0">{{Auth::user()->name}}</p>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" data-profile-dropdown-menu aria-hidden="true">
                    <li>
                        <a class="dropdown-item d-flex align-items-center" href="{{route('profile.edit.edit', Auth::user()->id)}}">
                            <i class="bx bx-user fs-5"></i><span>Edit Profile</span>
                        </a>
                    </li>
                    <li><div class="dropdown-divider mb-0"></div></li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center" href="{{ route('logout') }}"
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <i class="bx bx-log-out-circle"></i><span>Logout</span>
                        </a>
                    </li>
                </ul>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>
        </nav>
    </div>
</header>

<style>
.integration-notification-badge {
    position: absolute;
    top: -2px;
    right: -5px;
    left: auto;
    transform: none;
    z-index: 2;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 17px;
    height: 17px;
    padding: 0 4px;
    border: 2px solid #fff;
    border-radius: 999px;
    box-sizing: border-box;
    font-size: 10px;
    font-weight: 700;
    line-height: 1;
    white-space: nowrap;
}
.integration-notification-panel {
    position: fixed !important;
    z-index: 1080;
    top: 4.25rem;
    right: 1rem;
    left: auto;
    width: min(380px, calc(100vw - 2rem));
    max-height: min(70vh, 620px);
    overflow-y: auto;
    overflow-x: hidden;
    overscroll-behavior: contain;
}
.integration-notification-panel .integration-notification-items {
    position: relative;
    min-width: 0;
    height: auto !important;
    max-height: min(52vh, 420px);
    overflow-y: auto;
}
.integration-notification-panel .dropdown-item {
    white-space: normal;
    overflow-wrap: anywhere;
    line-height: 1.45;
    padding: .75rem .65rem;
}
.integration-notification-panel h6 {
    font-weight: 700;
}
@media (max-width: 767.98px) {
    header .topbar .navbar {
        gap: .5rem !important;
        flex-wrap: nowrap;
        min-width: 0;
    }
    header .topbar .card-title {
        min-width: 0;
        max-width: 42vw;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 1rem;
        margin-bottom: 0;
    }
    header .topbar .user-box {
        padding-left: .25rem !important;
        padding-right: .25rem !important;
    }
    header .topbar .user-info {
        display: none;
    }
    .integration-notification-panel {
        position: fixed !important;
        top: 4.25rem;
        left: .5rem;
        right: .5rem;
        width: auto;
        max-width: none;
        max-height: calc(100dvh - 5rem);
        margin-top: 0 !important;
        border-radius: .75rem !important;
        padding: .65rem !important;
    }
    .integration-notification-panel .dropdown-item {
        padding: .85rem .65rem;
    }
}
@media (max-width: 380px) {
    header .topbar .card-title {
        max-width: 32vw;
        font-size: .9rem;
    }
}

.user-box {
    position: relative;
}
.user-box [data-profile-dropdown-menu] {
    display: none !important;
    position: absolute !important;
    top: calc(100% + 8px) !important;
    right: 0 !important;
    left: auto !important;
    z-index: 2000 !important;
    min-width: 190px;
    margin: 0 !important;
    padding: .5rem 0;
    background: #fff;
    border: 1px solid rgba(0, 0, 0, .1);
    border-radius: .5rem;
    box-shadow: 0 5px 20px rgba(0, 0, 0, .15);
}
.user-box [data-profile-dropdown-menu].is-open {
    display: block !important;
}
</style>


@auth
<script>
document.addEventListener('DOMContentLoaded', function () {
    const enableDesktopNotifications = document.querySelector('[data-enable-desktop-notifications]');

    if (enableDesktopNotifications && 'Notification' in window) {
        const updateNotificationButton = function (message) {
            enableDesktopNotifications.textContent = message || (Notification.permission === 'denied'
                ? 'Notifikasi diblokir browser'
                : (Notification.permission === 'granted' ? 'Aktifkan notifikasi push' : 'Aktifkan notifikasi desktop'));
            enableDesktopNotifications.disabled = Notification.permission === 'denied';
        };
        updateNotificationButton();
        enableDesktopNotifications.addEventListener('click', async function () {
            enableDesktopNotifications.disabled = true;
            try {
                let permission = Notification.permission;
                if (permission === 'default') {
                    permission = await Notification.requestPermission();
                }
                if (permission !== 'granted') {
                    updateNotificationButton(permission === 'denied' ? 'Notifikasi diblokir browser' : 'Izin notifikasi belum diberikan');
                    return;
                }

                if (typeof window.enableIntegrationPushNotifications !== 'function') {
                    throw new Error('Modul Web Push belum dimuat. Muat ulang halaman dan coba lagi.');
                }

                await window.enableIntegrationPushNotifications(enableDesktopNotifications);
                new Notification('Notifikasi berhasil diaktifkan', {
                    body: 'Pemberitahuan permintaan stok dan retur akan muncul di desktop.',
                    icon: @json(asset('favicon.ico')),
                    tag: 'integration-notification-enabled'
                });
            } catch (error) {
                console.error('Gagal mengaktifkan Web Push:', error);
                updateNotificationButton('Gagal: ' + (error.message || 'Periksa Console'));
                enableDesktopNotifications.disabled = false;
            }
        });
    } else if (enableDesktopNotifications) {
        enableDesktopNotifications.textContent = 'Browser tidak mendukung notifikasi desktop';
        enableDesktopNotifications.disabled = true;
    }

    const showIntegrationDesktopNotification = function (status) {
        const isReturn = status === 'return_requested';
        const title = isReturn ? 'Permintaan retur barang' : 'Permintaan stok baru';
        const body = (isReturn ? 'Ada pengajuan retur barang dari RentalAdhijasa.' : 'Ada permintaan barang baru dari RentalAdhijasa.');

        if ('Notification' in window && Notification.permission === 'granted') {
            const notification = new Notification(title, {
                body: body,
                icon: '/favicon.ico',
                tag: 'integration-transfer-' + (isReturn ? 'return' : 'request'),
                renotify: true
            });
            notification.onclick = function () {
                window.focus();
                window.location.href = @json(route('gudang.rental-integration.index'));
                notification.close();
            };
        }
    };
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
            .listen('.integration.transfer.requested', function (event) {

                window.setTimeout(function () { window.location.reload(); }, 700);
            })
            .listen('.integration.transfer.return.requested', function (event) {

                window.setTimeout(function () { window.location.reload(); }, 700);
            });
    }
    @endif
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.user-box').forEach(function (userBox) {
        const trigger = userBox.querySelector('[data-profile-dropdown-trigger]');
        const menu = userBox.querySelector('[data-profile-dropdown-menu]');
        if (!trigger || !menu) return;

        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            const willOpen = !menu.classList.contains('is-open');

            document.querySelectorAll('[data-profile-dropdown-menu].is-open').forEach(function (openMenu) {
                openMenu.classList.remove('is-open');
                openMenu.setAttribute('aria-hidden', 'true');
                const openTrigger = openMenu.parentElement.querySelector('[data-profile-dropdown-trigger]');
                if (openTrigger) openTrigger.setAttribute('aria-expanded', 'false');
            });

            if (willOpen) {
                menu.classList.add('is-open');
                menu.setAttribute('aria-hidden', 'false');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });

        menu.addEventListener('click', function (event) {
            event.stopPropagation();
        });
    });

    document.addEventListener('click', function () {
        document.querySelectorAll('[data-profile-dropdown-menu].is-open').forEach(function (menu) {
            menu.classList.remove('is-open');
            menu.setAttribute('aria-hidden', 'true');
            const trigger = menu.parentElement.querySelector('[data-profile-dropdown-trigger]');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.querySelectorAll('[data-profile-dropdown-menu].is-open').forEach(function (menu) {
                menu.classList.remove('is-open');
                menu.setAttribute('aria-hidden', 'true');
                const trigger = menu.parentElement.querySelector('[data-profile-dropdown-trigger]');
                if (trigger) trigger.setAttribute('aria-expanded', 'false');
            });
        }
    });
});
</script>

@endauth

<script src="{{ asset('js/integration-web-push.js') }}" defer></script>
