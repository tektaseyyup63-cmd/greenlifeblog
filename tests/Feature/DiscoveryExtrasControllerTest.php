<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DiscoveryExtrasControllerTest extends TestCase
{
    use RefreshDatabase;

    private ?Category $defaultCategory = null;

    private ?User $author = null;

    public function test_compass_returns_only_published_public_posts(): void
    {
        $published = $this->makePost('Yayımlanmış keşif', 'published');
        $draft = $this->makePost('Taslak keşif', 'draft');
        $scheduled = $this->makePost('Planlanmış keşif', 'scheduled');

        $response = $this->getJson(route('discovery.compass'));

        $response->assertOk()
            ->assertJsonPath('post.title', $published->title)
            ->assertJsonPath('post.url', route('post.show', $published))
            ->assertJsonPath('post.category', $published->category->name)
            ->assertJsonMissing(['title' => $draft->title])
            ->assertJsonMissing(['title' => $scheduled->title]);
    }

    public function test_compass_filters_public_posts_by_category(): void
    {
        $science = Category::create(['name' => 'Bilim', 'slug' => 'bilim', 'description' => 'Bilim yazıları']);
        $history = Category::create(['name' => 'Tarih', 'slug' => 'tarih', 'description' => 'Tarih yazıları']);
        $sciencePost = $this->makePost('Bilimsel keşif', 'published', $science);
        $this->makePost('Tarihsel keşif', 'published', $history);

        $this->getJson(route('discovery.compass', ['category' => 'bilim']))
            ->assertOk()
            ->assertJsonPath('post.title', $sciencePost->title)
            ->assertJsonPath('post.category', 'Bilim');
    }

    public function test_compass_returns_an_empty_result_when_no_public_post_matches(): void
    {
        $category = Category::create(['name' => 'Bilim', 'slug' => 'bilim', 'description' => 'Bilim yazıları']);
        $this->makePost('Taslak keşif', 'draft', $category);

        $this->getJson(route('discovery.compass', ['category' => 'bilim']))
            ->assertOk()
            ->assertJsonPath('post', null);
    }

    public function test_compass_rejects_unknown_categories(): void
    {
        $this->getJson(route('discovery.compass', ['category' => 'gizli-kategori']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category');
    }

    private function makePost(string $title, string $status, ?Category $category = null): Post
    {
        $category ??= $this->defaultCategory ??= Category::create(['name' => 'Keşif', 'slug' => 'kesif', 'description' => 'Keşif yazıları']);
        $this->author ??= User::factory()->create(['role' => 'editor']);

        return Post::create([
            'user_id' => $this->author->id,
            'category_id' => $category->id,
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => 'Merak uyandıran kısa bir açıklama.',
            'body' => 'Bu yazı keşfedilecek yeni fikirleri ve dünyayı anlamaya yardımcı olacak notları içerir.',
            'status' => $status,
            'published_at' => now(),
        ]);
    }
}
