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
                   data-bs-toggle="dropdown"
                   aria-expanded="false">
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

                <ul class="dropdown-menu dropdown-menu-end">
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
