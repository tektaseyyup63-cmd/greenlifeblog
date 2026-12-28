@extends('layouts.app')
@section('title', ($category?->name ?? '#'.$tag).' — GreenLife')
@section('content')
@php
    $categoryHeroPhotos = ['bilimsel-kesifler'=>'photo-1532094349884-543bc11b234d','tarih'=>'photo-1461360228754-6e81c478b882','psikoloji'=>'photo-1506126613408-eca07ce68773','ilginc-bilgiler'=>'photo-1519681393784-d120267933ba','insan-ve-evren'=>'photo-1451187580459-43490279c0fa','uzay-ve-gokyuzu'=>'photo-1446776811953-b23d57bd21aa','okyanuslar-ve-ormanlar'=>'photo-1518837695005-2083093ee35b'];
    $categoryHero = $categoryHeroPhotos[$category?->slug ?? ''] ?? 'photo-1470770841072-f978cf4d019e';
    $categoryHeroUrl = fn ($width) => "https://images.unsplash.com/{$categoryHero}?auto=format&fit=crop&w={$width}&q=85";
@endphp
<section class="page-hero content-hero"><img class="page-hero-image" src="{{ $categoryHeroUrl(1800) }}" srcset="{{ $categoryHeroUrl(700) }} 700w, {{ $categoryHeroUrl(1200) }} 1200w, {{ $categoryHeroUrl(1800) }} 1800w" sizes="100vw" alt="{{ $category?->name ?? $tag }} keşif alanı" data-image-fallback data-image-label="{{ $category?->name ?? $tag }}"><div class="page-hero-shade"></div><div class="wrap"><div class="eyebrow">{{ $category ? 'KEŞİF ALANI' : 'ETİKET BULUTU' }}</div><h1>{{ $category?->name ?? '#'.$tag }}</h1><p>{{ $category?->description ?? 'Bu etiketi taşıyan GreenLife yazıları.' }}</p></div></section>
<section class="latest-section"><div class="wrap">@if($posts->isNotEmpty())<div class="infinite-feed" data-infinite-feed data-scope="{{ $category ? 'category' : 'tag' }}" data-endpoint="{{ route('posts.more') }}" data-category="{{ $category?->slug ?? ($tag ? \Illuminate\Support\Str::slug($tag) : '') }}"><div class="post-grid" data-infinite-list>@include('blog.partials.post-cards', ['posts' => $posts])</div><div class="pagination" data-infinite-pagination>{{ $posts->links() }}</div><div class="scroll-sentinel" aria-hidden="true"></div><p class="load-more-status" role="status" aria-live="polite"></p></div>@else<p class="empty-discovery">Bu alanda henüz yazı bulunmuyor.</p>@endif</div></section>
@endsection
