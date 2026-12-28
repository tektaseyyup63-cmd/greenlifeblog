@extends('layouts.app')
@section('title', 'Bülten aboneliği doğrulandı — GreenLife')
@section('content')
<section class="simple-page"><div class="wrap simple-card"><p class="eyebrow">GREENLIFE BÜLTENİ</p><h1>Aboneliğiniz doğrulandı.</h1><p>Yeni keşiflerden haberdar olmak için e-posta listenize katıldınız.</p><a class="button" href="{{ route('home') }}">GreenLife’a dön</a></div></section>
@endsection
