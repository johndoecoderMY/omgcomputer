<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_users_are_redirected_to_the_verification_screen(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertInstanceOf(MustVerifyEmail::class, $user);

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verify your email')
            ->assertSee($user->email);
    }

    public function test_verified_users_can_access_the_workspace(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_verification_email_can_be_resent(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verification_email_uses_the_branded_layout_and_plain_text_fallback(): void
    {
        $user = User::factory()->unverified()->create(['name' => 'Taylor']);
        $message = (new VerifyEmail)->toMail($user);
        $html = (string) $message->render();

        $this->assertSame('Verify your OMG Computer account', $message->subject);
        $this->assertStringContainsString('logoex2w.png', $html);
        $this->assertStringContainsString('EMAIL VERIFICATION', $html);
        $this->assertStringContainsString('Hello Taylor,', $html);
        $this->assertStringContainsString('Verify email address', $html);
        $this->assertStringContainsString('verify-email/'.$user->id.'/'.sha1($user->email), $html);
        $this->assertStringContainsString('Questions? Reply to this email', $html);
        $this->assertSame('emails.verify-email', $message->view['html']);
        $this->assertSame('emails.verify-email-text', $message->view['text']);
        $this->assertStringContainsString(
            'Confirm this email address to activate your OMG Computer account:',
            view($message->view['text'], $message->viewData)->render(),
        );
    }

    public function test_email_can_be_verified_with_a_valid_signed_link(): void
    {
        Event::fake([Verified::class]);
        $user = User::factory()->unverified()->create();
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addHour(),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())],
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->assertNotNull($user->fresh()->email_verified_at);
        Event::assertDispatched(Verified::class);
    }
}
