@extends('ciso.layout')
@section('title', 'Masuk')
@section('content')
    <section class="login-panel" aria-labelledby="login-title">
        @include('ciso.logo')
        <h1 id="login-title">Helpdesk CISO</h1>
        <p class="muted">Masuk dengan akun internal Divisi CISO.</p>
        <form method="post" action="{{ route('login.store') }}" class="login-form">
            @csrf
            <div class="field">
                <label for="email">{{ app()->isLocal() ? 'Email atau username' : 'Email' }}</label>
                <input id="email" name="email" type="{{ app()->isLocal() ? 'text' : 'email' }}" autocomplete="username" maxlength="255"
                       value="{{ old('email') }}" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')
                <span class="field-error" id="email-error" role="alert">{{ $message }}</span>
                @enderror
            </div>
            <div class="field">
                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required
                       maxlength="255" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password')
                <span class="field-error" id="password-error" role="alert">{{ $message }}</span>
                @enderror
            </div>
            <button type="submit" class="button primary">Masuk</button>
        </form>
    </section>
@endsection
