<?php

namespace Tests\Feature;

use App\Models\ArticleSeries;
use App\Models\Category;
use App\Models\MediaAsset;
use App\Models\Post;
use App\Models\PostReference;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Services\WebhookDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RemainingReaderAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_preferences_reading_goals_and_exports_are_saved(): void
    {
        $user = User::factory()->create(['username' => 'ada']);
        $this->actingAs($user)->put(route('account.update'), ['name' => 'Ada Okur', 'username' => 'ada-okur', 'bio' => 'Doğa meraklısı.', 'social_links' => ['website' => 'https://example.test'], 'daily_reading_goal' => 12, 'weekly_reading_goal' => 6, 'notification_preferences' => ['mentions', 'security']])->assertRedirect();
        $this->assertSame(12, $user->fresh()->daily_reading_goal);
        $this->assertFalse($user->fresh()->notification_preferences['author_posts']);
        $this->actingAs($user)->get(route('account.export.json'))->assertDownload('greenlife-verilerim.json');
        $this->actingAs($user)->get(route('account.export.csv'))->assertDownload('greenlife-verilerim.csv');
        $this->actingAs($user)->get(route('account.settings'))->assertOk()->assertSee('Hesap ve okuma hedefleri');
    }

    public function test_two_factor_login_requires_and_accepts_a_totp_code(): void
    {
        $user = User::factory()->create(['email' => 'two@example.test', 'password' => Hash::make('GreenLife2026!')]);
        $user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => []])->save();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'GreenLife2026!'])->assertRedirect(route('login.two-factor'));
        $code = $this->totpCode('JBSWY3DPEHPK3PXP');
        $this->post(route('login.two-factor.verify'), ['code' => $code])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(app(TwoFactorService::class)->verify('JBSWY3DPEHPK3PXP', $code));
    }

    public function test_two_factor_setup_confirms_secret_and_returns_recovery_codes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('account.two-factor'))->assertOk()->assertSee('Authenticator');
        $secret = $user->fresh()->two_factor_secret;
        $this->post(route('account.two-factor.enable'), ['code' => $this->totpCode($secret)])->assertRedirect()->assertSessionHas('recovery_codes');
        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);
        $this->assertCount(8, session('recovery_codes'));
    }

    public function test_gallery_similar_posts_series_and_feeds_render(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $category = Category::create(['name' => 'Bilimsel Keşifler', 'slug' => 'bilim', 'description' => 'Araştırma']);
        $series = ArticleSeries::create(['user_id' => $author->id, 'title' => 'Bilim notları', 'slug' => 'bilim-notlari']);
        $post = Post::create(['user_id' => $author->id, 'category_id' => $category->id, 'series_id' => $series->id, 'title' => 'Mikroskopla yeni bakış', 'slug' => 'mikroskopla-yeni-bakis', 'excerpt' => 'Bir damla sudaki yaşamı gözlemlemek.', 'body' => 'Mikroskop küçük canlıları görünür kılar. Gözlem yeni sorular doğurur.', 'tags' => ['mikroskop', 'bilim'], 'status' => 'published', 'published_at' => now()]);
        $similar = Post::create(['user_id' => $author->id, 'category_id' => $category->id, 'title' => 'Mikroskobik yaşam', 'slug' => 'mikroskobik-yasam', 'excerpt' => 'Görünmeyen dünyalar.', 'body' => 'Gözlem yapılır ve öğrenme sürer.', 'tags' => ['mikroskop'], 'status' => 'published', 'published_at' => now()]);
        $asset = MediaAsset::create(['user_id' => $author->id, 'original_name' => 'damla.png', 'path' => 'media/damla.png', 'mime_type' => 'image/png', 'size' => 100]);
        $post->gallery()->attach($asset->id, ['position' => 0]);
        PostReference::create(['post_id' => $post->id, 'source_name' => 'Kaynak', 'title' => 'Mikroskop rehberi', 'url' => 'https://example.test/microscope', 'quote' => 'Kaynak açıklaması']);
        $this->get(route('post.show', $post))->assertOk()->assertSee('damla.png')->assertSee('Benzer yazılar')->assertSee($similar->title)->assertSee('Mikroskop rehberi');
        $this->get(route('series.show', $series->slug))->assertOk()->assertSee($post->title);
        $this->get(route('feed.rss'))->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
        $this->get(route('sitemap'))->assertOk()->assertSee($post->slug);
    }

    public function test_feedback_and_today_in_history_are_available(): void
    {
        $this->post(route('feedback.store'), ['type' => 'bug', 'subject' => 'Görsel açılmıyor', 'message' => 'Bu görseli açarken hata ile karşılaşıyorum.'])->assertRedirect();
        $this->assertDatabaseHas('feedback_reports', ['type' => 'bug', 'status' => 'open']);
        $this->get(route('history.today'))->assertOk();
    }

    public function test_webhooks_reject_private_destinations(): void
    {
        $dispatcher = app(WebhookDispatcher::class);
        $this->assertFalse($dispatcher->safeUrl('http://localhost/hook'));
        $this->assertFalse($dispatcher->safeUrl('https://127.0.0.1/hook'));
    }

    private function totpCode(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($secret) as $character) {
            $bits .= str_pad(decbin(strpos($alphabet, $character)), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $key .= chr(bindec($chunk));
            }
        }
        $counter = (int) floor(time() / 30);
        $digest = hash_hmac('sha1', pack('N2', 0, $counter), $key, true);
        $offset = ord($digest[19]) & 0x0F;
        $number = (unpack('N', substr($digest, $offset, 4))[1] & 0x7FFFFFFF) % 1_000_000;

        return str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }
}
