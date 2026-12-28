@extends('layouts.app')
@section('title','Erişim izni yok — GreenLife')
@section('content')<section class="error-page"><span>403</span><div class="eyebrow">BU ALAN KAPALI</div><h1>Bu sayfa sana açık değil.</h1><p>Hesabının bu bölüme erişim izni bulunmuyor.</p><a class="button" href="{{ route('home') }}">Ana sayfaya dön ↗</a></section>@endsection
