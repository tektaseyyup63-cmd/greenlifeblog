@foreach($posts as $post)
    <article class="post-card">
        <a class="post-art" href="{{ route('post.show', $post) }}" aria-label="{{ $post->title }} yazısını oku">
            @include('blog.partials.post-image', ['post' => $post, 'class' => 'post-card-photo'])
            <span class="art-caption">{{ $post->category->name }}</span>
        </a>
        <div class="post-card-body">
            <a class="tag" href="{{ route('category', $post->category->slug) }}">{{ $post->category->name }}</a>
            <h3><a href="{{ route('post.show', $post) }}">{{ $post->title }}</a></h3>
            <p>{{ $post->excerpt }}</p>
            <div class="card-meta"><span>{{ $post->published_at?->format('d M Y') }}</span><span>{{ $post->estimated_reading_minutes }} dk okuma</span><a href="{{ route('post.show', $post) }}" aria-label="Yazıyı oku">↗</a></div>
        </div>
    </article>
@endforeach
