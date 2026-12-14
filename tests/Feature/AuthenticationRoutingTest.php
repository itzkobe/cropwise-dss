<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_always_redirects_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_still_open_login_page(): void
    {
        $user = User::create([
            'name' => 'Test Farmer',
            'email' => 'farmer@example.test',
            'password' => 'Password12345',
            'role' => 'farmer',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('login'))
            ->assertOk()
            ->assertViewIs('auth.login');
    }

    public function test_admin_can_create_an_engine_rule(): void
    {
        $admin = User::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.test',
            'password' => 'Password12345',
            'role' => 'admin',
            'status' => 'active',
            'module_access' => ['rules'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.rules.store'), [
                'slug' => 'test-rotation-rule',
                'title' => 'Test rotation rule',
                'description' => 'A rule used to verify engine rule creation.',
                'enabled' => '1',
            ])
            ->assertRedirect(route('admin.rules'));

        $this->assertDatabaseHas('engine_rules', [
            'slug' => 'test-rotation-rule',
            'title' => 'Test rotation rule',
            'enabled' => 1,
        ]);
    }
}
