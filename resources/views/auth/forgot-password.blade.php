@extends('layouts.app')
@section('title', 'Şifremi unuttum — GreenLife')
@section('content')
<section class="auth-section"><div class="auth-layout"><div class="auth-card"><div class="eyebrow">HESAP GÜVENLİĞİ</div><h1>Şifreni yenile.</h1><p>Hesabına bağlı e-posta adresini yaz. Yenileme bağlantısı gönderelim.</p><form method="post" action="{{ route('password.email') }}">@csrf<label>E-posta<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>@error('email')<small class="field-error">{{ $message }}</small>@enderror<button class="button auth-submit">Bağlantı gönder</button></form><div class="auth-switch"><a href="{{ route('login') }}">Giriş sayfasına dön</a></div></div></div></section>
@endsection
