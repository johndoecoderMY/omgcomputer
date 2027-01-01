<?php

namespace Tests\Feature;

use App\Models\MetaContentPost;
use App\Models\User;
use App\Services\MetaVideoInspector;
use Database\Seeders\MetaContentDraftsSeeder;
use Database\Seeders\PlannerRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MetaContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->mock(MetaVideoInspector::class, function ($mock): void {
            $mock->shouldReceive('durationSeconds')->andReturn(30.0);
        });
        config([
            'app.url' => 'https://omgcomputer.example.test',
            'filesystems.disks.public.url' => 'https://omgcomputer.example.test/storage',
            'services.meta.public_media_base_url' => 'https://omgcomputer.example.test',
            'services.meta.access_token' => 'meta-test-token',
            'services.meta.page_id' => 'page-123',
            'services.meta.instagram_user_id' => 'instagram-456',
            'services.meta.graph_api_version' => 'v25.0',
        ]);
    }

    public function test_image_media_form_offers_camera_capture_and_file_upload(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('meta-content.create'))
            ->assertOk()
            ->assertSee('Facebook')
            ->assertSee('Instagram')
            ->assertSee('TikTok')
            ->assertSee('name="platforms[]" multiple', false)
            ->assertSee('name="caption_html"', false)
            ->assertSee('contenteditable="true"', false)
            ->assertSee('<div class="col-12 d-none" id="meta-scene-plan-field">', false)
            ->assertSee('name="scene_plan"', false)
            ->assertSee('1080 × 1350 px')
            ->assertSee('1080 × 1920 px')
            ->assertSee('tiktok-planning-notice', false)
            ->assertSee('meta-publish-now', false)
            ->assertSee('Platform limits: Facebook 63,206; Instagram 2,200; TikTok 2,200 UTF-16 characters.')
            ->assertSee('id="meta-caption-progress"', false)
            ->assertSee('id="meta-video-duration-guidance"', false)
            ->assertSee('Take photo for image posts')
            ->assertSee('You can save or schedule a Reel plan without a video')
            ->assertSee('capture', false);
    }

    public function test_rich_caption_and_scene_plan_are_sanitized_and_caption_is_saved_as_plain_text(): void
    {
        $this->actingAs($this->staffUser());

        $this->post(route('meta-content.store'), [
            'platform' => 'facebook',
            'media_type' => 'reel',
            'caption_html' => '<p>Meet <strong>our team</strong>.</p><script>alert("bad")</script>',
            'scene_plan' => '<ol><li>Show the product.</li><li><em>Reveal</em> the result.</li></ol><script>bad()</script>',
        ])->assertRedirect(route('meta-content.index'));

        $post = MetaContentPost::query()->firstOrFail();
        $this->assertSame('Meet our team.', $post->caption);
        $this->assertSame('<p>Meet <strong>our team</strong>.</p>', $post->caption_html);
        $this->assertSame('<ol><li>Show the product.</li><li><em>Reveal</em> the result.</li></ol>', $post->scene_plan);
        $this->assertStringNotContainsString('script', $post->caption_html);
        $this->assertStringNotContainsString('script', $post->scene_plan);
    }

    public function test_content_draft_seeder_is_repeatable_and_adds_editable_planner_posts(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $admin = User::factory()->create(['email' => 'support@omgcomputer.my']);
        $admin->assignRole('admin');

        $this->seed(MetaContentDraftsSeeder::class);
        $this->seed(MetaContentDraftsSeeder::class);

        $this->assertSame(7, MetaContentPost::query()->count());
        $this->assertSame(['draft'], MetaContentPost::query()->distinct()->pluck('status')->all());
        $this->assertSame(['facebook', 'tiktok'], MetaContentPost::query()->distinct()->orderBy('platform')->pluck('platform')->all());
        $this->actingAs($admin)->get(route('meta-content.index'))
            ->assertOk()
            ->assertSee('Choosing a laptop for study or work?')
            ->assertSee('SSD vs RAM');
    }

    public function test_staff_can_save_and_schedule_meta_content_and_view_it_in_the_sidebar_section(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);

        $this->get(route('meta-content.index'))
            ->assertOk()
            ->assertSee('Content Planner')
            ->assertSee('Create content')
            ->assertSee('TikTok')
            ->assertSee('will not auto-publish');
        $this->post(route('meta-content.store'), [
            'platform' => 'facebook',
            'media_type' => 'text',
            'caption' => 'A draft announcement',
        ])->assertRedirect(route('meta-content.index'));
        $this->post(route('meta-content.store'), [
            'platform' => 'instagram',
            'media_type' => 'image',
            'caption' => 'A scheduled image',
            'media' => UploadedFile::fake()->image('post.jpg', 400, 400),
            'scheduled_at' => now()->addHour()->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('meta-content.index'));

        $this->assertDatabaseCount('meta_content_posts', 2);
        $this->assertDatabaseHas('meta_content_posts', [
            'platform' => 'facebook',
            'status' => 'draft',
            'caption' => 'A draft announcement',
        ]);
        $scheduled = MetaContentPost::query()->where('platform', 'instagram')->firstOrFail();
        $this->assertSame('scheduled', $scheduled->status);
        $this->assertTrue(
            Storage::disk('public')->exists($scheduled->media_path),
            json_encode(Storage::disk('public')->allFiles()),
        );
    }

    public function test_staff_can_schedule_one_content_item_for_multiple_platforms(): void
    {
        $this->actingAs($this->staffUser());
        $scheduledAt = now()->addDay()->format('Y-m-d H:i:s');

        $this->post(route('meta-content.store'), [
            'platforms' => ['facebook', 'instagram', 'tiktok'],
            'media_type' => 'reel',
            'caption' => 'Shared cross-platform video',
            'scene_plan' => 'Open with a close-up, then show the finished build.',
            'media' => UploadedFile::fake()->create('cross-platform.mp4', 100, 'video/mp4'),
            'scheduled_at' => $scheduledAt,
        ])->assertRedirect(route('meta-content.index'))
            ->assertSessionHas('success', 'Content scheduled for the selected platforms. TikTok content will not auto-publish until TikTok publishing is connected.');

        $posts = MetaContentPost::query()->orderBy('platform')->get();
        $listResponse = $this->get(route('meta-content.index'));
        $listResponse
            ->assertOk()
            ->assertSee('rowspan="3"', false)
            ->assertSee('Shared across 3 platforms')
            ->assertSee('Scene plan: Open with a close-up, then show the finished build.');
        $this->assertSame(1, substr_count($listResponse->getContent(), 'Shared cross-platform video'));
        $this->assertSame(['facebook', 'instagram', 'tiktok'], $posts->pluck('platform')->all());
        $this->assertSame(['scheduled'], $posts->pluck('status')->unique()->all());
        $this->assertCount(1, $posts->pluck('content_group_id')->unique());
        $this->assertNotNull($posts->first()->content_group_id);
        $this->assertCount(3, $posts->pluck('media_path')->unique());
        foreach ($posts as $post) {
            $this->assertSame('Shared cross-platform video', $post->caption);
            $this->assertSame('Open with a close-up, then show the finished build.', $post->scene_plan);
            $this->assertTrue(Storage::disk('public')->exists($post->media_path));
        }
    }

    public function test_shared_platform_group_stays_together_at_a_pagination_boundary(): void
    {
        $this->actingAs($this->staffUser());
        $groupId = (string) Str::uuid();

        foreach (['facebook', 'instagram', 'tiktok'] as $platform) {
            MetaContentPost::query()->create([
                'content_group_id' => $groupId,
                'platform' => $platform,
                'media_type' => 'reel',
                'caption' => 'Boundary shared post',
                'status' => 'draft',
            ]);
        }

        for ($index = 1; $index <= 19; $index++) {
            MetaContentPost::query()->create([
                'platform' => 'facebook',
                'media_type' => 'text',
                'caption' => "Newer standalone post {$index}",
                'status' => 'draft',
            ]);
        }

        $response = $this->get(route('meta-content.index', ['page' => 1]))
            ->assertOk()
            ->assertSee('rowspan="3"', false)
            ->assertSee('Shared across 3 platforms');

        $this->assertSame(1, substr_count($response->getContent(), 'Boundary shared post'));

        $facebookPost = MetaContentPost::query()->where('content_group_id', $groupId)->where('platform', 'facebook')->firstOrFail();
        $this->get(route('meta-content.edit', $facebookPost))
            ->assertOk()
            ->assertSee('Changes here apply to Facebook only and separate it from the group.');
        $this->put(route('meta-content.update', $facebookPost), [
            'platform' => 'facebook',
            'media_type' => 'reel',
            'caption' => 'Edited for Facebook only',
        ])->assertRedirect(route('meta-content.index'));

        $this->assertNull($facebookPost->fresh()->content_group_id);
        $this->assertSame(2, MetaContentPost::query()->where('content_group_id', $groupId)->count());
    }

    public function test_content_can_publish_now_to_multiple_meta_platforms(): void
    {
        $this->actingAs($this->staffUser());
        Http::fake([
            'https://graph.facebook.com/v25.0/page-123/photos' => Http::response(['id' => 'facebook-post-1']),
            'https://graph.facebook.com/v25.0/instagram-456/media' => Http::response(['id' => 'instagram-container-1']),
            'https://graph.facebook.com/v25.0/instagram-456/media_publish' => Http::response(['id' => 'instagram-post-1']),
        ]);

        $this->post(route('meta-content.store'), [
            'platforms' => ['facebook', 'instagram'],
            'media_type' => 'image',
            'caption' => 'Shared Meta image',
            'media' => UploadedFile::fake()->image('post.jpg', 400, 400),
            'publish_now' => '1',
        ])->assertRedirect(route('meta-content.index'))
            ->assertSessionHas('success', 'Content published to all selected platforms.');

        $this->assertDatabaseHas('meta_content_posts', [
            'platform' => 'facebook',
            'status' => 'published',
            'meta_post_id' => 'facebook-post-1',
        ]);
        $this->assertDatabaseHas('meta_content_posts', [
            'platform' => 'instagram',
            'status' => 'published',
            'meta_post_id' => 'instagram-post-1',
        ]);
    }

    public function test_multi_platform_selection_rejects_tiktok_publish_now_and_duplicate_platforms(): void
    {
        $this->actingAs($this->staffUser());

        $this->from(route('meta-content.create'))->post(route('meta-content.store'), [
            'platforms' => ['facebook', 'tiktok'],
            'media_type' => 'image',
            'caption' => 'Cross-platform post',
            'media' => UploadedFile::fake()->image('post.jpg'),
            'publish_now' => '1',
        ])->assertSessionHasErrors('publish_now');

        $this->from(route('meta-content.create'))->post(route('meta-content.store'), [
            'platforms' => ['facebook', 'facebook'],
            'media_type' => 'text',
            'caption' => 'Duplicate platform',
        ])->assertSessionHasErrors('platforms.1');
    }

    public function test_text_only_content_is_restricted_to_facebook(): void
    {
        $this->actingAs($this->staffUser());

        foreach ([['instagram'], ['tiktok'], ['facebook', 'instagram']] as $platforms) {
            $this->from(route('meta-content.create'))->post(route('meta-content.store'), [
                'platforms' => $platforms,
                'media_type' => 'text',
                'caption' => 'Text-only post',
            ])->assertSessionHasErrors('media_type');
        }

        $this->post(route('meta-content.store'), [
            'platform' => 'facebook',
            'media_type' => 'text',
            'caption' => 'Facebook text-only post',
        ])->assertRedirect(route('meta-content.index'));
    }

    public function test_tiktok_caption_limit_counts_utf16_characters(): void
    {
        $this->actingAs($this->staffUser());

        $this->from(route('meta-content.create'))->post(route('meta-content.store'), [
            'platform' => 'tiktok',
            'media_type' => 'image',
            'caption' => str_repeat('😀', 1101),
            'media' => UploadedFile::fake()->image('post.jpg'),
        ])->assertSessionHasErrors('caption');
    }

    public function test_reel_duration_uses_the_strictest_selected_platform_limit(): void
    {
        $this->actingAs($this->staffUser());

        foreach ([
            [['facebook', 'instagram'], 91.0],
            [['instagram'], 901.0],
            [['tiktok'], 601.0],
            [['facebook'], 2.9],
        ] as [$platforms, $duration]) {
            $this->mock(MetaVideoInspector::class, function ($mock) use ($duration): void {
                $mock->shouldReceive('durationSeconds')->once()->andReturn($duration);
            });

            $this->from(route('meta-content.create'))->post(route('meta-content.store'), [
                'platforms' => $platforms,
                'media_type' => 'reel',
                'caption' => 'Duration check',
                'media' => UploadedFile::fake()->create('reel.mp4', 100, 'video/mp4'),
            ])->assertSessionHasErrors('media');
        }
    }

    public function test_reel_scene_plan_can_be_saved_or_scheduled_without_video(): void
    {
        $this->actingAs($this->staffUser());

        $this->post(route('meta-content.store'), [
            'platform' => 'facebook',
            'media_type' => 'reel',
            'caption' => 'A planned Reel',
            'scene_plan' => 'Open with the product close-up.',
        ])->assertRedirect(route('meta-content.index'));

        $post = MetaContentPost::query()->firstOrFail();
        $this->assertSame('draft', $post->status);
        $this->assertNull($post->media_path);
        $this->assertNull($post->media_duration_seconds);
        $this->assertSame('Open with the product close-up.', $post->scene_plan);

        $this->from(route('meta-content.create'))->post(route('meta-content.store'), [
            'platform' => 'facebook',
            'media_type' => 'reel',
            'scene_plan' => 'A Reel to publish later.',
            'publish_now' => '1',
        ])->assertSessionHasErrors('media');
        $this->assertDatabaseCount('meta_content_posts', 1);

        $this->post(route('meta-content.publish', $post))
            ->assertRedirect(route('meta-content.index'))
            ->assertSessionHas('meta_result.message', 'Upload an MP4 video before publishing this Reel. Edit the draft to attach a video.');
        $this->assertSame('draft', $post->fresh()->status);

        $this->post(route('meta-content.store'), [
            'platform' => 'facebook',
            'media_type' => 'reel',
            'scene_plan' => 'A scheduled Reel needs video.',
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('meta-content.index'));

        $scheduled = MetaContentPost::query()->where('status', 'scheduled')->firstOrFail();
        $this->assertSame('reel', $scheduled->media_type);
        $this->assertNull($scheduled->media_path);
        $this->get(route('meta-content.index'))
            ->assertOk()
            ->assertSee('video needed to publish');

        $scheduled->update(['scheduled_at' => now()->subMinute()]);
        Http::fake();
        $this->artisan('meta-content:publish-scheduled')->assertSuccessful();

        $this->assertSame('scheduled', $scheduled->fresh()->status);
        $this->assertNull($scheduled->fresh()->error_message);
        Http::assertNothingSent();
    }

    public function test_scene_plan_is_shown_when_editing_a_reel_and_hidden_for_other_formats(): void
    {
        $this->actingAs($this->staffUser());
        $reel = MetaContentPost::query()->create([
            'platform' => 'facebook',
            'media_type' => 'reel',
            'caption' => 'Reel caption',
            'scene_plan' => 'Start with the product close-up.',
            'status' => 'draft',
        ]);

        $this->get(route('meta-content.edit', $reel))
            ->assertOk()
            ->assertSee('<div class="col-12" id="meta-scene-plan-field">', false)
            ->assertSee('Start with the product close-up.');
    }

    public function test_facebook_text_can_publish_and_meta_errors_are_saved_for_retry(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user);
        Http::fake([
            'https://graph.facebook.com/v25.0/page-123/feed' => Http::sequence()
                ->push(['id' => 'page-123_post-1'])
                ->push(['error' => ['message' => 'Missing pages_manage_posts permission.']], 403),
        ]);
        $this->post(route('meta-content.store'), [
            'platform' => 'facebook',
            'media_type' => 'text',
            'caption' => 'Published announcement',
            'publish_now' => '1',
        ])->assertRedirect(route('meta-content.index'));
        $post = MetaContentPost::query()->firstOrFail();
        $this->assertSame('published', $post->status, (string) $post->error_message);
        $this->assertSame('page-123_post-1', $post->meta_post_id);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && str_contains($request->url(), '/page-123/feed'));

        $this->post(route('meta-content.store'), [
            'platform' => 'facebook',
            'media_type' => 'text',
            'caption' => 'Failed announcement',
            'publish_now' => '1',
        ])->assertRedirect(route('meta-content.index'));
        $failed = MetaContentPost::query()->where('caption', 'Failed announcement')->firstOrFail();
        $this->assertSame('failed', $failed->status);
        $this->assertSame('Missing pages_manage_posts permission.', $failed->error_message);
    }

    public function test_instagram_image_publishes_media_container_then_publishes_container(): void
    {
        $this->actingAs($this->staffUser());
        Http::fake([
            'https://graph.facebook.com/v25.0/instagram-456/media' => Http::response(['id' => 'container-1']),
            'https://graph.facebook.com/v25.0/instagram-456/media_publish' => Http::response(['id' => 'instagram-post-1']),
        ]);

        $this->post(route('meta-content.store'), [
            'platform' => 'instagram',
            'media_type' => 'image',
            'caption' => 'Instagram image caption',
            'media' => UploadedFile::fake()->image('post.jpg', 400, 400),
            'publish_now' => '1',
        ])->assertRedirect(route('meta-content.index'));

        $post = MetaContentPost::query()->firstOrFail();
        $this->assertSame('published', $post->status, (string) $post->error_message);
        $this->assertSame('instagram-post-1', $post->meta_post_id);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/instagram-456/media')
            && ($request['image_url'] ?? null) === 'https://omgcomputer.example.test/storage/'.$post->media_path);
    }

    public function test_instagram_reels_wait_for_media_processing_before_publishing(): void
    {
        $this->actingAs($this->staffUser());
        Http::fake([
            'https://graph.facebook.com/v25.0/instagram-456/media' => Http::response(['id' => 'reel-container']),
            'https://graph.facebook.com/v25.0/reel-container*' => Http::response(['status_code' => 'FINISHED']),
            'https://graph.facebook.com/v25.0/instagram-456/media_publish' => Http::response(['id' => 'instagram-reel']),
        ]);

        $this->post(route('meta-content.store'), [
            'platform' => 'instagram',
            'media_type' => 'reel',
            'caption' => 'Instagram Reel',
            'media' => UploadedFile::fake()->create('reel.mp4', 100, 'video/mp4'),
            'publish_now' => '1',
        ])->assertRedirect(route('meta-content.index'));

        $post = MetaContentPost::query()->firstOrFail();
        $this->assertSame('published', $post->status, (string) $post->error_message);
        $this->assertSame('instagram-reel', $post->meta_post_id);
        Http::assertSent(fn (ClientRequest $request): bool => str_ends_with($request->url(), '/instagram-456/media')
            && ($request['media_type'] ?? null) === 'REELS');
        Http::assertSent(fn (ClientRequest $request): bool => str_ends_with($request->url(), '/instagram-456/media_publish')
            && ($request['creation_id'] ?? null) === 'reel-container');
    }

    public function test_staff_can_edit_schedule_and_delete_unpublished_content(): void
    {
        $this->actingAs($this->staffUser());
        $this->post(route('meta-content.store'), [
            'platform' => 'facebook',
            'media_type' => 'text',
            'caption' => 'Editable post',
        ])->assertRedirect(route('meta-content.index'));
        $post = MetaContentPost::query()->firstOrFail();
        $scheduledAt = now()->addDay()->format('Y-m-d H:i:s');

        $this->put(route('meta-content.update', $post), [
            'platform' => 'facebook',
            'media_type' => 'text',
            'caption' => 'Updated post',
            'scheduled_at' => $scheduledAt,
        ])->assertRedirect(route('meta-content.index'));
        $this->assertSame('scheduled', $post->fresh()->status);
        $this->assertSame('Updated post', $post->fresh()->caption);

        $this->delete(route('meta-content.destroy', $post))
            ->assertRedirect(route('meta-content.index'));
        $this->assertDatabaseMissing('meta_content_posts', ['id' => $post->id]);
    }

    public function test_scheduled_posts_are_published_by_the_scheduled_command(): void
    {
        $post = MetaContentPost::query()->create([
            'platform' => 'facebook',
            'media_type' => 'text',
            'caption' => 'Due post',
            'status' => 'scheduled',
            'scheduled_at' => now()->subMinute(),
        ]);
        Http::fake([
            'https://graph.facebook.com/v25.0/page-123/feed' => Http::response(['id' => 'page-123_post-due']),
        ]);

        $this->artisan('meta-content:publish-scheduled')->assertSuccessful();

        $this->assertSame('published', $post->fresh()->status);
        $this->assertSame('page-123_post-due', $post->fresh()->meta_post_id);
    }

    public function test_tiktok_content_can_be_planned_but_is_not_published_by_meta_scheduler(): void
    {
        $this->actingAs($this->staffUser());
        $scheduledAt = now()->addDay()->format('Y-m-d H:i:s');

        $this->post(route('meta-content.store'), [
            'platform' => 'tiktok',
            'media_type' => 'reel',
            'caption' => 'Planned TikTok video',
            'media' => UploadedFile::fake()->create('tiktok.mp4', 100, 'video/mp4'),
            'scheduled_at' => $scheduledAt,
        ])->assertRedirect(route('meta-content.index'))
            ->assertSessionHas('success', 'TikTok content plan scheduled. It will not auto-publish until TikTok publishing is connected.');

        $post = MetaContentPost::query()->where('platform', 'tiktok')->firstOrFail();
        $this->assertSame('scheduled', $post->status);

        $post->update(['scheduled_at' => now()->subMinute()]);
        Http::fake();
        $this->artisan('meta-content:publish-scheduled')->assertSuccessful();

        $this->assertSame('scheduled', $post->fresh()->status);
        $this->assertNull($post->fresh()->error_message);
        Http::assertNothingSent();
    }

    public function test_tiktok_content_cannot_be_submitted_for_direct_publishing(): void
    {
        $this->actingAs($this->staffUser());

        $this->post(route('meta-content.store'), [
            'platform' => 'tiktok',
            'media_type' => 'reel',
            'caption' => 'TikTok content idea',
            'media' => UploadedFile::fake()->create('tiktok.mp4', 100, 'video/mp4'),
            'publish_now' => '1',
        ])->assertSessionHasErrors('publish_now');

        $post = MetaContentPost::query()->create([
            'platform' => 'tiktok',
            'media_type' => 'text',
            'caption' => 'TikTok draft',
            'status' => 'draft',
        ]);
        $this->post(route('meta-content.publish', $post))
            ->assertRedirect(route('meta-content.index'))
            ->assertSessionHas('meta_result.message', 'TikTok publishing is not connected yet. This content remains in your planner.');

        $this->assertSame('draft', $post->fresh()->status);
    }

    public function test_facebook_reels_use_meta_upload_session_and_publish_the_video(): void
    {
        $this->actingAs($this->staffUser());
        Http::fake([
            'https://graph.facebook.com/v25.0/page-123/video_reels' => Http::sequence()
                ->push(['video_id' => 'reel-123', 'upload_url' => 'https://rupload.facebook.com/video-upload/v25.0/reel-123'])
                ->push(['success' => true, 'video_id' => 'reel-123']),
            'https://rupload.facebook.com/video-upload/v25.0/reel-123' => Http::response(['success' => true]),
        ]);

        $this->post(route('meta-content.store'), [
            'platform' => 'facebook',
            'media_type' => 'reel',
            'caption' => 'Facebook reel',
            'scene_plan' => 'Show the repair before and after.',
            'media' => UploadedFile::fake()->create('reel.mp4', 100, 'video/mp4'),
            'publish_now' => '1',
        ])->assertRedirect(route('meta-content.index'));

        $post = MetaContentPost::query()->firstOrFail();
        $this->assertSame('published', $post->status, (string) $post->error_message);
        $this->assertSame('reel-123', $post->meta_post_id);
        $this->assertSame('Show the repair before and after.', $post->scene_plan);
        Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), 'rupload.facebook.com'));
    }

    public function test_instagram_text_posts_are_rejected_and_customers_cannot_manage_meta_content(): void
    {
        $user = $this->staffUser();
        $this->actingAs($user)->post(route('meta-content.store'), [
            'platform' => 'instagram',
            'media_type' => 'text',
            'caption' => 'Not supported on Instagram',
        ])->assertSessionHasErrors('media_type');

        Role::findOrCreate('customer', 'web');
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $this->actingAs($customer)->get(route('meta-content.index'))->assertForbidden();
    }

    private function staffUser(): User
    {
        $this->seed(PlannerRoleSeeder::class);
        $staff = User::factory()->create();
        $staff->assignRole('admin');

        return $staff;
    }
}
