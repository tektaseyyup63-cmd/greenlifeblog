@extends('layouts.app')
@section('title','Sayfa bulunamadı — GreenLife')
@section('content')<section class="error-page"><span>404</span><div class="eyebrow">BU SAYFA KEŞFEDİLEMEDİ</div><h1>İzini kaybettik.</h1><p>Aradığın sayfa taşınmış ya da hiç var olmamış olabilir.</p><a class="button" href="{{ route('home') }}">Ana sayfaya dön ↗</a></section>@endsection
