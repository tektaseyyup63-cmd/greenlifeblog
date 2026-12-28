@extends('layouts.app')
@section('title', 'İletişim mesajları — GreenLife')
@section('content')
<section class="admin-page"><div class="wrap"><div class="admin-heading"><div><p class="eyebrow">GREENLIFE CONTROL</p><h1>İletişim mesajları</h1></div></div><div class="contact-inbox">@forelse($messages as $message)<article class="workflow-card"><div><b>{{ $message->subject }}</b><span>{{ $message->name }} · {{ $message->email }} · {{ $message->created_at->format('d.m.Y H:i') }}</span><p>{{ $message->message }}</p><span>Durum: {{ $message->status==='replied'?'Yanıtlandı':'Açık' }}</span></div><form class="editor-form" method="post" action="{{ route('admin.contact.reply', $message) }}">@csrf<label>Yanıt<textarea name="admin_reply" rows="4" required>{{ $message->admin_reply }}</textarea></label><button class="reader-tool">Yanıtı kaydet ve gönder</button></form></article>@empty<p>Henüz iletişim mesajı yok.</p>@endforelse</div>{{ $messages->links() }}</div></section>
@endsection
