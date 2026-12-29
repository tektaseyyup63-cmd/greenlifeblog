@extends('layouts.app')

@section('title', 'Yönetim paneli — GreenLife')

@section('content')
    <section class="admin-page admin-dashboard">
        <div class="wrap admin-dashboard-wrap">
            <header class="admin-heading">
                <div>
                    <div class="eyebrow">GREENLIFE STÜDYOSU</div>
                    <h1>Merhaba, {{ auth()->user()->name }}.</h1>
                    <p>İçeriklerini ve keşif alanlarını buradan yönet.</p>
                </div>
                <a class="button admin-primary-action" href="{{ route('admin.posts.create') }}"><span aria-hidden="true">＋</span> Yeni yazı</a>
            </header>

            <nav class="admin-quick-links" aria-label="Hızlı erişim">
                <a href="{{ route('admin.calendar') }}"><span>İçerik takvimi</span><span aria-hidden="true">↗</span></a>
                <a href="{{ route('admin.media') }}"><span>Medya kütüphanesi</span><span aria-hidden="true">↗</span></a>
                @if (auth()->user()->hasRole('admin', 'editor'))
                    <a href="{{ route('admin.analytics') }}"><span>Performans analitiği</span><span aria-hidden="true">↗</span></a>
                    <a href="{{ route('admin.moderation') }}"><span>Yorum denetimi</span><span aria-hidden="true">↗</span></a>
                    <a href="{{ route('admin.integrations') }}"><span>Entegrasyonlar ve seriler</span><span aria-hidden="true">↗</span></a>
                @endif
                <span class="admin-review-count"><b>{{ $pending }}</b> yazı incelemede</span>
            </nav>

            <section class="stats-grid admin-stats" aria-label="Yayın istatistikleri">
                <article class="admin-stat-card"><small>TOPLAM YAZI</small><b>{{ $totalPosts }}</b><span>Arşivdeki tüm yazılar</span></article>
                <article class="admin-stat-card"><small>YAYINDA</small><b>{{ $publishedPosts }}</b><span>Okurlarla buluştu</span></article>
                <article class="admin-stat-card"><small>GÖRÜNTÜLENME</small><b>{{ number_format($totalViews) }}</b><span>Toplam okuma</span></article>
            </section>

            @if (auth()->user()->role === 'admin')
                <form class="maintenance-card admin-maintenance-card" method="post" action="{{ route('admin.maintenance') }}">
                    @csrf
                    <div class="admin-maintenance-copy">
                        <span class="admin-panel-kicker">SİTE DURUMU</span>
                        <b>Bakım modu</b>
                        <p>Bakım sırasında ziyaretçiler geçici bilgi ekranı görür. Yönetici erişimi açık kalır.</p>
                    </div>
                    <span class="status-pill {{ $maintenance ? 'status-on' : 'status-off' }}" role="status">{{ $maintenance ? 'AÇIK' : 'KAPALI' }}</span>
                    <input type="hidden" name="enabled" value="{{ $maintenance ? '0' : '1' }}">
                    <button class="button {{ $maintenance ? 'button-muted' : '' }}" type="submit">{{ $maintenance ? 'Bakımı kapat' : 'Bakımı başlat' }}</button>
                </form>
            @endif

            @if (auth()->user()->hasRole('admin', 'editor') && $submissions->isNotEmpty())
                <section class="admin-dashboard-section">
                    <div class="table-head"><h2>Topluluk başvuruları</h2><span>{{ $submissions->count() }} bekleyen</span></div>
                    <div class="admin-submission-list">
                        @foreach ($submissions as $submission)
                            <article class="workflow-card admin-submission-card">
                                <div class="admin-submission-copy">
                                    <b>{{ $submission->title }}</b>
                                    <span>{{ $submission->user?->name ?? 'Misafir' }} · {{ $submission->type === 'guest_author' ? 'Konuk yazar' : 'Konu önerisi' }}</span>
                                    <p>{{ $submission->body }}</p>
                                </div>
                                <form method="post" action="{{ route('admin.submissions.review', $submission) }}">
                                    @csrf
                                    <label class="sr-only" for="editor-note-{{ $submission->id }}">Editör notu</label>
                                    <textarea id="editor-note-{{ $submission->id }}" name="editor_note" placeholder="Editör notu"></textarea>
                                    <button class="reader-tool" name="decision" value="approve">Onayla</button>
                                    <button class="reader-tool" name="decision" value="reject">Geri çevir</button>
                                </form>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="admin-dashboard-section">
                <div class="table-head"><h2>Yazıların</h2><span>{{ $posts->total() }} kayıt</span></div>
                <div class="admin-table">
                    @forelse ($posts as $post)
                        <article class="admin-row">
                            <div class="admin-post-summary">
                                <span class="tag">{{ $post->category->name }}</span>
                                <b>{{ $post->title }}</b>
                                <small>{{ $post->author->name }} · {{ $post->created_at->format('d.m.Y') }}</small>
                            </div>
                            <span class="status-pill {{ $post->status === 'published' ? 'status-on' : 'status-draft' }}">{{ ['pending_review' => 'İNCELEMEDE', 'changes_requested' => 'REVİZYON İSTENDİ', 'published' => 'YAYINDA', 'scheduled' => 'PLANLANDI', 'draft' => 'TASLAK'][$post->status] ?? $post->status }}</span>
                            <a class="edit-link" href="{{ route('admin.posts.edit', $post) }}">Düzenle <span aria-hidden="true">↗</span></a>
                            @if (auth()->user()->hasRole('admin', 'editor') && $post->status === 'pending_review')
                                <form method="post" action="{{ route('admin.posts.review', $post) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="approve">
                                    <button class="edit-link" type="submit">Onayla</button>
                                </form>
                            @endif
                            <form method="post" action="{{ route('admin.posts.destroy', $post) }}" onsubmit="return confirm('Bu yazı silinsin mi?')">
                                @csrf
                                @method('DELETE')
                                <button class="delete-link" type="submit">Sil</button>
                            </form>
                        </article>
                    @empty
                        <p class="admin-empty-state">Henüz yazı bulunmuyor.</p>
                    @endforelse
                </div>
                {{ $posts->links() }}
            </section>
        </div>
    </section>
@endsection
