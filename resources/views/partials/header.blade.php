<a class="skip-link" href="#main">Ugrás a tartalomra</a>
<header class="site-header">
    <a class="brand" href="{{ route('home') }}" aria-label="CARHUB kezdőlap">CAR<span>HUB</span></a>
    <button class="menu-toggle" aria-expanded="false" aria-controls="main-nav" type="button">Menü <span aria-hidden="true">☰</span></button>
</header>
<aside class="app-sidebar" id="main-nav" aria-label="Oldalsó navigáció">
    <a class="brand sidebar-brand" href="{{ route('home') }}" aria-label="CARHUB kezdőlap">CAR<span>HUB</span></a>
    <p class="sidebar-label">Munkaterület</p>
    <nav class="sidebar-links" aria-label="Fő navigáció">
        <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif><x-icon name="grid"/>Kezdőlap</a>
        <a href="{{ route('cars.index') }}" @if(request()->routeIs('cars.*')) aria-current="page" @endif><x-icon name="car"/>Autók</a>
        <a href="{{ route('garage.index') }}" @if(request()->routeIs('garage.*','build.*')) aria-current="page" @endif><x-icon name="garage"/>Garázs</a>
        <a href="{{ route('workshop.select') }}" @if(request()->routeIs('workshop.*')) aria-current="page" @endif><x-icon name="wrench"/>Műhely</a>
        <a href="{{ route('parts.index') }}" @if(request()->routeIs('parts.*')) aria-current="page" @endif><x-icon name="tag"/>Árlista</a>
        @can('admin')<a href="{{ route('admin.index') }}" @if(request()->routeIs('admin.*')) aria-current="page" @endif><x-icon name="grid"/>Adminisztráció</a>@endcan
    </nav>
    <div class="sidebar-account">
        @auth
            <a class="account-link" href="{{ route('profile') }}"><x-icon name="user"/><span><strong>{{ auth()->user()->name }}</strong><small>Saját fiók</small></span></a>
            <form action="{{ route('logout') }}" method="post">@csrf<button class="sidebar-logout" type="submit"><x-icon name="logout"/>Kilépés</button></form>
        @else
            <a class="account-link" href="{{ route('login') }}"><x-icon name="user"/><span>Bejelentkezés</span></a>
            <a class="button" href="{{ route('register') }}">Garázs indítása <x-icon name="arrow"/></a>
        @endauth
    </div>
</aside>
