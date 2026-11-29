<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\PlannerRoleSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200)
            ->assertSee('Create your account')
            ->assertSee('name="email"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-controls="password_confirmation"', false)
            ->assertSee('Already have an account?')
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_new_users_can_register(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice'));
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('customer'));
        $this->assertFalse($user->hasRole('member'));
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'email_verified_at' => null,
            'force_password_change' => false,
        ]);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_rejects_email_addresses_longer_than_the_database_column(): void
    {
        $this->seed(PlannerRoleSeeder::class);

        $this->post('/register', [
            'name' => 'Long Email User',
            'email' => str_repeat('a', 180).'@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['name' => 'Long Email User']);
    }

    public function test_registration_rejects_unconfirmed_passwords(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
