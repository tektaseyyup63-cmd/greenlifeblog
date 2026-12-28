<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Notifications\MentionedInComment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_following_author_and_unconfigured_oauth_are_safe(): void
    {
        $reader = User::factory()->create(['username' => 'okur']);
        $author = User::factory()->create(['username' => 'yazar', 'role' => 'author']);
        $this->actingAs($reader)->post(route('author.follow', $author))->assertRedirect();
        $this->assertTrue($reader->following()->whereKey($author->id)->exists());
        $this->actingAs($reader)->delete(route('author.unfollow', $author))->assertRedirect();
        $this->assertFalse($reader->fresh()->following()->whereKey($author->id)->exists());
        $this->get(route('oauth.redirect', 'google'))->assertRedirect(route('login'));
    }

    public function test_author_submission_and_draft_autosave_work(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $category = Category::create(['name' => 'Bilim', 'slug' => 'bilim', 'description' => 'Bilim yazıları']);
        $this->actingAs($author)->post(route('community.store'), ['type' => 'topic', 'title' => 'Yeni keşif önerisi', 'body' => str_repeat('Bu konunun topluluk için açıklaması ve araştırma fikri. ', 2)])->assertRedirect();
        $this->assertDatabaseHas('community_submissions', ['user_id' => $author->id, 'status' => 'pending']);
        $response = $this->actingAs($author)->postJson(route('admin.posts.autosave'), ['title' => 'Otomatik taslak yazısı', 'category_id' => $category->id, 'excerpt' => 'Kısa bir açıklama', 'body' => 'Taslak içerik']);
        $response->assertOk()->assertJsonPath('message', 'Taslak kaydedildi.');
        $this->assertDatabaseHas('posts', ['title' => 'Otomatik taslak yazısı', 'status' => 'draft', 'user_id' => $author->id]);
    }

    public function test_comment_mentions_create_database_notifications(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $reader = User::factory()->create(['username' => 'ada']);
        $category = Category::create(['name' => 'Tarih', 'slug' => 'tarih', 'description' => 'Tarih']);
        $post = Post::create(['user_id' => $author->id, 'category_id' => $category->id, 'title' => 'Geçmişe bakış', 'slug' => 'gecmise-bakis', 'excerpt' => 'Kısa açıklama', 'body' => 'Yazı içeriği', 'status' => 'published', 'published_at' => now()]);
        $this->actingAs($author)->post(route('comment.store', $post), ['body' => '@ada bu keşif hakkında ne düşünüyorsun?'])->assertRedirect();
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $reader->id, 'type' => MentionedInComment::class]);
    }
}
