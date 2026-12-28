@extends('layouts.app')
@section('title','Planlı bakım — GreenLife')
@section('content')<section class="error-page scheduled-maintenance"><span>✳</span><div class="eyebrow">PLANLI BAKIM</div><h1>Bir keşif molası veriyoruz.</h1><p>{{ $window->message }}</p><p>Yeniden açılış: {{ $window->ends_at->format('d.m.Y H:i') }}</p></section>@endsection
