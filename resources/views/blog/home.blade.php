@extends('layouts.app')

@section('title', __('home.title'))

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
        <img class="mag-hero-photo" src="{{ $featured?->cover_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($featured->cover_image) : $photo($featured?->category?->slug ?? 'insan-ve-evren', 1800) }}" @if(!$featured?->cover_image) srcset="{{ $photo($featured?->category?->slug ?? 'insan-ve-evren', 720) }} 720w, {{ $photo($featured?->category?->slug ?? 'insan-ve-evren', 1280) }} 1280w, {{ $photo($featured?->category?->slug ?? 'insan-ve-evren', 1800) }} 1800w" sizes="100vw" @endif alt="{{ __('home.alt', ['category' => $featured?->category?->name ?? __('home.category_alt')]) }}" fetchpriority="high" data-image-fallback data-image-label="{{ $featured?->category?->name ?? __('home.category_alt') }}">
        <div class="mag-hero-shade"></div>
        <div class="mag-hero-inner">
            <div class="mag-hero-copy">
                <p class="mag-eyebrow"><span></span> {{ __('home.brandline') }}</p>
                <h1 id="mag-hero-title">{!! __('home.hero_title') !!}</h1>
                <p class="mag-hero-lede">{{ __('home.hero_lede') }}</p>
                <div class="mag-hero-actions">
                    <a class="mag-button" href="{{ $featured ? route('post.show', $featured) : '#yazilar' }}">{{ $featured ? __('home.featured_read') : __('home.explore_stories') }} <span>↗</span></a>
                    <a class="mag-text-link" href="#kesif">{{ __('home.view_areas') }} <span>↓</span></a>
                </div>
                @if($featured)
                    <p class="mag-hero-byline">{{ __('home.featured_now') }} <span>·</span> {{ $featured->category->name }} <span>·</span> {{ $featured->estimated_reading_minutes }} {{ __('home.minutes') }}</p>
                @endif
            </div>
            <div class="mag-hero-split">
                <div class="mag-hero-slogan">
                    <span class="mag-slogan-mark">✦</span>
                    <p class="mag-slogan-text">Merak bir kapıdır;<br><em>her gün yeni bir dünya.</em></p>
                    <span class="mag-slogan-rule"></span>
                </div>
                @if($featured)
                    <a class="mag-hero-story" href="{{ route('post.show', $featured) }}" aria-label="{{ __('home.read_story', ['title' => $featured->title]) }}">
                        <span class="mag-story-index">01 <i>/ {{ __('home.featured') }}</i></span>
                        <span class="mag-story-title">{{ $featured->title }}</span>
                        <span class="mag-story-arrow">↗</span>
                    </a>
                @endif
            </div>
        </div>
        <a href="#editorden" class="mag-scroll-cue"><span></span> {{ __('home.scroll') }}</a>
    </section>

    <section class="mag-editorial mag-wrap" id="editorden">
        <div class="mag-section-head">
            <div><p class="mag-eyebrow">{{ __('home.curated') }}</p><h2>{{ __('home.editors') }}</h2></div>
            <a class="mag-quiet-link" href="{{ route('archive') }}">{{ __('home.all_stories') }} <span>↗</span></a>
        </div>
        @if($featured)
            <div class="mag-editorial-grid">
                <a class="mag-lead-card" href="{{ route('post.show', $featured) }}">
                    <div class="mag-image-frame mag-lead-image">@include('blog.partials.post-image', ['post' => $featured, 'class' => 'mag-card-photo', 'sizes' => '(max-width: 700px) 100vw, 70vw'])<span class="mag-image-credit">GREENLIFE · {{ $featured->category->name }}</span></div>
                    <div class="mag-lead-copy"><span class="mag-category-label">{{ $featured->category->name }}</span><h3>{{ $featured->title }}</h3><p>{{ $featured->excerpt }}</p><span class="mag-read-link">{{ __('home.discover_story') }} <b>↗</b></span></div>
                </a>
                <div class="mag-side-picks">
                    @foreach($posts->getCollection()->reject(fn ($post) => $post->is($featured))->take(2) as $post)
                        <a class="mag-side-card" href="{{ route('post.show', $post) }}">
                            <div class="mag-image-frame">@include('blog.partials.post-image', ['post' => $post, 'class' => 'mag-card-photo'])</div>
                            <div><span class="mag-category-label">{{ $post->category->name }}</span><h3>{{ $post->title }}</h3><span class="mag-small-meta">{{ $post->estimated_reading_minutes }} {{ __('home.minutes') }} <b>↗</b></span></div>
                        </a>
                    @endforeach
                    @if($posts->getCollection()->reject(fn ($post) => $post->is($featured))->isEmpty())
                        <p class="mag-empty">{{ __('home.new_picks') }}</p>
                    @endif
                </div>
            </div>
        @else
            <p class="mag-empty">{{ __('home.first_stories') }}</p>
        @endif
    </section>

    <section class="mag-categories" id="kesif">
        <div class="mag-wrap">
            <div class="mag-section-head">
                <div><p class="mag-eyebrow">{{ __('home.curiosity_route') }}</p><h2>{{ __('home.which_world') }}</h2></div>
                <p class="mag-section-note">{{ __('home.choose_window') }}</p>
            </div>
            <div class="mag-category-grid">
                @foreach($categories as $category)
                    <a class="mag-category-card" href="{{ route('category', $category->slug) }}">
                        <img src="{{ $photo($category->slug, 700) }}" alt="{{ $category->name }}" loading="lazy" data-image-fallback data-image-label="{{ $category->name }}">
                        <span class="mag-category-overlay"></span>
                        <span class="mag-category-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="mag-category-name">{{ $category->name }}</span>
                        <span class="mag-category-count">{{ __('home.story_count', ['count' => $category->posts_count]) }} <b>↗</b></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mag-trending mag-wrap">
        <div class="mag-section-head">
            <div><p class="mag-eyebrow">{{ __('home.last_week') }}</p><h2>{{ __('home.trending') }}</h2></div>
            <span class="mag-live-mark"><i></i> {{ __('home.current') }}</span>
        </div>
        @if($trending->isNotEmpty())
            <div class="mag-trend-grid">
                @foreach($trending as $post)
                    <a class="mag-trend-card" href="{{ route('post.show', $post) }}">
                        <span class="mag-trend-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="mag-trend-category">{{ $post->category->name }}</span>
                        <h3>{{ $post->title }}</h3>
                        <span class="mag-trend-meta">{{ __('home.views', ['count' => number_format($post->views)]) }} <b>↗</b></span>
                    </a>
                @endforeach
            </div>
        @else
            <p class="mag-empty">{{ __('home.trending_empty') }}</p>
        @endif
    </section>

    <section class="mag-latest" id="yazilar">
        <div class="mag-wrap">
            <div class="mag-section-head">
                <div><p class="mag-eyebrow">{{ __('home.new_to_old') }}</p><h2>{{ __('home.latest') }}</h2></div>
                <a class="mag-quiet-link" href="{{ route('archive') }}">{{ __('home.archive_browse') }} <span>↗</span></a>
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
            <div class="mag-section-head"><div><p class="mag-eyebrow">{{ __('home.series_eyebrow') }}</p><h2>{{ __('home.series') }}</h2></div><span class="mag-section-note">{{ __('home.follow_curiosity') }}</span></div>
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
        <div class="mag-section-head"><div><p class="mag-eyebrow">{{ __('home.expand_route') }}</p><h2>{{ __('home.next_curiosity') }}</h2></div><a class="mag-quiet-link" href="{{ route('history.today') }}">{{ __('ui.today') }} <span>↗</span></a></div>
        <div class="mag-discovery-grid">
            <section class="mag-discovery-card mag-recommendations"><div><span class="mag-eyebrow">{{ __('home.reading_habit') }}</span><h3>{{ __('home.for_you') }}</h3></div><p id="recommendation-note">{{ __('home.based_on_history') }}</p><div id="recommended-posts" data-endpoint="{{ route('recommendations') }}">@include('blog.partials.recommendation-links', ['posts' => $recommendations])</div></section>
            <section class="mag-discovery-card mag-tags"><div><span class="mag-eyebrow">{{ __('home.words_trail') }}</span><h3>{{ __('home.tags') }}</h3></div>@if($tagCloud->isNotEmpty())<div class="mag-tag-list">@foreach($tagCloud as $tag)<a href="{{ route('tag', $tag['slug']) }}">{{ $tag['label'] }} <small>{{ $tag['count'] }}</small></a>@endforeach</div>@else<p class="mag-empty">{{ __('home.tags_empty') }}</p>@endif</section>
        </div>
    </section>

    <section class="mag-newsletter">
        <div class="mag-newsletter-inner mag-wrap"><div><p class="mag-eyebrow">{{ __('home.keep_curious') }}</p><h2>{{ __('home.newsletter_title') }}</h2><p>{{ __('home.newsletter_intro') }}</p></div>
            <form class="newsletter-form" method="post" action="{{ route('newsletter.store') }}">@csrf<label for="newsletter-email">{{ __('home.email') }}</label><div><input id="newsletter-email" name="email" type="email" autocomplete="email" maxlength="254" placeholder="name@example.com" required><button class="mag-button" type="submit">{{ __('home.newsletter_join') }} <span>↗</span></button></div>@error('email')<small class="field-error">{{ $message }}</small>@enderror</form>
            @auth<button id="push-enable" class="reader-tool newsletter-push" type="button">{{ __('home.enable_push') }}</button>@endauth
        </div>
    </section>
</div>
@endsection
