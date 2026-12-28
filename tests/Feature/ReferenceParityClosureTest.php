<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\SiteAnnouncement;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReferenceParityClosureTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_is_available_without_exposing_unknown_emails(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'writer@example.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('success');
        Notification::assertSentTo($user, ResetPasswordLink::class);

        $this->post(route('password.email'), ['email' => 'missing@example.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('success');
    }

    public function test_token_api_only_returns_the_authenticated_user_and_supports_revocation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('account.api-tokens.store'), ['name' => 'Yerel deneme', 'expires_in_days' => 90])
            ->assertRedirect()->assertSessionHas('created_api_token');
        $plainToken = session('created_api_token');

        $this->withToken($plainToken)->getJson('/api/user')->assertOk()->assertJsonPath('id', $user->id);
        $token = $user->apiTokens()->firstOrFail();
        $this->actingAs($user)->delete(route('account.api-tokens.destroy', $token))->assertRedirect();
        $this->withToken($plainToken)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_admin_can_create_and_edit_role_targeted_announcements(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $announcement = SiteAnnouncement::create(['created_by' => $admin->id, 'title' => 'Bakım duyurusu', 'body' => 'Planlı bakım bilgisi.', 'audience_role' => 'reader']);

        $this->actingAs($admin)->put(route('admin.announcements.update', $announcement), [
            'title' => 'Güncel duyuru',
            'body' => 'Güncellenmiş bakım bilgisi.',
            'audience_role' => 'all',
        ])->assertRedirect();

        $this->assertDatabaseHas('site_announcements', ['id' => $announcement->id, 'title' => 'Güncel duyuru', 'audience_role' => 'all']);
        $this->get(route('admin.settings'))->assertOk();
        $this->get(route('admin.exception-logs'))->assertOk();
    }

    public function test_reader_can_dismiss_an_announcement_from_the_inbox(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reader = User::factory()->create(['role' => 'reader']);
        $announcement = SiteAnnouncement::create(['created_by' => $admin->id, 'title' => 'Okur duyurusu', 'body' => 'Bu duyuru okurlara yöneliktir.', 'audience_role' => 'all']);

        $this->actingAs($reader)->get(route('announcements.index'))->assertOk()->assertSee('Okur duyurusu');
        $this->patch(route('announcements.dismiss', $announcement))->assertRedirect();
        $this->get(route('announcements.index'))->assertOk()->assertDontSee('Okur duyurusu');
    }

    public function test_category_page_keeps_primary_category_posts_and_includes_secondary_categories(): void
    {
        $author = User::factory()->create(['role' => 'author']);
        $primary = Category::create(['name' => 'Tarih', 'slug' => 'tarih', 'description' => 'Tarih yazıları']);
        $secondary = Category::create(['name' => 'İnsan ve Evren', 'slug' => 'insan-evren', 'description' => 'İnsan ve evren']);
        $post = $author->posts()->create([
            'category_id' => $primary->id,
            'title' => 'Yıldızlara bakış',
            'slug' => 'yildizlara-bakis',
            'excerpt' => 'Geçmişten bugüne gözlem.',
            'body' => 'Gökyüzü gözlemleri insanlık tarihini şekillendirdi.',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $post->categories()->sync([$secondary->id]);

        $this->get(route('category', $primary->slug))->assertOk()->assertSee($post->title);
        $this->get(route('category', $secondary->slug))->assertOk()->assertSee($post->title);
    }
}
