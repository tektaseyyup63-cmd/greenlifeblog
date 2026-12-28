<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\PostReference;
use App\Models\PostTranslation;
use App\Models\ReadingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssistantAnalyticsLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_assistant_summarizes_and_suggests_without_external_credentials(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $category = Category::create(['name' => 'Uzay ve Gökyüzü', 'slug' => 'uzay', 'description' => 'Gezegen ve yıldız gözlemleri']);
        $body = 'Gezegenler yıldızların çevresinde dolanır. Bu yörüngeler gökyüzündeki hareketleri açıklar. Gözlem yapmak yeni sorular doğurur.';

        $this->actingAs($editor)->postJson(route('admin.assistant.summary'), ['body' => str_repeat($body.' ', 4)])
            ->assertOk()->assertJsonStructure(['summary']);
        $this->actingAs($editor)->postJson(route('admin.assistant.suggestions'), ['title' => 'Yörüngeler', 'body' => str_repeat('Gezegen yıldız gökyüzü yörünge gözlem. ', 3)])
            ->assertOk()->assertJsonPath('category_id', $category->id)->assertJsonStructure(['title', 'tags']);
    }

    public function test_article_translation_sources_and_question_assistant_render(): void
    {
        [$author, $category, $post] = $this->makeArticle();
        PostTranslation::create(['post_id' => $post->id, 'locale' => 'en', 'title' => 'A translated discovery', 'excerpt' => 'Translated summary', 'body' => 'Stars and planets move through space.']);
        PostReference::create(['post_id' => $post->id, 'source_name' => 'Local Observatory', 'title' => 'Night sky guide', 'url' => 'https://example.test/sky', 'quote' => 'A short source note.']);

        $this->withSession(['locale' => 'en'])->get(route('post.show', $post))->assertOk()->assertSee('A translated discovery')->assertSee('Night sky guide');
        $this->postJson(route('post.ask', $post), ['question' => 'What moves through space?'])
            ->assertOk()->assertJsonPath('source', $post->title)->assertJsonStructure(['answer']);
    }

    public function test_spam_comment_is_held_and_bulk_moderation_is_audited(): void
    {
        [$author, , $post] = $this->makeArticle();
        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($author)->post(route('comment.store', $post), ['body' => 'See this now https://a.test https://b.test https://c.test'])
            ->assertSessionHas('success');
        $comment = Comment::latest('id')->firstOrFail();
        $this->assertSame('pending', $comment->moderation_status);

        $this->actingAs($editor)->post(route('admin.moderation.bulk'), ['ids' => [$comment->id], 'decision' => 'approve'])->assertRedirect();
        $this->assertSame('approved', $comment->fresh()->moderation_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'comment.approve', 'subject_id' => $comment->id]);
    }

    public function test_analytics_page_uses_recorded_reading_events(): void
    {
        [, , $post] = $this->makeArticle();
        $admin = User::factory()->create(['role' => 'admin']);
        ReadingEvent::create(['post_id' => $post->id, 'viewed_at' => now()->setTime(9, 0)]);

        $this->actingAs($admin)->get(route('admin.analytics'))->assertOk()->assertSee('Yazar performansı')->assertSee('Kategori performansı');
    }

    private function makeArticle(): array
    {
        $author = User::factory()->create(['role' => 'author']);
        $category = Category::create(['name' => 'Bilimsel Keşifler', 'slug' => 'bilim', 'description' => 'Yeni araştırmalar']);
        $post = Post::create(['user_id' => $author->id, 'category_id' => $category->id, 'title' => 'Gökyüzünde yeni sorular', 'slug' => 'gokyuzunde-yeni-sorular', 'excerpt' => 'Gözlemler evreni anlamaya katkı sağlar.', 'body' => 'Yıldızlar uzak mesafelerde parlar. Gezegenler yıldızların çevresinde hareket eder.', 'status' => 'published', 'published_at' => now()]);

        return [$author, $category, $post];
    }
}
