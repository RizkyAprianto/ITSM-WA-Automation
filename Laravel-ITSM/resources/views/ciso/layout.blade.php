<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Helpdesk CISO</title>
    <link rel="stylesheet" href="{{ asset('css/ciso.css') }}">
</head>
<body class="@auth console @else access @endauth">
<a class="skip-link" href="#main">Lewati ke konten utama</a>
@auth
    <aside class="sidebar">
        <div class="brand">
            @include('ciso.logo')
            <span>Helpdesk CISO</span>
        </div>
        <nav aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
            <a href="{{ route('tickets.index') }}" @if(request()->routeIs('tickets.*')) aria-current="page" @endif>Daftar tiket</a>
        </nav>
    </aside>
    <div class="workspace">
        <header class="topbar">
            <span>Divisi CISO</span>
            <div class="account">
                <div class="identity">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>{{ auth()->user()->role === 'admin' ? 'Admin CISO' : 'Petugas CISO' }}</span>
                </div>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="button secondary">Keluar</button>
                </form>
            </div>
        </header>
        <main class="work-area" id="main" tabindex="-1">
            @yield('content')
        </main>
    </div>
@else
    <main class="login-shell" id="main" tabindex="-1">
        @yield('content')
    </main>
@endauth
</body>
</html>
