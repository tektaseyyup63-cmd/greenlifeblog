@extends('layouts.app')
@section('title','Oturum süresi doldu — GreenLife')
@section('content')<section class="error-page"><span>419</span><div class="eyebrow">OTURUM YENİLENMELİ</div><h1>Bir kez daha deneyelim.</h1><p>Güvenlik oturumunun süresi dolmuş olabilir.</p><a class="button" href="{{ route('home') }}">Ana sayfaya dön ↗</a></section>@endsection
