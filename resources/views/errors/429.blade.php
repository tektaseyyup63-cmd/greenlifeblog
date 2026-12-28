@extends('layouts.app')
@section('title','Çok hızlı işlem — GreenLife')
@section('content')<section class="error-page"><span>429</span><div class="eyebrow">KISA BİR NEFES</div><h1>Biraz yavaşlayalım.</h1><p>Bu işlem kısa sürede çok kez denendi. Biraz sonra yeniden deneyebilirsin.</p><a class="button" href="{{ route('home') }}">Ana sayfaya dön ↗</a></section>@endsection
