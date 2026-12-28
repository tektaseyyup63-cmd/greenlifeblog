@extends('layouts.app')
@section('title','Bir şeyler ters gitti — GreenLife')
@section('content')<section class="error-page"><span>500</span><div class="eyebrow">KÜÇÜK BİR AKSAKLIK</div><h1>Bir mola veriyoruz.</h1><p>Beklenmeyen bir durum oluştu. Birazdan yeniden deneyebilirsin.</p><a class="button" href="{{ route('home') }}">Ana sayfaya dön ↗</a></section>@endsection
