<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemePreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_saves_theme_to_user_account(): void
    {
        $user = User::factory()->create(['theme' => null]);

        $this->actingAs($user)
            ->postJson(route('theme.update'), ['theme' => 'dark'])
            ->assertNoContent();

        $this->assertSame('dark', $user->fresh()->theme);
    }

    public function test_theme_update_requires_auth(): void
    {
        $this->postJson(route('theme.update'), ['theme' => 'dark'])->assertUnauthorized();
    }

    public function test_login_page_is_always_light_regardless_of_stored_preference(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertDontSee('class="dark"', false);
    }

    public function test_invalid_theme_falls_back_to_light(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('theme.update'), ['theme' => 'neon'])->assertNoContent();

        $this->assertSame('light', $user->fresh()->theme);
    }

    public function test_dashboard_renders_with_dark_class_for_dark_user(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create(['theme' => 'dark']);
        $user->assignRole('viewer');

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('<html lang="en" class="dark"', false);
    }
}
