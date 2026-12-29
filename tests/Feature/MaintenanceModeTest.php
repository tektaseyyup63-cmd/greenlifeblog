<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_site_loads_when_maintenance_is_off(): void
    {
        Storage::fake('local');

        $this->get(route('home'))->assertOk();
    }

    public function test_guest_sees_maintenance_while_login_remains_available(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('maintenance.flag', '1');

        $this->get(route('home'))->assertServiceUnavailable();
        $this->get(route('login'))->assertOk();
    }

    public function test_admin_can_sign_in_and_open_admin_panel_during_maintenance(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('maintenance.flag', '1');
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('GreenLife2026!'),
        ]);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'GreenLife2026!',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.index'))->assertOk();
    }

    public function test_non_admin_cannot_open_admin_panel_or_change_maintenance(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('maintenance.flag', '1');
        $user = User::factory()->create(['role' => 'reader']);

        $this->actingAs($user)->get(route('admin.index'))->assertServiceUnavailable();
        $this->actingAs($user)->post(route('admin.maintenance'), ['enabled' => false])->assertServiceUnavailable();
        Storage::disk('local')->assertExists('maintenance.flag');

        Storage::disk('local')->delete('maintenance.flag');

        $this->actingAs($user)->post(route('admin.maintenance'), ['enabled' => true])->assertForbidden();
        Storage::disk('local')->assertMissing('maintenance.flag');
    }

    public function test_admin_can_disable_maintenance_from_admin_panel(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('maintenance.flag', '1');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.maintenance'), ['enabled' => false])->assertRedirect();

        Storage::disk('local')->assertMissing('maintenance.flag');
        $this->get(route('home'))->assertOk();
    }

    public function test_admin_can_enable_and_disable_maintenance_without_losing_panel_access(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.maintenance'), ['enabled' => true])->assertRedirect();
        Storage::disk('local')->assertExists('maintenance.flag');
        $this->get(route('admin.index'))->assertOk();

        $this->post(route('admin.maintenance'), ['enabled' => false])->assertRedirect();
        Storage::disk('local')->assertMissing('maintenance.flag');
        $this->get(route('home'))->assertOk();
    }
}
