<?php

namespace Tests\Feature;

use App\Mail\ConfirmNewsletterSubscription;
use App\Models\Category;
use App\Models\NewsletterSubscription;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_newsletter_signup_saves_pending_subscription_and_sends_confirmation(): void
    {
        Mail::fake();

        $this->from(route('home'))->post(route('newsletter.store'), ['email' => 'Reader@Example.test'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('newsletter_subscriptions', [
            'email' => 'reader@example.test',
            'status' => 'pending',
        ]);
        Mail::assertSent(ConfirmNewsletterSubscription::class);
    }

    public function test_invalid_newsletter_email_is_rejected_in_turkish(): void
    {
        Mail::fake();

        $this->from(route('home'))->post(route('newsletter.store'), ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('newsletter_subscriptions', 0);
        Mail::assertNothingSent();
    }

    public function test_email_confirmation_requires_post_and_activates_subscription_once(): void
    {
        $token = 'test-confirm-token';
        $subscription = NewsletterSubscription::create([
            'email' => 'reader@example.test',
            'status' => 'pending',
            'verification_token_hash' => hash('sha256', $token),
            'verification_sent_at' => now(),
            'unsubscribe_token_hash' => hash('sha256', 'unsubscribe-token'),
        ]);

        $url = route('newsletter.confirm.form', [$subscription, $token]);
        $this->get($url)->assertOk()->assertSee('E-posta adresini doğrula');
        $this->assertSame('pending', $subscription->fresh()->status);

        $this->post(route('newsletter.confirm', [$subscription, $token]))->assertOk();
        $this->assertSame('subscribed', $subscription->fresh()->status);
        $this->assertNull($subscription->fresh()->verification_token_hash);
        $this->post(route('newsletter.confirm', [$subscription, $token]))->assertNotFound();
    }

    public function test_newsletter_unsubscribe_requires_confirmation_post(): void
    {
        $token = 'test-unsubscribe-token';
        $subscription = NewsletterSubscription::create([
            'email' => 'reader@example.test',
            'status' => 'subscribed',
            'verified_at' => now(),
            'unsubscribe_token_hash' => hash('sha256', $token),
        ]);

        $this->get(route('newsletter.unsubscribe.form', [$subscription, $token]))->assertOk();
        $this->assertSame('subscribed', $subscription->fresh()->status);
        $this->post(route('newsletter.unsubscribe', [$subscription, $token]))->assertRedirect(route('home'));
        $this->assertSame('unsubscribed', $subscription->fresh()->status);
    }

    public function test_only_editor_and_admin_can_view_newsletter_subscribers(): void
    {
        NewsletterSubscription::create(['email' => 'reader@example.test', 'status' => 'pending']);
        $reader = User::factory()->create(['role' => 'reader']);

        $this->actingAs($reader)->get(route('admin.newsletter.index'))->assertForbidden();

        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($editor)->get(route('admin.newsletter.index'))->assertOk()->assertSee('reader@example.test');
    }

    public function test_privacy_notice_and_consent_controls_are_available(): void
    {
        $this->get(route('privacy'))->assertOk()->assertSee('Gizlilik ve çerez bilgilendirmesi');
        $this->get(route('home'))->assertOk()->assertSee('cookie-consent')->assertSee('Yalnızca gerekli');
    }

    public function test_article_renders_fenced_code_as_escaped_copyable_code(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $category = Category::create(['name' => 'Bilim', 'slug' => 'bilim', 'description' => 'Bilim yazıları']);
        $post = Post::create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'Kod örneği',
            'slug' => 'kod-ornegi',
            'excerpt' => 'Güvenli kod bloğu.',
            'body' => "Kısa açıklama.\n\n```php\necho '<script>';\n```",
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get(route('post.show', $post))->assertOk()
            ->assertSee('data-copy-code', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
