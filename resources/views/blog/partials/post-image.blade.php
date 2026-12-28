@php
    $class = $class ?? '';
    $loading = $loading ?? 'lazy';
    $sizes = $sizes ?? '(max-width: 700px) 100vw, 33vw';
    $gallery = $gallery ?? false;
    $images = [
        'bilimsel-kesifler' => ['photo-1532094349884-543bc11b234d', 'photo-1581092921461-eab62e97a780', 'photo-1518770660439-4636190af475'],
        'tarih' => ['photo-1461360228754-6e81c478b882', 'photo-1505664194779-8beaceb93744', 'photo-1518709268805-4e9042af9f23'],
        'psikoloji' => ['photo-1499209974431-9dddcece7f88', 'photo-1506126613408-eca07ce68773', 'photo-1544027993-37dbfe43562a'],
        'ilginc-bilgiler' => ['photo-1519681393784-d120267933ba', 'photo-1462331940025-496dfbfc7564', 'photo-1470770841072-f978cf4d019e'],
        'insan-ve-evren' => ['photo-1451187580459-43490279c0fa', 'photo-1462331940025-496dfbfc7564', 'photo-1446776811953-b23d57bd21aa'],
        'uzay-ve-gokyuzu' => ['photo-1446776811953-b23d57bd21aa', 'photo-1462331940025-496dfbfc7564', 'photo-1451187580459-43490279c0fa'],
        'okyanuslar-ve-ormanlar' => ['photo-1518837695005-2083093ee35b', 'photo-1441974231531-c6227db76b6e', 'photo-1500530855697-b586d89ba3ee'],
    ];
    $categoryPhotos = $images[$post->category->slug] ?? $images['insan-ve-evren'];
    $photoId = $categoryPhotos[$post->id % count($categoryPhotos)];
    $photoUrl = fn ($width) => "https://images.unsplash.com/{$photoId}?auto=format&fit=crop&w={$width}&q=85";
    $source = $post->cover_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_image) : $photoUrl(1200);
    $alt = $post->title . ' — ' . $post->category->name;
@endphp
<img class="post-photo {{ $class }}" src="{{ $source }}" @if(!$post->cover_image) srcset="{{ $photoUrl(560) }} 560w, {{ $photoUrl(900) }} 900w, {{ $photoUrl(1400) }} 1400w" sizes="{{ $sizes }}" @endif alt="{{ $alt }}" loading="{{ $loading }}" @if($loading === 'eager') fetchpriority="high" @endif data-image-fallback data-image-label="{{ $post->category->name }}" @if($gallery) data-gallery-image="{{ $source }}" data-gallery-caption="{{ $alt }}" @endif>
