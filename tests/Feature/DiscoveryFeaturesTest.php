<?php

namespace Tests\Feature;

use App\Http\Middleware\MaintenanceMode;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DiscoveryFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private ?Category $category = null;

    private ?User $author = null;

    public function test_home_page_renders_trends_tags_archive_and_recommendations(): void
    {
        $post = $this->makePost('Yeni bilimsel keşif', ['bilim', 'araştırma']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Trend yazılar')
            ->assertSee('Etiket bulutu')
            ->assertSee('Arşiv')
            ->assertSee('Sana özel')
            ->assertSee($post->title)
            ->assertSee('araştırma');
    }

    public function test_home_header_exposes_accessible_discovery_and_saved_post_tools(): void
    {
        $this->withoutMiddleware(MaintenanceMode::class)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="discovery-compass-toggle"', false)
            ->assertSee('id="saved-posts-toggle"', false)
            ->assertSee('id="discovery-compass-dialog"', false)
            ->assertSee('id="saved-posts-dialog"', false)
            ->assertSee(route('discovery.compass'), false)
            ->assertSee(route('search.suggestions'), false)
            ->assertSee(route('locale.update', 'en'), false)
            ->assertSee(asset('icon.svg'), false)
            ->assertSee('<title>GreenLife — Merakın peşinden</title>', false);
    }

    public function test_live_search_suggests_published_posts(): void
    {
        $post = $this->makePost('Okyanusların derinlikleri', ['okyanus']);

        $this->getJson(route('search.suggestions', ['q' => 'okyanus']))
            ->assertOk()
            ->assertJsonPath('posts.0.title', $post->title);
    }

    public function test_tag_page_shows_posts_with_the_selected_tag(): void
    {
        $post = $this->makePost('Gökyüzü gözlemleri', ['gökyüzü']);

        $this->get(route('tag', 'gokyuzu'))
            ->assertOk()
            ->assertSee($post->title)
            ->assertSee('gökyüzü');
    }

    public function test_archive_filters_posts_by_year_and_month(): void
    {
        $post = $this->makePost('Mart keşifleri', ['bilim'], now()->setDate(2025, 3, 10));
        $this->makePost('Nisan keşifleri', ['bilim'], now()->setDate(2025, 4, 10));

        $this->get(route('archive', ['year' => 2025, 'month' => 3]))
            ->assertOk()
            ->assertSee($post->title)
            ->assertDontSee('Nisan keşifleri');
    }

    public function test_infinite_feed_endpoint_returns_next_page_markup(): void
    {
        for ($index = 1; $index <= 10; $index++) {
            $this->makePost("Keşif yazısı {$index}", ['bilim']);
        }

        $this->getJson(route('posts.more', ['scope' => 'home', 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('has_more_pages', false)
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'post-card'));
    }

    public function test_recommendations_use_reading_history_and_have_a_fallback(): void
    {
        $seen = $this->makePost('Yıldızların ışığı', ['uzay']);
        $matching = $this->makePost('Galaksilere yolculuk', ['uzay']);
        $fallback = $this->makePost('Tarihten notlar', ['tarih']);

        $this->getJson(route('recommendations'))
            ->assertOk()
            ->assertJsonPath('personalized', false)
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, $fallback->title));

        $this->getJson(route('recommendations', ['history' => [$seen->id]]))
            ->assertOk()
            ->assertJsonPath('personalized', true)
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, $matching->title));
    }

    private function makePost(string $title, array $tags = [], ?DateTimeInterface $publishedAt = null): Post
    {
        $this->category ??= Category::create(['name' => 'Keşif', 'slug' => 'kesif', 'description' => 'Keşif yazıları']);
        $this->author ??= User::factory()->create(['role' => 'editor']);

        return Post::create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => 'Merak uyandıran kısa bir açıklama.',
            'body' => 'Bu yazı keşfedilecek yeni fikirleri ve dünyayı anlamaya yardımcı olacak notları içerir.',
            'tags' => $tags,
            'status' => 'published',
            'views' => 25,
            'published_at' => $publishedAt ?? now(),
        ]);
    }
}
