<?php

namespace App\Http\Controllers;

use App\Models\MetaContentPost;
use App\Services\MetaContentPublisher;
use App\Services\MetaVideoInspector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class MetaContentController extends Controller
{
    private const CAPTION_LIMITS = [
        'facebook' => 63206,
        'instagram' => 2200,
        'tiktok' => 2200,
    ];

    private const REEL_DURATION_LIMITS = [
        'facebook' => 90,
        'instagram' => 900,
        'tiktok' => 600,
    ];

    private const MIN_REEL_DURATION_LIMITS = [
        'facebook' => 3,
        'instagram' => 3,
        'tiktok' => 0,
    ];

    public function index(): View
    {
        $mediaBaseUrl = config('services.meta.public_media_base_url') ?: config('app.url');
        $mediaScheme = is_string($mediaBaseUrl) ? parse_url($mediaBaseUrl, PHP_URL_SCHEME) : null;
        $mediaHost = is_string($mediaBaseUrl) ? parse_url($mediaBaseUrl, PHP_URL_HOST) : null;
        $localMediaHost = in_array($mediaHost, ['localhost', '127.0.0.1', '::1'], true);
        $publicMediaUrl = filter_var($mediaBaseUrl, FILTER_VALIDATE_URL)
            && (app()->environment(['local', 'testing']) || ($mediaScheme === 'https' && ! $localMediaHost));

        return view('meta-content.index', [
            'posts' => MetaContentPost::query()->with('creator')->latest()->paginate(20),
            'configured' => [
                'page_access_token' => filled(config('services.meta.page_access_token'))
                    || filled(config('services.meta.access_token')),
                'instagram_access_token' => filled(config('services.meta.instagram_access_token'))
                    || filled(config('services.meta.access_token')),
                'page_id' => filled(config('services.meta.page_id')),
                'instagram_user_id' => filled(config('services.meta.instagram_user_id')),
                'public_media_url' => $publicMediaUrl,
            ],
        ]);
    }

    public function create(): View
    {
        return view('meta-content.create');
    }

    public function store(
        Request $request,
        MetaContentPublisher $publisher,
        MetaVideoInspector $videoInspector,
    ): RedirectResponse {
        $data = $this->validatedData($request, $videoInspector);
        $platforms = $data['platforms'];
        $posts = [];

        foreach ($platforms as $platform) {
            $mediaPath = ($data['media'] ?? null)?->store('meta-content/'.$platform, 'public');
            $posts[] = MetaContentPost::query()->create([
                'created_by' => $request->user()->id,
                'platform' => $platform,
                'media_type' => $data['media_type'],
                'caption' => $data['caption'] ?? null,
                'scene_plan' => $data['scene_plan'] ?? null,
                'media_path' => $mediaPath,
                'media_duration_seconds' => $data['media_duration_seconds'],
                'scheduled_at' => $data['scheduled_at'] ?? null,
                'status' => isset($data['publish_now']) ? 'draft' : (isset($data['scheduled_at']) ? 'scheduled' : 'draft'),
            ]);
        }

        if (isset($data['publish_now'])) {
            $failures = [];
            foreach ($posts as $post) {
                $error = $this->publishSavedPost($post, $publisher);
                if ($error !== null) {
                    $failures[] = $post->platform.': '.$error;
                }
            }

            if ($failures !== []) {
                return redirect()->route('meta-content.index')->with('meta_result', [
                    'success' => false,
                    'message' => 'Some selected posts could not be published: '.implode(' ', $failures),
                ]);
            }

            return redirect()->route('meta-content.index')
                ->with('success', count($posts) === 1
                    ? 'Content published to Meta.'
                    : 'Content published to all selected platforms.');
        }

        return redirect()->route('meta-content.index')
            ->with('success', $this->savedMessageForPlatforms($posts));
    }

    public function edit(MetaContentPost $metaContentPost): View
    {
        abort_if(! in_array($metaContentPost->status, ['draft', 'scheduled', 'failed'], true), 404);

        return view('meta-content.edit', ['post' => $metaContentPost]);
    }

    public function update(
        Request $request,
        MetaContentPost $metaContentPost,
        MetaVideoInspector $videoInspector,
    ): RedirectResponse {
        abort_if(! in_array($metaContentPost->status, ['draft', 'scheduled', 'failed'], true), 404);
        $data = $this->validatedData($request, $videoInspector, $metaContentPost);
        $mediaPath = $metaContentPost->media_path;
        if (isset($data['media'])) {
            $mediaPath = $data['media']->store('meta-content', 'public');
            if ($metaContentPost->media_path) {
                Storage::disk('public')->delete($metaContentPost->media_path);
            }
        }
        $metaContentPost->update([
            'platform' => $data['platform'],
            'media_type' => $data['media_type'],
            'caption' => $data['caption'] ?? null,
            'scene_plan' => $data['scene_plan'] ?? null,
            'media_path' => $mediaPath,
            'media_duration_seconds' => $data['media_duration_seconds'],
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'status' => isset($data['scheduled_at']) ? 'scheduled' : 'draft',
            'error_message' => null,
        ]);

        return redirect()->route('meta-content.index')->with('success', $this->savedMessage($metaContentPost));
    }

    public function publish(MetaContentPost $metaContentPost, MetaContentPublisher $publisher): RedirectResponse
    {
        abort_if(! in_array($metaContentPost->status, ['draft', 'failed'], true), 404);
        if ($metaContentPost->platform === 'tiktok') {
            return redirect()->route('meta-content.index')
                ->with('meta_result', [
                    'success' => false,
                    'message' => 'TikTok publishing is not connected yet. This content remains in your planner.',
                ]);
        }
        if ($metaContentPost->media_type === 'reel'
            && (! $metaContentPost->media_path || ! Storage::disk('public')->exists($metaContentPost->media_path))) {
            return redirect()->route('meta-content.index')
                ->with('meta_result', [
                    'success' => false,
                    'message' => 'Upload an MP4 video before publishing this Reel. Edit the draft to attach a video.',
                ]);
        }

        return $this->publishPost($metaContentPost, $publisher);
    }

    public function destroy(MetaContentPost $metaContentPost): RedirectResponse
    {
        abort_if($metaContentPost->status === 'published', 404);
        if ($metaContentPost->media_path) {
            Storage::disk('public')->delete($metaContentPost->media_path);
        }
        $metaContentPost->delete();

        return redirect()->route('meta-content.index')->with('success', 'Meta content deleted.');
    }

    private function publishPost(MetaContentPost $post, MetaContentPublisher $publisher): RedirectResponse
    {
        $error = $this->publishSavedPost($post, $publisher);
        if ($error !== null) {
            return redirect()->route('meta-content.index')->with('meta_result', [
                'success' => false,
                'message' => $error,
            ]);
        }

        return redirect()->route('meta-content.index')->with('success', 'Content published to Meta.');
    }

    private function publishSavedPost(MetaContentPost $post, MetaContentPublisher $publisher): ?string
    {
        try {
            $metaId = $publisher->publish($post);
        } catch (RuntimeException $exception) {
            $post->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'scheduled_at' => null,
            ]);

            return $exception->getMessage();
        }

        $post->update([
            'status' => 'published',
            'published_at' => now(),
            'meta_post_id' => $metaId,
            'error_message' => null,
            'scheduled_at' => null,
        ]);

        return null;
    }

    /**
     * @param  list<MetaContentPost>  $posts
     */
    private function savedMessageForPlatforms(array $posts): string
    {
        if (count($posts) === 1) {
            return $this->savedMessage($posts[0]);
        }

        $scheduled = $posts[0]->status === 'scheduled';
        $message = $scheduled ? 'Content scheduled for the selected platforms.' : 'Content saved for the selected platforms.';
        if (collect($posts)->contains(fn (MetaContentPost $post): bool => $post->platform === 'tiktok')) {
            $message .= ' TikTok content will not auto-publish until TikTok publishing is connected.';
        }

        return $message;
    }

    private function savedMessage(MetaContentPost $post): string
    {
        if ($post->platform === 'tiktok') {
            return $post->status === 'scheduled'
                ? 'TikTok content plan scheduled. It will not auto-publish until TikTok publishing is connected.'
                : 'TikTok content plan saved as a draft.';
        }

        return $post->status === 'scheduled' ? 'Meta content scheduled.' : 'Meta content saved as a draft.';
    }

    private function validatedData(
        Request $request,
        MetaVideoInspector $videoInspector,
        ?MetaContentPost $post = null,
    ): array {
        $data = $request->validate([
            ...($post
                ? ['platform' => ['required', Rule::in(['facebook', 'instagram', 'tiktok'])]]
                : [
                    'platform' => ['required_without:platforms', Rule::in(['facebook', 'instagram', 'tiktok'])],
                    'platforms' => ['required_without:platform', 'array', 'min:1'],
                    'platforms.*' => ['required', 'string', 'distinct', Rule::in(['facebook', 'instagram', 'tiktok'])],
                ]),
            'media_type' => ['required', Rule::in(['text', 'image', 'reel'])],
            'caption' => ['nullable', 'string', 'max:63206'],
            'scene_plan' => ['nullable', 'string', 'max:10000'],
            'media' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp,video/mp4', 'max:102400'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
            'publish_now' => ['sometimes', 'accepted'],
        ]);
        $platforms = $post ? [$data['platform']] : ($data['platforms'] ?? [$data['platform']]);
        $existingMediaExists = filled($post?->media_path)
            && Storage::disk('public')->exists($post->media_path);
        $existingMime = $existingMediaExists
            ? Storage::disk('public')->mimeType($post->media_path)
            : null;
        $mediaMime = isset($data['media']) ? $data['media']->getMimeType() : $existingMime;
        $hasExistingMedia = $existingMediaExists && ! isset($data['media']);
        if ($data['media_type'] === 'text' && array_diff($platforms, ['facebook']) !== []) {
            throw ValidationException::withMessages(['media_type' => 'Text-only posts are available for Facebook only.']);
        }
        $captionLimit = min(array_map(
            fn (string $platform): int => self::CAPTION_LIMITS[$platform],
            $platforms,
        ));
        $captionLength = in_array('tiktok', $platforms, true)
            ? intdiv(strlen(mb_convert_encoding($data['caption'] ?? '', 'UTF-16LE', 'UTF-8')), 2)
            : mb_strlen($data['caption'] ?? '');
        if ($captionLength > $captionLimit) {
            $limitingPlatforms = array_filter(
                $platforms,
                fn (string $platform): bool => self::CAPTION_LIMITS[$platform] === $captionLimit,
            );
            $platformNames = collect($limitingPlatforms)
                ->map(fn (string $platform): string => ucfirst($platform))
                ->join(' and ');
            throw ValidationException::withMessages([
                'caption' => "Captions for {$platformNames} cannot exceed ".number_format($captionLimit).' characters.',
            ]);
        }
        if ($data['media_type'] === 'reel'
            && ! isset($data['media'])
            && ! $hasExistingMedia
            && (isset($data['scheduled_at']) || isset($data['publish_now']))) {
            throw ValidationException::withMessages([
                'media' => 'Upload an MP4 video before scheduling or publishing this Reel. You can save it as a draft without a video.',
            ]);
        }
        if ($data['media_type'] === 'image' && (! isset($data['media']) && ! $hasExistingMedia)) {
            throw ValidationException::withMessages(['media' => 'Upload an image for this post.']);
        }
        if (isset($data['media']) && $data['media_type'] === 'image'
            && ! str_starts_with((string) $data['media']->getMimeType(), 'image/')) {
            throw ValidationException::withMessages(['media' => 'Choose an image file when the media type is image.']);
        }
        if (isset($data['media']) && $data['media_type'] === 'reel'
            && $mediaMime !== 'video/mp4') {
            throw ValidationException::withMessages(['media' => 'Reels must be MP4 videos.']);
        }
        $mediaDurationSeconds = null;
        if ($data['media_type'] === 'reel') {
            if (isset($data['media'])) {
                $mediaPath = $data['media']->getRealPath();
                if (! is_string($mediaPath)) {
                    throw ValidationException::withMessages(['media' => 'The uploaded video could not be checked. Please upload it again.']);
                }
                try {
                    $mediaDurationSeconds = $videoInspector->durationSeconds($mediaPath);
                } catch (RuntimeException $exception) {
                    throw ValidationException::withMessages(['media' => $exception->getMessage()]);
                }
            } elseif ($post?->media_duration_seconds !== null) {
                $mediaDurationSeconds = $post->media_duration_seconds;
            } elseif ($existingMediaExists) {
                $existingMediaPath = Storage::disk('public')->path($post->media_path);
                if (! is_file($existingMediaPath)) {
                    throw ValidationException::withMessages(['media' => 'Upload the Reel again so its duration can be checked.']);
                }
                try {
                    $mediaDurationSeconds = $videoInspector->durationSeconds($existingMediaPath);
                } catch (RuntimeException $exception) {
                    throw ValidationException::withMessages(['media' => $exception->getMessage()]);
                }
            }

            $minDurationSeconds = max(array_map(
                fn (string $platform): int => self::MIN_REEL_DURATION_LIMITS[$platform],
                $platforms,
            ));
            if ($mediaDurationSeconds !== null && $mediaDurationSeconds < $minDurationSeconds) {
                $minimumPlatforms = array_filter(
                    $platforms,
                    fn (string $platform): bool => self::MIN_REEL_DURATION_LIMITS[$platform] === $minDurationSeconds
                        && $minDurationSeconds > 0,
                );
                $platformNames = collect($minimumPlatforms)
                    ->map(fn (string $platform): string => ucfirst($platform))
                    ->join(' and ');
                throw ValidationException::withMessages([
                    'media' => "Reels for {$platformNames} must be at least {$minDurationSeconds} seconds long.",
                ]);
            }
            $maxDurationSeconds = min(array_map(
                fn (string $platform): int => self::REEL_DURATION_LIMITS[$platform],
                $platforms,
            ));
            if ($mediaDurationSeconds !== null && $mediaDurationSeconds > $maxDurationSeconds) {
                $limitingPlatforms = array_filter(
                    $platforms,
                    fn (string $platform): bool => self::REEL_DURATION_LIMITS[$platform] === $maxDurationSeconds,
                );
                $platformNames = collect($limitingPlatforms)
                    ->map(fn (string $platform): string => ucfirst($platform))
                    ->join(' and ');
                throw ValidationException::withMessages([
                    'media' => "Reels for {$platformNames} cannot exceed {$maxDurationSeconds} seconds.",
                ]);
            }
        }
        if (in_array('instagram', $platforms, true) && $data['media_type'] === 'image'
            && $mediaMime !== null && $mediaMime !== 'image/jpeg') {
            throw ValidationException::withMessages(['media' => 'Instagram image posts require a JPEG image.']);
        }
        if ($data['media_type'] === 'image' && $mediaMime !== null
            && ! str_starts_with($mediaMime, 'image/')) {
            throw ValidationException::withMessages(['media' => 'Choose an image file when the media type is image.']);
        }
        if (isset($data['scheduled_at'], $data['publish_now'])) {
            throw ValidationException::withMessages(['scheduled_at' => 'Choose either publish now or schedule this content.']);
        }
        if (in_array('tiktok', $platforms, true) && isset($data['publish_now'])) {
            throw ValidationException::withMessages(['publish_now' => 'TikTok publishing is not connected yet. Save this as a draft or planned post instead.']);
        }

        $data['platforms'] = $platforms;
        $data['media_duration_seconds'] = $mediaDurationSeconds;

        return $data;
    }
}
