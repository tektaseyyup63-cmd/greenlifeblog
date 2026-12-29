@extends('layouts.app')

@section('title', 'Bildirimler — GreenLife')

@section('content')
    <section class="admin-page notification-page">
        <div class="wrap form-wrap">
            <header class="notification-page-header">
                <div class="eyebrow">TOPLULUK</div>
                <h1>Bildirimler</h1>
            </header>

            <section class="notification-list" aria-label="Bildirim geçmişi">
                @forelse ($notifications as $notification)
                    <a class="workflow-card notification-card" href="{{ $notification->data['url'] ?? '#' }}">
                        <b>{{ $notification->data['title'] ?? 'Yeni bildirim' }}</b>
                        @if(!empty($notification->data['message']))
                            <p>{{ $notification->data['message'] }}</p>
                        @endif
                        <span>{{ $notification->data['author'] ?? 'GreenLife' }} · {{ $notification->created_at->diffForHumans() }}</span>
                    </a>
                @empty
                    <p class="notification-empty">Şimdilik yeni bildiriminiz yok.</p>
                @endforelse
            </section>

            {{ $notifications->links() }}
        </div>
    </section>
@endsection
