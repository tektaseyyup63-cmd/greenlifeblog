@extends('layouts.app')
@section('title','Hesap oluştur — GreenLife')
@section('content')
<section class="auth-section"><div class="auth-layout">
    @include('layouts.partials.auth-visual')
    <div class="auth-card"><div class="eyebrow">MERAKLI ZİHİNLERE</div><h1>Yolculuğa katıl.</h1><p>Yorumlarını paylaş, yeni fikirler keşfet.</p>
        <form method="post" action="{{ route('register.store') }}">@csrf
            <label>Ad soyad<input name="name" value="{{ old('name') }}" required autocomplete="name"></label>@error('name')<small class="field-error">{{ $message }}</small>@enderror
            <label>E-posta<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>@error('email')<small class="field-error">{{ $message }}</small>@enderror
            <label>Şifre<input type="password" name="password" required autocomplete="new-password"></label>@error('password')<small class="field-error">{{ $message }}</small>@enderror
            <label>Şifreyi doğrula<input type="password" name="password_confirmation" required autocomplete="new-password"></label><button class="button auth-submit">Hesap oluştur ↗</button>
        </form>
        <div class="auth-switch">Zaten üye misin? <a href="{{ route('login') }}">Giriş yap</a></div>
    </div>
</div></section>
@endsection
