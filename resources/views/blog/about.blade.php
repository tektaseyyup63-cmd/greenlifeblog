@extends('layouts.app')
@section('title', 'Hakkımızda — GreenLife')
@section('content')
<section class="simple-page"><article class="wrap simple-card privacy-copy"><p class="eyebrow">GREENLIFE</p><h1>Merakla başlayan bir keşif.</h1><p>GreenLife; bilim, tarih, psikoloji, uzay, doğa ve insanı anlamaya yönelik içerikleri bir araya getiren bağımsız bir keşif ve bilgi yayınıdır.</p><h2>Yayın yaklaşımımız</h2><p>Soruları dikkatle ele alır, kaynakları okuyucuyla paylaşır ve yeni bilgileri öğrenmeye açık biçimde sunarız. Yazılarımızın arkasında yazar ve editör emeği bulunur.</p><a href="{{ route('contact.create') }}">Bize ulaşın</a></article></section>
@endsection
