<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\ProfileActivity;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\PlannerRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk()
            ->assertSee('Overview')
            ->assertSee('Edit profile')
            ->assertSee('Take photo')
            ->assertDontSee('class="form-control is-invalid"', false)
            ->assertDontSee('@error', false)
            ->assertSee('Security')
            ->assertSee('Settings')
            ->assertSee('Activity')
            ->assertSee('nav-item dropdown d-none d-md-block', false)
            ->assertSee('id="navbarDropdownUser"', false)
            ->assertSee('d-none d-md-block', false)
            ->assertSee('id="navbarMobileAccountButton"', false)
            ->assertSee('data-bs-target="#navbarMobileAccountModal"', false)
            ->assertSee('id="navbarMobileAccountModal"', false)
            ->assertSee('aria-label="Open account menu for '.$user->name.'"', false)
            ->assertSee('Email inbox')
            ->assertSee('Tasks')
            ->assertSee('Profile and account')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertDontSee('navbar-vertical.html#!')
            ->assertDontSee('../pages/user/settings.html');

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Go to panel', 'Notifications', 'Email inbox']);
    }

    public function test_staff_notification_preferences_default_on_and_can_be_changed(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        config(['services.beams.enabled' => true]);
        $staff = User::factory()->create(['email' => 'staff@omgcomputer.my']);
        $staff->assignRole('member');

        $this->assertSame(['email' => true, 'push' => true], $staff->notificationPreferences());

        $this->actingAs($staff)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Enable this browser')
            ->assertSee('Receive staff notification emails');

        $this->put(route('profile.notifications.update'), [
            'email_notifications' => '0',
            'push_notifications' => '0',
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHas('profile-tab', 'settings');

        $this->assertSame(['email' => false, 'push' => false], $staff->fresh()->notificationPreferences());
        $this->assertDatabaseHas('profile_activities', [
            'actor_id' => $staff->id,
            'event' => 'notification_preferences_updated',
        ]);
    }

    public function test_customer_can_opt_in_to_push_but_cannot_enable_staff_notification_email(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        config(['services.beams.enabled' => true]);
        $customer = User::factory()->create(['email' => 'customer@omgcomputer.my']);
        $customer->assignRole('customer');

        $this->assertSame(['email' => false, 'push' => false], $customer->notificationPreferences());

        $this->actingAs($customer)
            ->put(route('profile.notifications.update'), [
                'email_notifications' => '1',
                'push_notifications' => '1',
            ])->assertRedirect(route('profile.edit'));

        $this->assertSame(['email' => false, 'push' => true], $customer->fresh()->notificationPreferences());
    }

    public function test_admin_account_menu_links_to_email_calendar_and_tasks(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('href="'.route('email.inbox').'"', false)
            ->assertSee('Email inbox')
            ->assertSee('href="'.route('calendar').'"', false)
            ->assertSee('Calendar')
            ->assertSee('href="'.route('tasks.index').'"', false)
            ->assertSee('Tasks');
    }

    public function test_customer_profile_hides_team_and_department_information(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Team member')
            ->assertDontSee('No department assigned')
            ->assertDontSee('Not assigned')
            ->assertDontSee('>Team<', false)
            ->assertDontSee('>Department<', false)
            ->assertDontSee('Team directory');
    }

    public function test_member_profiles_show_phone_but_hide_private_address(): void
    {
        $viewer = User::factory()->create();
        $member = User::factory()->create([
            'phone' => '+60123456789',
            'address' => 'Private home address',
        ]);
        $department = Department::query()->create(['name' => 'Repairs']);
        $team = Team::query()->create([
            'name' => 'Laptop Support',
            'department_id' => $department->id,
        ]);
        $member->teams()->attach($team);

        $this->actingAs($viewer)
            ->get(route('members.show', $member))
            ->assertOk()
            ->assertSee($member->name)
            ->assertSee($member->email)
            ->assertSee('+60123456789')
            ->assertSee('Laptop Support')
            ->assertSee('Repairs')
            ->assertDontSee('Private home address')
            ->assertDontSee('Delete my account')
            ->assertDontSee('Save profile');

        $this->get(route('members.show', $viewer))
            ->assertRedirect(route('profile.edit'));
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'phone' => '+60123456789',
                'address' => '123 Example Street, Kampar',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertSame('+60123456789', $user->phone);
        $this->assertSame('123 Example Street, Kampar', $user->address);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('profile_activities', [
            'actor_id' => $user->id,
            'event' => 'profile_updated',
        ]);
    }

    public function test_profile_password_update_requires_matching_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Confirm new password');

        $this->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'A-new-safe-password-2026',
            'password_confirmation' => 'A-different-safe-password-2026',
        ])->assertSessionHasErrors('password', null, 'updatePassword');

        $this->assertFalse(Hash::check('A-new-safe-password-2026', $user->fresh()->password));
    }

    public function test_user_can_upload_replace_and_remove_their_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user);
        $profileDetails = [
            'name' => $user->name,
            'email' => $user->email,
        ];

        $this->patch(route('profile.update'), [
            ...$profileDetails,
            'photo' => UploadedFile::fake()->image('first-photo.jpg'),
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $firstPhotoPath = $user->fresh()->profile_photo_path;
        $this->assertNotNull($firstPhotoPath);
        Storage::disk('public')->assertExists($firstPhotoPath);
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($firstPhotoPath), false);

        $this->patch(route('profile.update'), [
            ...$profileDetails,
            'photo' => UploadedFile::fake()->image('replacement.webp'),
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $replacementPath = $user->fresh()->profile_photo_path;
        $this->assertNotSame($firstPhotoPath, $replacementPath);
        Storage::disk('public')->assertMissing($firstPhotoPath);
        Storage::disk('public')->assertExists($replacementPath);

        $this->patch(route('profile.update'), [
            ...$profileDetails,
            'remove_photo' => '1',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNull($user->fresh()->profile_photo_path);
        Storage::disk('public')->assertMissing($replacementPath);
    }

    public function test_profile_photo_upload_accepts_camera_sized_images_and_rejects_unsupported_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()->image('camera-photo.jpg')->size(3500),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->fresh()->profile_photo_path);
        $cameraPhotoPath = $user->fresh()->profile_photo_path;

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('photo');

        $this->assertSame($cameraPhotoPath, $user->fresh()->profile_photo_path);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
        $this->assertDatabaseMissing('profile_activities', [
            'actor_id' => $user->id,
            'event' => 'profile_updated',
        ]);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
        $this->assertDatabaseHas('profile_activities', [
            'actor_id' => $user->id,
            'event' => 'account_deleted',
        ]);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_profile_activity_is_private_and_password_changes_are_logged(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('data-profile-tab="overview"', false)
            ->assertSee('data-profile-tab="edit"', false)
            ->assertSee('data-profile-tab="security"', false)
            ->assertSee('data-profile-tab="settings"', false)
            ->assertSee('data-profile-tab="activity"', false)
            ->assertSee('Account activity')
            ->assertSee('data-datatable', false);

        $this->actingAs($user)->put('/password', [
            'current_password' => 'password',
            'password' => 'New-password-123!',
            'password_confirmation' => 'New-password-123!',
        ])->assertRedirect();

        $this->getJson(route('profile.activity', ['draw' => 1, 'start' => 0, 'length' => 25]))
            ->assertOk()
            ->assertJsonPath('data.0.event', 'Password changed');

        $this->actingAs($otherUser)
            ->getJson(route('profile.activity', ['draw' => 1, 'start' => 0, 'length' => 25]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0);

        $this->assertDatabaseHas('profile_activities', [
            'actor_id' => $user->id,
            'event' => 'password_updated',
        ]);
        $this->assertInstanceOf(ProfileActivity::class, $user->profileActivities()->first());
    }
}
