@extends('layouts.app')

@section('title', 'GreenLife — Merakın peşinden')

@section('content')
@php
    $categoryImages = [
        'bilimsel-kesifler' => 'photo-1532094349884-543bc11b234d',
        'tarih' => 'photo-1461360228754-6e81c478b882',
        'psikoloji' => 'photo-1499209974431-9dddcece7f88',
        'ilginc-bilgiler' => 'photo-1519681393784-d120267933ba',
        'insan-ve-evren' => 'photo-1451187580459-43490279c0fa',
        'uzay-ve-gokyuzu' => 'photo-1446776811953-b23d57bd21aa',
        'okyanuslar-ve-ormanlar' => 'photo-1518837695005-2083093ee35b',
    ];
    $photo = fn ($slug, $width = 1100) => 'https://images.unsplash.com/' . ($categoryImages[$slug] ?? 'photo-1470770841072-f978cf4d019e') . '?auto=format&fit=crop&w=' . $width . '&q=85';
@endphp

<div class="magazine-home">
    <section class="mag-hero" aria-labelledby="mag-hero-title">
        <img class="mag-hero-photo" src="{{ $featured?->cover_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($featured->cover_image) : $photo($featured?->category?->slug ?? 'insan-ve-evren', 1800) }}" @if(!$featured?->cover_image) srcset="{{ $photo($featured?->category?->slug ?? 'insan-ve-evren', 720) }} 720w, {{ $photo($featured?->category?->slug ?? 'insan-ve-evren', 1280) }} 1280w, {{ $photo($featured?->category?->slug ?? 'insan-ve-evren', 1800) }} 1800w" sizes="100vw" @endif alt="{{ $featured?->category?->name ?? 'Doğa ve keşif' }} konulu keşif fotoğrafı" fetchpriority="high" data-image-fallback data-image-label="{{ $featured?->category?->name ?? 'Keşif alanı' }}">
        <div class="mag-hero-shade"></div>
        <div class="mag-hero-inner">
            <div class="mag-hero-copy">
                <p class="mag-eyebrow"><span></span> GREENLIFE · KEŞİF VE BİLGİ</p>
                <h1 id="mag-hero-title">Merak ettiğin<br> dünyaya <em>yaklaş.</em></h1>
                <p class="mag-hero-lede">Bilimin, tarihin ve doğanın içinden; her gün yeni bir bakış açısı.</p>
                <div class="mag-hero-actions">
                    <a class="mag-button" href="{{ $featured ? route('post.show', $featured) : '#yazilar' }}">{{ $featured ? 'Öne çıkan yazıyı oku' : 'Yazıları keşfet' }} <span>↗</span></a>
                    <a class="mag-text-link" href="#kesif">Keşif alanlarını gör <span>↓</span></a>
                </div>
                @if($featured)
                    <p class="mag-hero-byline">ŞİMDİ ÖNE ÇIKAN <span>·</span> {{ $featured->category->name }} <span>·</span> {{ $featured->estimated_reading_minutes }} dk okuma</p>
                @endif
            </div>
            @if($featured)
                <a class="mag-hero-story" href="{{ route('post.show', $featured) }}" aria-label="{{ $featured->title }} yazısını oku">
                    <span class="mag-story-index">01 <i>/ ÖNE ÇIKAN</i></span>
                    <span class="mag-story-title">{{ $featured->title }}</span>
                    <span class="mag-story-arrow">↗</span>
                </a>
            @endif
        </div>
        <a href="#editorden" class="mag-scroll-cue"><span></span> AŞAĞI KAYDIR</a>
    </section>

    <section class="mag-editorial mag-wrap" id="editorden">
        <div class="mag-section-head">
            <div><p class="mag-eyebrow">DİKKATLE SEÇİLDİ</p><h2>Editörün seçtikleri</h2></div>
            <a class="mag-quiet-link" href="{{ route('archive') }}">Tüm yazılar <span>↗</span></a>
        </div>
        @if($featured)
            <div class="mag-editorial-grid">
                <a class="mag-lead-card" href="{{ route('post.show', $featured) }}">
                    <div class="mag-image-frame mag-lead-image">@include('blog.partials.post-image', ['post' => $featured, 'class' => 'mag-card-photo', 'sizes' => '(max-width: 700px) 100vw, 70vw'])<span class="mag-image-credit">GREENLIFE · {{ $featured->category->name }}</span></div>
                    <div class="mag-lead-copy"><span class="mag-category-label">{{ $featured->category->name }}</span><h3>{{ $featured->title }}</h3><p>{{ $featured->excerpt }}</p><span class="mag-read-link">Yazıyı keşfet <b>↗</b></span></div>
                </a>
                <div class="mag-side-picks">
                    @foreach($posts->getCollection()->reject(fn ($post) => $post->is($featured))->take(2) as $post)
                        <a class="mag-side-card" href="{{ route('post.show', $post) }}">
                            <div class="mag-image-frame">@include('blog.partials.post-image', ['post' => $post, 'class' => 'mag-card-photo'])</div>
                            <div><span class="mag-category-label">{{ $post->category->name }}</span><h3>{{ $post->title }}</h3><span class="mag-small-meta">{{ $post->estimated_reading_minutes }} dk okuma <b>↗</b></span></div>
                        </a>
                    @endforeach
                    @if($posts->getCollection()->reject(fn ($post) => $post->is($featured))->isEmpty())
                        <p class="mag-empty">Yeni editör seçimleri yakında burada.</p>
                    @endif
                </div>
            </div>
        @else
            <p class="mag-empty">İlk keşif yazıları yakında burada.</p>
        @endif
    </section>

    <section class="mag-categories" id="kesif">
        <div class="mag-wrap">
            <div class="mag-section-head">
                <div><p class="mag-eyebrow">MERAKININ ROTASI</p><h2>Hangi dünyaya dalalım?</h2></div>
                <p class="mag-section-note">Bir başlık seç, yeni bir pencere aç.</p>
            </div>
            <div class="mag-category-grid">
                @foreach($categories as $category)
                    <a class="mag-category-card" href="{{ route('category', $category->slug) }}">
                        <img src="{{ $photo($category->slug, 700) }}" alt="{{ $category->name }}" loading="lazy" data-image-fallback data-image-label="{{ $category->name }}">
                        <span class="mag-category-overlay"></span>
                        <span class="mag-category-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="mag-category-name">{{ $category->name }}</span>
                        <span class="mag-category-count">{{ $category->posts_count }} YAZI <b>↗</b></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mag-trending mag-wrap">
        <div class="mag-section-head">
            <div><p class="mag-eyebrow">SON 7 GÜNÜN NABZI</p><h2>Trend yazılar</h2></div>
            <span class="mag-live-mark"><i></i> GÜNCEL</span>
        </div>
        @if($trending->isNotEmpty())
            <div class="mag-trend-grid">
                @foreach($trending as $post)
                    <a class="mag-trend-card" href="{{ route('post.show', $post) }}">
                        <span class="mag-trend-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="mag-trend-category">{{ $post->category->name }}</span>
                        <h3>{{ $post->title }}</h3>
                        <span class="mag-trend-meta">{{ number_format($post->views) }} görüntülenme <b>↗</b></span>
                    </a>
                @endforeach
            </div>
        @else
            <p class="mag-empty">Yeni yazılar yayımlandıkça trend listesi burada oluşacak.</p>
        @endif
    </section>

    <section class="mag-latest" id="yazilar">
        <div class="mag-wrap">
            <div class="mag-section-head">
                <div><p class="mag-eyebrow">YENİDEN ESKİYE</p><h2>Son yayınlananlar</h2></div>
                <a class="mag-quiet-link" href="{{ route('archive') }}">Arşive göz at <span>↗</span></a>
            </div>
            <div class="infinite-feed" data-infinite-feed data-scope="home" data-endpoint="{{ route('posts.more') }}">
                <div class="mag-latest-grid" data-infinite-list>@include('blog.partials.home-post-cards', ['posts' => $posts])</div>
                <div class="mag-pagination" data-infinite-pagination>{{ $posts->links() }}</div>
                <div class="scroll-sentinel" aria-hidden="true"></div><p class="load-more-status" role="status" aria-live="polite"></p>
            </div>
        </div>
    </section>

    @if($series->isNotEmpty())
        <section class="mag-series mag-wrap">
            <div class="mag-section-head"><div><p class="mag-eyebrow">BÖLÜM BÖLÜM KEŞFET</p><h2>Yazı dizileri</h2></div><span class="mag-section-note">Bir merakın izini sür.</span></div>
            <div class="mag-series-grid">
                @foreach($series as $item)
                    @php $seriesPost = $item->posts->first(); @endphp
                    <a class="mag-series-card" href="{{ route('series.show', $item->slug) }}">
                        @if($seriesPost)@include('blog.partials.post-image', ['post' => $seriesPost, 'class' => 'mag-card-photo'])@endif
                        <span class="mag-series-shade"></span><span class="mag-series-count">{{ $item->posts_count }} YAZI</span>
                        <span class="mag-series-copy"><b>{{ $item->title }}</b><small>{{ $item->description }}</small></span><span class="mag-series-arrow">↗</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mag-discovery mag-wrap">
        <div class="mag-section-head"><div><p class="mag-eyebrow">KEŞİF ROTANI GENİŞLET</p><h2>Bir sonraki merakın</h2></div><a class="mag-quiet-link" href="{{ route('history.today') }}">Bugün tarihte <span>↗</span></a></div>
        <div class="mag-discovery-grid">
            <section class="mag-discovery-card mag-recommendations"><div><span class="mag-eyebrow">OKUMA ALIŞKANLIĞINA GÖRE</span><h3>Sana özel</h3></div><p id="recommendation-note">Okuma geçmişine ve ilgi alanlarına göre öneriler.</p><div id="recommended-posts" data-endpoint="{{ route('recommendations') }}">@include('blog.partials.recommendation-links', ['posts' => $recommendations])</div></section>
            <section class="mag-discovery-card mag-tags"><div><span class="mag-eyebrow">KELİMELERİN İZİNDE</span><h3>Etiket bulutu</h3></div>@if($tagCloud->isNotEmpty())<div class="mag-tag-list">@foreach($tagCloud as $tag)<a href="{{ route('tag', $tag['slug']) }}">{{ $tag['label'] }} <small>{{ $tag['count'] }}</small></a>@endforeach</div>@else<p class="mag-empty">Etiketler yeni yazılarla burada belirecek.</p>@endif</section>
        </div>
    </section>

    <section class="mag-newsletter">
        <div class="mag-newsletter-inner mag-wrap"><div><p class="mag-eyebrow">MERAKIN CANLI KALSIN</p><h2>Yeni keşiflerden haberdar ol.</h2><p>Yeni yazılar için e-posta bültenine katıl. Aboneliğini e-posta bağlantısıyla doğrulayabilirsin.</p></div>
            <form class="newsletter-form" method="post" action="{{ route('newsletter.store') }}">@csrf<label for="newsletter-email">E-posta adresin</label><div><input id="newsletter-email" name="email" type="email" autocomplete="email" maxlength="254" placeholder="ornek@eposta.com" required><button class="mag-button" type="submit">Bültene katıl <span>↗</span></button></div>@error('email')<small class="field-error">{{ $message }}</small>@enderror</form>
            @auth<button id="push-enable" class="reader-tool newsletter-push" type="button">Web bildirimlerini etkinleştir</button>@endauth
        </div>
    </section>
</div>
@endsection
