@extends('layouts.app')
@section('title','Giriş yap — GreenLife')
@section('content')
<section class="auth-section"><div class="auth-layout">
    @include('layouts.partials.auth-visual')
    <div class="auth-card"><div class="eyebrow">YENİDEN MERHABA</div><h1>Keşfe devam et.</h1><p>GreenLife hesabına giriş yap.</p>
        <form method="post" action="{{ route('login.store') }}">@csrf
            <label>E-posta<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>@error('email')<small class="field-error">{{ $message }}</small>@enderror
            <label>Şifre<input type="password" name="password" required autocomplete="current-password"></label>@error('password')<small class="field-error">{{ $message }}</small>@enderror
            <label class="check-label"><input type="checkbox" name="remember"> Beni hatırla</label><button class="button auth-submit">Giriş yap ↗</button><a class="forgot-password-link" href="{{ route('password.request') }}">Şifremi unuttum</a>
        </form>
        @error('social')<small class="field-error">{{ $message }}</small>@enderror
        <div class="oauth-actions"><a class="reader-tool" href="{{ route('oauth.redirect','google') }}">Google ile giriş yap</a><a class="reader-tool" href="{{ route('oauth.redirect','github') }}">GitHub ile giriş yap</a></div>
        <div class="auth-switch">Hesabın yok mu? <a href="{{ route('register') }}">Aramıza katıl</a></div>
    </div>
</div></section>
@endsection
