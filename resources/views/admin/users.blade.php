@extends('layouts.app')

@section('title', 'Kullanıcılar — GreenLife')

@section('content')
<section class="admin-page admin-dashboard">
    <div class="wrap admin-dashboard-wrap">
        <header class="admin-heading">
            <div>
                <p class="eyebrow">GREENLIFE YÖNETİM</p>
                <h1>Kayıtlı kullanıcılar</h1>
                <p>{{ number_format($totalUsers) }} kayıtlı kullanıcı. Bildirim gönderdiğinizde kullanıcı bunu kendi Bildirimler panelinde görür.</p>
            </div>
        </header>

        <section class="admin-dashboard-section">
            <div class="table-head"><h2>Bildirim gönder</h2><span>Kullanıcı bildirim panelinde görünür</span></div>
            <form class="editor-form" method="post" action="{{ route('admin.users.notify') }}">
                @csrf
                <label>Başlık<input name="title" required minlength="3" maxlength="120" placeholder="Örn. Yeni keşif dizisi yayında"></label>
                <label>Mesaj<textarea name="message" rows="4" required minlength="3" maxlength="2000" placeholder="Kullanıcıya gösterilecek mesaj"></textarea></label>
                <label>Hedef kitle
                    <select name="role">
                        <option value="">Tüm kullanıcılar</option>
                        <option value="reader">Okuyucular</option>
                        <option value="author">Yazarlar</option>
                        <option value="editor">Editörler</option>
                        <option value="admin">Yöneticiler</option>
                    </select>
                </label>
                @if($errors->any())
                    <p class="field-error">{{ $errors->first() }}</p>
                @endif
                <label>Yönlendirme adresi (isteğe bağlı)<input type="url" name="action_url" placeholder="https:// veya site içi URL"></label>
                <button class="button" type="submit">Bildirim gönder</button>
            </form>
        </section>

        <section class="admin-dashboard-section">
            <div class="table-head"><h2>Kullanıcı listesi</h2><span>{{ $users->total() }} kayıt</span></div>
            <div class="admin-table">
                @forelse ($users as $user)
                    <article class="admin-row">
                        <div class="admin-post-summary">
                            <span class="tag">{{ ['admin' => 'Yönetici', 'editor' => 'Editör', 'author' => 'Yazar', 'reader' => 'Okuyucu'][$user->role] ?? $user->role }}</span>
                            <b>{{ $user->name }}</b>
                            <small>{{ $user->email ?? 'E-posta yok' }} · {{ $user->created_at->format('d.m.Y') }}</small>
                        </div>
                        <span class="status-pill status-on">{{ $user->notifications_count }} bildirim</span>
                    </article>
                @empty
                    <p class="admin-empty-state">Henüz kayıtlı kullanıcı bulunmuyor.</p>
                @endforelse
            </div>
            {{ $users->links() }}
        </section>
    </div>
</section>
@endsection