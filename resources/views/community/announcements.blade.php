@extends('layouts.app')
@section('title', 'Duyurularım — GreenLife')
@section('content')
<section class="admin-page"><div class="wrap"><p class="eyebrow">GREENLIFE TOPLULUĞU</p><h1>Duyurular</h1>@forelse($announcements as $announcement)<article class="workflow-card"><div><b>{{ $announcement->title }}</b><span>{{ $announcement->created_at->format('d.m.Y H:i') }}</span><p>{{ $announcement->body }}</p>@if($announcement->action_url)<a class="reader-tool" href="{{ $announcement->action_url }}">{{ $announcement->action_text ?: 'Ayrıntılara git' }}</a>@endif</div><form method="post" action="{{ route('announcements.dismiss', $announcement) }}">@csrf<button class="reader-tool">Kapat</button></form><form method="post" action="{{ route('announcements.delete', $announcement) }}">@csrf @method('DELETE')<button class="reader-tool">Listeden kaldır</button></form></article>@empty<p>Yeni duyuru yok.</p>@endforelse{{ $announcements->links() }}</div></section>
@endsection
