@extends('layouts.app')
@section('title', 'Bülten aboneliğini doğrula — GreenLife')
@section('content')
<section class="simple-page"><div class="wrap simple-card"><p class="eyebrow">GREENLIFE BÜLTENİ</p><h1>E-posta adresini doğrula</h1><p>Abonelik isteğini tamamlamak için aşağıdaki düğmeye bas.</p><form method="post" action="{{ route('newsletter.confirm', [$subscription, $token]) }}">@csrf<button class="button">Aboneliği doğrula</button></form></div></section>
@endsection
