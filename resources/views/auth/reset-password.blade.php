@extends('layouts.app')
@section('title', 'Şifreyi yenile — GreenLife')
@section('content')
<section class="auth-section"><div class="auth-layout"><div class="auth-card"><div class="eyebrow">HESAP GÜVENLİĞİ</div><h1>Yeni şifre belirle.</h1><form method="post" action="{{ route('password.reset') }}">@csrf<input type="hidden" name="token" value="{{ $token }}"><label>E-posta<input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email"></label>@error('email')<small class="field-error">{{ $message }}</small>@enderror<label>Yeni şifre<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>@error('password')<small class="field-error">{{ $message }}</small>@enderror<label>Yeni şifreyi doğrula<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label><button class="button auth-submit">Şifremi yenile</button></form></div></div></section>
@endsection
