{{-- Layout of the user side. Same theme, scripts and components as the admin layout. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Movies and TV series') · CineRate</title>
    <meta name="description" content="@yield('description', 'Browse movies and TV series, rate them, write reviews and keep a list of your favorites.')">
    <meta name="theme-color" content="#09090d">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/user.css') }}">
    <script>document.documentElement.classList.add('js');</script>
    <script src="{{ asset('js/admin.js') }}" defer></script>
    <script src="{{ asset('js/user.js') }}" defer></script>
</head>
<body class="user-side @yield('body-class')">
    <a href="#main" class="skip-link">Skip to content</a>

    @php
        $member = auth('web')->user();
        $section = request()->route('type');

        // One list of sections, used by both the navbar and the footer.
        $browseItems = [
            ['label' => 'Home',      'icon' => 'house', 'url' => route('home'),                   'active' => request()->routeIs('home')],
            ['label' => 'Movies',    'icon' => 'film',  'url' => route('titles.index', 'movies'), 'active' => $section === 'movies'],
            ['label' => 'TV Series', 'icon' => 'tv',    'url' => route('titles.index', 'series'), 'active' => $section === 'series'],
            ['label' => 'Community', 'icon' => 'users', 'url' => route('community.index'),        'active' => request()->routeIs('community.*')],
        ];
        if ($member) {
            $browseItems[] = ['label' => 'Favorites', 'icon' => 'heart', 'url' => route('favorites.index'), 'active' => request()->routeIs('favorites.index')];
        }
    @endphp

    <nav class="navbar" aria-label="Main">
        <div class="container navbar-inner">
            <a href="{{ route('home') }}" class="brand nav-brand" aria-label="CineRate home">
                <img src="{{ asset('images/logo.png') }}" class="brand-mark" alt="" aria-hidden="true">
                <span class="brand-name">CineRate</span>
            </a>

            <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="nav-menu" aria-label="Open menu" data-nav-toggle>
                <span class="nav-toggle-bars" aria-hidden="true"><span></span><span></span><span></span></span>
            </button>

            <div class="nav-menu" id="nav-menu" data-nav-menu>
                <ul class="nav-links">
                    @foreach ($browseItems as $item)
                        <li>
                            <a href="{{ $item['url'] }}" class="nav-link {{ $item['active'] ? 'is-active' : '' }}" @if ($item['active']) aria-current="page" @endif>
                                <i class="fa-solid fa-{{ $item['icon'] }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @unless ($member)
                    <div class="nav-actions nav-guest">
                        <x-button :href="route('login')" variant="ghost" size="sm">Login</x-button>
                        <x-button :href="route('register')" size="sm">Sign Up</x-button>
                    </div>
                @endunless
            </div>

            {{-- Account menu: outside .nav-menu, so it stays in the bar on phones. --}}
            @if ($member)
                <details class="menu account" data-menu data-account-menu>
                    <summary class="account-toggle {{ request()->routeIs('profile.*') ? 'is-active' : '' }}">
                        <x-avatar :user="$member" />
                        <span class="visually-hidden">Account menu for</span>
                        <span class="account-name">{{ $member->name }}</span>
                        <i class="fa-solid fa-chevron-down account-caret" aria-hidden="true"></i>
                    </summary>
                    <div class="menu-list">
                        <p class="menu-head"><strong>{{ $member->name }}</strong><span>{{ $member->email }}</span></p>
                        <a href="{{ route('profile.show') }}" class="menu-item" data-menu-item><i class="fa-solid fa-user" aria-hidden="true"></i> My Profile</a>
                        <a href="{{ route('profile.edit') }}" class="menu-item" data-menu-item><i class="fa-solid fa-pen" aria-hidden="true"></i> Edit Profile</a>
                        <form action="{{ route('logout') }}" method="POST" class="menu-divided">
                            @csrf
                            <button type="submit" class="menu-item"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Logout</button>
                        </form>
                    </div>
                </details>
            @endif
        </div>
    </nav>

    <main class="container main" id="main" tabindex="-1">
        @yield('content')
    </main>

    <footer class="footer">
        <div class="container footer-main">
            <div class="footer-brand">
                <a href="{{ route('home') }}" class="brand">
                    <img src="{{ asset('images/logo.png') }}" class="brand-mark" alt="" aria-hidden="true">
                    <span class="brand-name">CineRate</span>
                </a>
                <p>Movies and TV series, rated and reviewed by the people who watch them.</p>
            </div>

            <nav class="footer-nav" aria-label="Footer">
                <div class="footer-col">
                    <h2 class="footer-heading">Browse</h2>
                    <ul>
                        @foreach ($browseItems as $item)
                            <li><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
                        @endforeach
                    </ul>
                </div>

                <div class="footer-col">
                    <h2 class="footer-heading">Account</h2>
                    <ul>
                        @if ($member)
                            <li><a href="{{ route('profile.show') }}">My Profile</a></li>
                            <li><a href="{{ route('profile.edit') }}">Edit Profile</a></li>
                        @else
                            <li><a href="{{ route('login') }}">Login</a></li>
                            <li><a href="{{ route('register') }}">Sign Up</a></li>
                        @endif
                    </ul>
                </div>
            </nav>
        </div>

        <div class="container footer-bottom">
            <span>&copy; {{ date('Y') }} CineRate. All rights reserved.</span>
            <a href="#main" class="footer-top">Back to top <i class="fa-solid fa-arrow-up" aria-hidden="true"></i></a>
        </div>
    </footer>

    {{-- Flash notifications --}}
    <div class="toast-stack" aria-live="polite">
        @if (session('success'))
            <x-alert type="success" :timeout="5000" class="toast">{{ session('success') }}</x-alert>
        @endif
    </div>

    {{-- Shared confirmation dialog: used by every form that has data-confirm --}}
    <x-modal id="confirm-dialog" icon="trash-can" title="Are you sure?">
        <p class="modal-text" data-confirm-message></p>
        <x-slot:actions>
            <x-button variant="ghost" value="cancel">Cancel</x-button>
            <x-button variant="danger" value="confirm" icon="trash-can">Yes, delete</x-button>
        </x-slot:actions>
    </x-modal>
</body>
</html>
