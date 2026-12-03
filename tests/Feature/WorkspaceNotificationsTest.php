<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Project;
use App\Models\RepairTicket;
use App\Models\Task;
use App\Models\User;
use App\Notifications\WorkspaceNotification;
use App\Services\BeamsPushNotifier;
use Database\Seeders\PlannerRoleSeeder;
use Carbon\Carbon;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Pusher\PushNotifications\PushNotifications;
use Tests\TestCase;

class WorkspaceNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.beams.enabled' => false]);
    }

    public function test_workspace_notifications_broadcast_without_waiting_for_the_default_queue(): void
    {
        $notification = new WorkspaceNotification('Task assigned', 'A task was assigned.', '/tasks');

        $this->assertSame('sync', $notification->toBroadcast(User::factory()->make())->connection);
    }

    public function test_beams_auth_endpoint_only_issues_a_token_for_the_authenticated_user(): void
    {
        $secretKey = 'test-secret-key-with-at-least-32-bytes';
        config([
            'services.beams.enabled' => true,
            'services.beams.instance_id' => 'test-instance',
            'services.beams.secret_key' => $secretKey,
        ]);
        $this->seed(PlannerRoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('member');
        $notification = new WorkspaceNotification('Task assigned', 'A task was assigned.', '/tasks');
        $this->assertContains(BeamsPushNotifier::class, $notification->via($user));
        $this->assertInstanceOf(
            BeamsPushNotifier::class,
            app(ChannelManager::class)->driver(BeamsPushNotifier::class),
        );

        $response = $this->actingAs($user)
            ->getJson(route('beams.auth', ['user_id' => $user->getKey()]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonStructure(['token']);
        $claims = JWT::decode($response->json('token'), new Key($secretKey, 'HS256'));
        $this->assertSame((string) $user->getKey(), $claims->sub);

        $this->getJson(route('beams.auth', ['user_id' => 'another-user']))
            ->assertUnauthorized();
    }

    public function test_beams_web_notification_includes_the_application_icon(): void
    {
        config([
            'services.beams.enabled' => true,
            'services.beams.instance_id' => 'test-instance',
            'services.beams.secret_key' => 'test-secret-key-with-at-least-32-bytes',
        ]);
        $user = User::factory()->create();
        $notification = new WorkspaceNotification('Task assigned', 'A task was assigned.', '/tasks');
        $beamsClient = \Mockery::mock(PushNotifications::class);
        $beamsClient->shouldReceive('publishToUsers')
            ->once()
            ->with([(string) $user->getKey()], [
                'web' => [
                    'notification' => [
                        'title' => 'Task assigned',
                        'body' => 'A task was assigned.',
                        'icon' => asset('assets/img/favicons/android-chrome-192x192.png'),
                        'deep_link' => url('/tasks'),
                    ],
                ],
            ]);

        $notifier = app(BeamsPushNotifier::class);
        $clientProperty = new \ReflectionProperty(BeamsPushNotifier::class, 'client');
        $clientProperty->setValue($notifier, $beamsClient);

        $notifier->send($user, $notification);
    }

    public function test_push_settings_are_available_in_the_profile_when_beams_is_configured(): void
    {
        config([
            'services.beams.enabled' => true,
            'services.beams.instance_id' => 'test-instance',
            'services.beams.secret_key' => 'test-secret-key-with-at-least-32-bytes',
        ]);
        $this->seed(PlannerRoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('member');

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('data-enable-push-notifications', false)
            ->assertSee('data-beams-push-enabled="true"', false)
            ->assertSee('data-beams-instance-id="test-instance"', false);

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('data-enable-push-notifications', false)
            ->assertDontSee('Enable push notifications');
    }

    public function test_workspace_notification_email_is_limited_to_company_domain_staff(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $notification = new WorkspaceNotification('Task assigned', 'A task was assigned.', '/tasks');

        $companyStaff = User::factory()->create(['email' => 'staff@OMGCOMPUTER.MY']);
        $companyStaff->assignRole('member');
        $otherDomainStaff = User::factory()->create(['email' => 'staff@example.test']);
        $otherDomainStaff->assignRole('admin');
        $nonStaff = User::factory()->create(['email' => 'customer@omgcomputer.my']);
        $nonStaff->assignRole('customer');

        $this->assertSame(['database', 'broadcast', 'mail'], $notification->via($companyStaff));
        $this->assertSame(['database', 'broadcast'], $notification->via($otherDomainStaff));
        $this->assertSame(['database', 'broadcast'], $notification->via($nonStaff));
    }

    public function test_notification_preferences_gate_only_email_and_push_channels(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        config(['services.beams.enabled' => true]);
        $staff = User::factory()->create(['email' => 'staff@omgcomputer.my']);
        $staff->assignRole('member');
        $notification = new WorkspaceNotification('Task assigned', 'A task was assigned.', '/tasks');

        $this->assertSame(
            ['database', 'broadcast', BeamsPushNotifier::class, 'mail'],
            $notification->via($staff),
        );

        $staff->forceFill([
            'notification_preferences' => ['email' => false, 'push' => false],
        ])->save();

        $this->assertSame(['database', 'broadcast'], $notification->via($staff->fresh()));
    }

    public function test_workspace_notification_email_uses_the_responsive_branded_layout(): void
    {
        $recipient = User::factory()->make(['name' => 'Jamie Lee']);
        $mail = (new WorkspaceNotification('Project updated', 'Website refresh was updated.', '/projects/12'))
            ->toMail($recipient);
        $html = (string) $mail->render();

        $this->assertSame('Project updated', $mail->subject);
        $this->assertStringContainsString('Hello Jamie Lee,', $html);
        $this->assertStringContainsString('Website refresh was updated.', $html);
        $this->assertStringContainsString('href="/projects/12"', $html);
        $this->assertStringContainsString('Open workspace', $html);
        $this->assertStringContainsString('max-width: 620px', $html);
    }

    public function test_task_assignment_notifies_the_assignee(): void
    {
        config([
            'services.beams.enabled' => true,
            'services.beams.instance_id' => 'test-instance',
            'services.beams.secret_key' => 'test-secret-key-with-at-least-32-bytes',
        ]);
        Notification::fake();
        $actor = $this->adminUser();
        $assignee = User::factory()->create(['email' => 'staff@omgcomputer.my']);
        $assignee->assignRole('member');
        $project = Project::query()->create(['name' => 'Mentoring portal']);

        $this->actingAs($actor)
            ->post(route('projects.tasks.store', $project), [
                'title' => 'Review the student proposal',
                'status' => 'backlog',
                'priority' => 'medium',
                'assigned_to' => $assignee->id,
            ])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($assignee, WorkspaceNotification::class, function (WorkspaceNotification $notification) use ($assignee): bool {
            $channels = $notification->via($assignee);

            return $notification->title === 'Task assigned to you'
                && str_contains($notification->message, 'Review the student proposal')
                && in_array(BeamsPushNotifier::class, $channels, true)
                && in_array('mail', $channels, true);
        });
        Notification::assertNotSentTo($actor, WorkspaceNotification::class);
    }

    public function test_assigned_subtasks_notify_their_assignee(): void
    {
        Notification::fake();
        $actor = $this->adminUser();
        $assignee = User::factory()->create();
        $assignee->assignRole('member');
        $project = Project::query()->create(['name' => 'Student prototype']);
        $parent = $project->tasks()->create([
            'title' => 'Build the prototype',
            'status' => 'backlog',
            'priority' => 'medium',
        ]);

        $this->actingAs($actor)
            ->post(route('tasks.subtasks.store', $parent), [
                'title' => 'Test the login flow',
                'status' => 'backlog',
                'priority' => 'medium',
                'assigned_to' => $assignee->id,
            ])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($assignee, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => str_contains($notification->message, 'Test the login flow'));
    }

    public function test_task_completion_notifies_creator_and_assignees_but_not_the_actor(): void
    {
        Notification::fake();
        $actor = $this->adminUser();
        $creator = User::factory()->create();
        $assignee = User::factory()->create();
        $assignee->assignRole('member');
        $task = Task::query()->create([
            'title' => 'Prepare launch checklist',
            'status' => 'backlog',
            'priority' => 'medium',
            'created_by_user_id' => $creator->id,
        ]);
        $task->assignees()->sync([$actor->id, $assignee->id]);

        $this->actingAs($actor)
            ->patch(route('tasks.update-status', $task), ['done' => true])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($creator, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === 'Task marked done');
        Notification::assertSentTo($assignee, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === 'Task marked done');
        Notification::assertNotSentTo($actor, WorkspaceNotification::class);
    }

    public function test_project_updates_notify_the_creator_and_assignees(): void
    {
        Notification::fake();
        $creator = $this->adminUser();
        $assignee = User::factory()->create();
        $editor = $this->adminUser();

        $this->actingAs($creator)
            ->post(route('projects.store'), [
                'name' => 'Inventory portal',
                'assignees' => [$assignee->id],
                'assignees_present' => true,
            ])
            ->assertSessionHasNoErrors();

        $project = Project::query()->firstOrFail();
        $this->assertSame($creator->id, $project->created_by_user_id);
        Notification::assertSentTo($assignee, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === 'Project created');

        $this->actingAs($editor)
            ->put(route('projects.update', $project), [
                'name' => 'Inventory portal refresh',
                'description' => 'A refreshed workspace.',
                'assignees' => [$assignee->id],
                'assignees_present' => true,
            ])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($creator, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === 'Project updated');
        Notification::assertSentTo($assignee, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === 'Project updated');
        Notification::assertNotSentTo($editor, WorkspaceNotification::class);
    }

    public function test_booking_updates_notify_admins_and_the_new_assignee(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        Notification::fake();
        $actor = User::factory()->create();
        $actor->assignRole('admin');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $assignee = User::factory()->create();
        $assignee->assignRole('member');
        $customer = Customer::query()->create([
            'name' => 'Booking customer',
            'email' => 'booking-customer@example.test',
        ]);
        $booking = Booking::query()->create([
            'reference' => 'BK-NOTIFY123',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '0123456789',
            'service_id' => 'laptop-cleaning',
            'service_name' => 'Laptop cleaning',
            'starts_at' => now()->addDays(2),
            'duration_minutes' => 60,
            'status' => 'pending',
        ]);

        $this->actingAs($actor)
            ->put(route('bookings.update', $booking), [
                'status' => 'confirmed',
                'assigned_to' => $assignee->id,
            ])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($admin, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === 'Booking updated');
        Notification::assertSentTo($assignee, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === 'Booking assigned to you');
        Notification::assertNotSentTo($actor, WorkspaceNotification::class);
    }

    public function test_new_booking_notification_uses_beams_for_push_enabled_staff(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        config([
            'services.beams.enabled' => true,
            'services.beams.instance_id' => 'test-instance',
            'services.beams.secret_key' => 'test-secret-key-with-at-least-32-bytes',
        ]);
        Notification::fake();

        $admin = User::factory()->create(['email' => 'admin@omgcomputer.my']);
        $admin->assignRole('admin');
        $member = User::factory()->create(['email' => 'member@omgcomputer.my']);
        $member->assignRole('member');
        $date = Carbon::now('Asia/Kuala_Lumpur')->addDays(4);
        while ($date->isSunday()) {
            $date->addDay();
        }

        $this->post(route('bookings.store'), [
            'customer_name' => 'Booking Customer',
            'customer_email' => 'booking-customer@example.test',
            'customer_phone' => '+60112223333',
            'service_id' => 'basic-troubleshooting',
            'booking_date' => $date->toDateString(),
            'start_time' => '11:00',
        ])->assertRedirect()->assertSessionHasNoErrors();

        Notification::assertSentTo(
            $admin,
            WorkspaceNotification::class,
            fn (WorkspaceNotification $notification): bool => $notification->title === 'New booking received'
                && in_array(BeamsPushNotifier::class, $notification->via($admin), true),
        );
        Notification::assertSentTo(
            $member,
            WorkspaceNotification::class,
            fn (WorkspaceNotification $notification): bool => $notification->title === 'New booking received',
        );
    }

    public function test_ticket_creation_notifies_assignees_without_notifying_the_creator(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        Notification::fake();
        $actor = User::factory()->create();
        $actor->assignRole('admin');
        $assignee = User::factory()->create();
        $assignee->assignRole('member');
        $customer = Customer::query()->create([
            'name' => 'Ticket customer',
            'email' => 'ticket-customer@example.test',
        ]);

        $this->actingAs($actor)
            ->post(route('tickets.store'), [
                'customer_id' => $customer->id,
                'issue_description' => 'The laptop will not start.',
                'priority' => 'normal',
                'assignees' => [$assignee->id],
                'assignees_present' => true,
            ])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($assignee, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === 'Repair ticket assigned');
        Notification::assertNotSentTo($actor, WorkspaceNotification::class);
        $this->assertSame($actor->id, RepairTicket::query()->firstOrFail()->created_by_user_id);
    }

    public function test_rental_and_bill_expense_notifications_reach_other_staff_with_push_enabled(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        config([
            'services.beams.enabled' => true,
            'services.beams.instance_id' => 'test-instance',
            'services.beams.secret_key' => 'test-secret-key-with-at-least-32-bytes',
        ]);
        Notification::fake();
        $actor = User::factory()->create();
        $actor->assignRole('admin');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $member = User::factory()->create();
        $member->assignRole('member');

        foreach (['rental', 'bills'] as $category) {
            $this->actingAs($actor)
                ->post(route('expenses.store', $category), [
                    'name' => ucfirst($category).' expense',
                    'amount' => 1800,
                    'frequency' => 'monthly',
                    'due_date' => today()->addDays(5)->toDateString(),
                ])
                ->assertSessionHasNoErrors();

            $title = ucfirst($category).' added';
            Notification::assertSentTo($admin, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === $title);
            Notification::assertSentTo($member, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === $title);
        }

        Notification::assertNotSentTo($actor, WorkspaceNotification::class);
        $this->assertContains(
            BeamsPushNotifier::class,
            (new WorkspaceNotification('Rental added', 'Rental was added.', route('expenses.index', 'rental')))->via($member),
        );

        $this->actingAs($actor)
            ->post(route('expenses.store', 'services'), [
                'name' => 'Managed service',
                'amount' => 80,
                'frequency' => 'once',
            ])
            ->assertSessionHasNoErrors();
        Notification::assertNotSentTo($member, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === 'Services added');
    }

    public function test_project_events_notify_project_task_assignees(): void
    {
        Notification::fake();
        $actor = $this->adminUser();
        $assignee = User::factory()->create();
        $assignee->assignRole('member');
        $project = Project::query()->create(['name' => 'Student FYP']);
        $project->tasks()->create([
            'assigned_to' => $assignee->id,
            'title' => 'Prepare a progress review',
            'status' => 'backlog',
            'priority' => 'medium',
        ]);

        $this->actingAs($actor)
            ->post(route('events.store'), [
                'project_id' => $project->id,
                'title' => 'FYP progress review',
                'event_type' => 'progress_review',
                'starts_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($assignee, WorkspaceNotification::class, fn (WorkspaceNotification $notification): bool => $notification->title === 'Project event scheduled'
            && str_contains($notification->message, 'FYP progress review'));
        Notification::assertNotSentTo($actor, WorkspaceNotification::class);
    }

    public function test_general_calendar_events_notify_staff_via_push_and_email(): void
    {
        config([
            'services.beams.enabled' => true,
            'services.beams.instance_id' => 'test-instance',
            'services.beams.secret_key' => 'test-secret-key-with-at-least-32-bytes',
        ]);
        Notification::fake();
        $actor = $this->adminUser();
        $staff = User::factory()->create(['email' => 'staff@omgcomputer.my']);
        $staff->assignRole('member');
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($actor)
            ->post(route('events.store'), [
                'title' => 'Department planning',
                'event_type' => 'other',
                'starts_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('calendar'))
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($staff, WorkspaceNotification::class, function (WorkspaceNotification $notification) use ($staff): bool {
            $channels = $notification->via($staff);

            return $notification->title === 'Calendar event scheduled'
                && str_contains($notification->message, 'Department planning')
                && in_array(BeamsPushNotifier::class, $channels, true)
                && in_array('mail', $channels, true);
        });
        Notification::assertNotSentTo($actor, WorkspaceNotification::class);
        Notification::assertNotSentTo($customer, WorkspaceNotification::class);
    }

    public function test_users_can_read_and_clear_their_notifications(): void
    {
        $user = User::factory()->create();
        $project = Project::query()->create(['name' => 'Notification test project']);
        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => WorkspaceNotification::class,
            'data' => [
                'title' => 'Task assigned to you',
                'message' => 'A task needs your attention.',
                'url' => route('projects.show', $project),
            ],
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notifications')
            ->assertSee('meta name="csrf-token"', false)
            ->assertSee('id="unread-notifications-count"', false)
            ->assertSee('notification-indicator-number bg-primary rounded-pill', false)
            ->assertSee('aria-label="1 unread notifications"', false)
            ->assertSee('data-notification-read-all', false)
            ->assertSee('class="bi bi-bell"', false)
            ->assertSee('id="navbarNotificationsModal"', false)
            ->assertSee('id="navbar-notifications-unread-summary"', false)
            ->assertSee('notification-preview-modal', false)
            ->assertSee('Your Notifications')
            ->assertSee('notification-unread', false)
            ->assertSee('avatar-name rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center', false)
            ->assertSee('Task assigned to you');

        $this->get(route('notifications.read', $notification))
            ->assertRedirect(route('projects.show', $project));
        $this->assertNotNull($notification->fresh()->read_at);

        $unread = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => WorkspaceNotification::class,
            'data' => ['title' => 'Another update', 'message' => 'Details.'],
        ]);
        $this->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($unread->fresh()->read_at);

        $ajaxUnread = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => WorkspaceNotification::class,
            'data' => ['title' => 'AJAX update', 'message' => 'Details.'],
        ]);
        $this->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJson([
                'message' => 'All notifications marked as read.',
                'unread_count' => 0,
            ]);
        $this->assertNotNull($ajaxUnread->fresh()->read_at);
    }

    public function test_notification_indicator_dot_is_hidden_when_there_are_no_unread_notifications(): void
    {
        $user = User::factory()->create();
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => WorkspaceNotification::class,
            'data' => ['title' => 'Read update', 'message' => 'Already read.'],
            'read_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('id="navbarDropdownNotification"', false)
            ->assertDontSee('notification-indicator-primary', false)
            ->assertSee('class="notification-indicator-number bg-primary rounded-pill d-none"', false);
    }

    public function test_notifications_page_paginates_newest_notifications(): void
    {
        $user = User::factory()->create();
        $notifications = collect(range(1, 6))->map(function (int $number) use ($user): \Illuminate\Notifications\DatabaseNotification {
            $createdAt = now()->subMinutes($number);

            return $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => WorkspaceNotification::class,
                'data' => ['title' => 'Notification '.$number, 'message' => 'Test pagination.'],
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        });

        $firstPage = $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('aria-label="Notification pagination"', false)
            ->assertSee('aria-label="Go to page 2"', false)
            ->assertSee('Showing 1 to 5 of 6 notifications');

        $firstPageItems = $firstPage->getOriginalContent()->getData()['notifications'];
        $this->assertSame($notifications->first()->id, $firstPageItems->first()->id);
        $this->assertSame(5, $firstPageItems->perPage());

        $secondPage = $this->get(route('notifications.index', ['page' => 2]))->assertOk();
        $secondPageItems = $secondPage->getOriginalContent()->getData()['notifications'];
        $this->assertSame(2, $secondPageItems->currentPage());
        $this->assertSame($notifications->last()->id, $secondPageItems->first()->id);
    }

    public function test_users_cannot_read_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $notification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => WorkspaceNotification::class,
            'data' => ['title' => 'Private update', 'message' => 'Details.'],
        ]);

        $this->actingAs($otherUser)
            ->get(route('notifications.read', $notification))
            ->assertNotFound();
    }

    private function adminUser(): User
    {
        $this->seed(PlannerRoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}
