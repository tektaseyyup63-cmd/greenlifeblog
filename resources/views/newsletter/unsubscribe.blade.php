@extends('layouts.app')
@section('title', 'Bülten aboneliğini iptal et — GreenLife')
@section('content')
<section class="simple-page"><div class="wrap simple-card"><p class="eyebrow">GREENLIFE BÜLTENİ</p><h1>Abonelik isteğini iptal et</h1><p>Bu e-posta adresi için bülten aboneliğini sonlandırabilirsin.</p><form method="post" action="{{ route('newsletter.unsubscribe', [$subscription, $token]) }}">@csrf<button class="button button-muted">Aboneliği sonlandır</button></form></div></section>
@endsection
