@forelse($posts as $post)
    <a class="recommendation-link" href="{{ route('post.show', $post) }}"><span>{{ $post->category->name }}</span><b>{{ $post->title }}</b><small>{{ $post->estimated_reading_minutes }} dk okuma ↗</small></a>
@empty
    <p class="discovery-empty">Şimdilik önerilecek yazı bulunmuyor.</p>
@endforelse
