<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_menu_item_opens_the_signed_in_users_own_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'My Profile User',
            'email' => 'profile@example.com',
            'email_verified_at' => now(),
        ]);
        $otherUser = User::factory()->create([
            'name' => 'Another User',
            'email' => 'another@example.com',
        ]);
        $user->assignRole(Role::create([
            'name' => 'Profile Viewer',
            'guard_name' => 'web',
        ]));

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('My Profile')
            ->assertSee('profile@example.com')
            ->assertSee('Profile Viewer')
            ->assertSee('Verified')
            ->assertSee('href="'.route('profile.show').'"', false)
            ->assertDontSee($otherUser->email);
    }

    public function test_profile_page_requires_authentication(): void
    {
        $this->get(route('profile.show'))
            ->assertRedirect(route('login'));
    }
}
