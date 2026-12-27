<header>
    <div class="topbar d-flex align-items-center">
        <nav class="navbar navbar-expand gap-3 bg-gradient-orange">
            <div class="mobile-toggle-menu"><i class='bx bx-menu'></i>
            </div>
                <a href="javascript:;" class="btn d-flex align-items-center"></a>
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

                        <div class="dropdown-menu dropdown-menu-end">
                            <a href="javascript:;">

                            </a>
                            <div class="header-notifications-list">
                                <a class="dropdown-item" href="javascript:;">
                                </a>
                            </div>
                            <a href="javascript:;">
                            </a>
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
                <a class="d-flex align-items-center nav-link dropdown-toggle gap-3 dropdown-toggle-nocaret"
                   href="#"
                   role="button"
                   aria-expanded="false"
                   data-profile-dropdown-trigger>
                    @if(Auth::user()->image)
                        <img src="{{ asset('images/profile/' . ltrim(Auth::user()->image, '/')) }}"
                             class="user-img"
                             alt="User avatar">
                    @else
                        <i class="bx bx-user-circle fs-3 text-white" aria-hidden="true"></i>
                    @endif
                    <div class="user-info">
                        <p class="user-name mb-0">{{ Auth::user()->name }}</p>
                    </div>
                </a>

                <ul class="dropdown-menu dropdown-menu-end" data-profile-dropdown-menu aria-hidden="true">
                    <li>
                        <a class="dropdown-item d-flex align-items-center" href="{{ route('profile.edit.edit', Auth::id()) }}">
                            <i class="bx bx-user fs-5 me-2"></i>
                            <span>Edit Profile</span>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <button type="submit"
                                form="logout-form"
                                class="dropdown-item d-flex align-items-center">
                            <i class="bx bx-log-out-circle fs-5 me-2"></i>
                            <span>Logout</span>
                        </button>
                    </li>
                </ul>

                <form id="logout-form"
                      action="{{ route('logout') }}"
                      method="POST"
                      class="d-none">
                    @csrf
                </form>
            </div>
                </nav>
    </div>
</header>
<style>
.user-box { position: relative; }
.user-box [data-profile-dropdown-menu] {
    display: none !important;
    position: absolute !important;
    top: calc(100% + .35rem) !important;
    right: 0 !important;
    left: auto !important;
    z-index: 2000 !important;
    min-width: 190px;
    margin: 0 !important;
}
.user-box [data-profile-dropdown-menu].is-open { display: block !important; }
</style>
<script>
(function () {
    function initializeProfileDropdown() {
        document.querySelectorAll('.user-box [data-profile-dropdown-trigger]').forEach(function (trigger) {
            if (trigger.dataset.profileDropdownReady === '1') return;
            trigger.dataset.profileDropdownReady = '1';
            var userBox = trigger.closest('.user-box');
            var menu = userBox ? userBox.querySelector('[data-profile-dropdown-menu]') : null;
            if (!menu) return;

            function closeMenu() {
                menu.classList.remove('is-open');
                menu.setAttribute('aria-hidden', 'true');
                trigger.setAttribute('aria-expanded', 'false');
            }

            trigger.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                var shouldOpen = !menu.classList.contains('is-open');
                document.querySelectorAll('.user-box [data-profile-dropdown-menu].is-open').forEach(function (openedMenu) {
                    openedMenu.classList.remove('is-open');
                    openedMenu.setAttribute('aria-hidden', 'true');
                    var openedTrigger = openedMenu.closest('.user-box').querySelector('[data-profile-dropdown-trigger]');
                    if (openedTrigger) openedTrigger.setAttribute('aria-expanded', 'false');
                });
                if (shouldOpen) {
                    menu.classList.add('is-open');
                    menu.setAttribute('aria-hidden', 'false');
                    trigger.setAttribute('aria-expanded', 'true');
                }
            });

            menu.addEventListener('click', function (event) { event.stopPropagation(); });
        });

        if (!document.documentElement.dataset.profileDropdownGlobalReady) {
            document.documentElement.dataset.profileDropdownGlobalReady = '1';
            document.addEventListener('click', function () {
                document.querySelectorAll('.user-box [data-profile-dropdown-menu].is-open').forEach(function (menu) {
                    menu.classList.remove('is-open');
                    menu.setAttribute('aria-hidden', 'true');
                    var trigger = menu.closest('.user-box').querySelector('[data-profile-dropdown-trigger]');
                    if (trigger) trigger.setAttribute('aria-expanded', 'false');
                });
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    document.querySelectorAll('.user-box [data-profile-dropdown-menu].is-open').forEach(function (menu) {
                        menu.classList.remove('is-open');
                        menu.setAttribute('aria-hidden', 'true');
                        var trigger = menu.closest('.user-box').querySelector('[data-profile-dropdown-trigger]');
                        if (trigger) trigger.setAttribute('aria-expanded', 'false');
                    });
                }
            });
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeProfileDropdown);
    } else {
        initializeProfileDropdown();
    }
})();
</script>
