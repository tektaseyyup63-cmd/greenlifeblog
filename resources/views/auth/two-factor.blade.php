@extends('layouts.app')
@section('title','İki aşamalı giriş — GreenLife')
@section('content')
<section class="auth-section"><div class="auth-layout">
    @include('layouts.partials.auth-visual')
    <div class="auth-card"><div class="eyebrow">HESAP GÜVENLİĞİ</div><h1>Girişini doğrula</h1><p>Authenticator kodunu veya kullanılmamış bir yedek kodu yaz.</p>
        <form method="post" action="{{ route('login.two-factor.verify') }}">@csrf<label>Doğrulama kodu<input name="code" autocomplete="one-time-code" required autofocus></label>@error('code')<small class="field-error">{{ $message }}</small>@enderror<button class="button auth-submit">Giriş yap</button></form>
    </div>
</div></section>
@endsection
