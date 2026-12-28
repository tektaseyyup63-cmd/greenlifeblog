@foreach($posts as $post)
    <article class="mag-article-card post-card">
        <a class="mag-image-frame" href="{{ route('post.show', $post) }}">
            @include('blog.partials.post-image', ['post' => $post, 'class' => 'mag-card-photo'])
            <span class="mag-image-number">{{ str_pad((string) $post->id, 2, '0', STR_PAD_LEFT) }}</span>
        </a>
        <div class="mag-article-copy">
            <a class="mag-category-label" href="{{ route('category', $post->category->slug) }}">{{ $post->category->name }}</a>
            <h3><a href="{{ route('post.show', $post) }}">{{ $post->title }}</a></h3>
            <p>{{ $post->excerpt }}</p>
            <div class="mag-article-meta"><span>{{ $post->published_at?->format('d.m.Y') }}</span><span>{{ $post->estimated_reading_minutes }} dk okuma</span></div>
        </div>
    </article>
@endforeach
