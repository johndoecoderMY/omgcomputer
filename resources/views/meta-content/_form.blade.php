<form class="card p-2" method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($method === 'PUT')
        @method('PUT')
    @endif
    <div class="card-body row g-3">
        @if ($errors->any())
            <div class="col-12 alert alert-danger mb-0" role="alert">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif
        <div class="col-md-6">
            <label class="form-label" for="meta-platform">{{ $post ? 'Platform' : 'Platforms' }}</label>
            @if ($post)
                <select class="form-select" id="meta-platform" name="platform" required>
                    <option value="facebook" @selected(old('platform', $post->platform) === 'facebook')>Facebook</option>
                    <option value="instagram" @selected(old('platform', $post->platform) === 'instagram')>Instagram</option>
                    <option value="tiktok" @selected(old('platform', $post->platform) === 'tiktok')>TikTok</option>
                </select>
            @else
                @php($selectedPlatforms = old('platforms', ['facebook']))
                @php($selectedPlatforms = is_array($selectedPlatforms) ? $selectedPlatforms : [])
                <select class="form-select js-platform-search" id="meta-platform" name="platforms[]" multiple required
                    data-placeholder="Search and select one or more platforms">
                    <option value="facebook" @selected(in_array('facebook', $selectedPlatforms, true))>Facebook</option>
                    <option value="instagram" @selected(in_array('instagram', $selectedPlatforms, true))>Instagram</option>
                    <option value="tiktok" @selected(in_array('tiktok', $selectedPlatforms, true))>TikTok</option>
                </select>
                <div class="form-text">The same caption, scene plan, and media will be saved as a separate post for each selected platform.</div>
            @endif
            @error('platforms')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            @error('platforms.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="meta-media-type">Post format</label>
            <select class="form-select" id="meta-media-type" name="media_type" required>
                <option value="text" @selected(old('media_type', $post?->media_type ?? 'text') === 'text')>Text post (Facebook only)</option>
                <option value="image" @selected(old('media_type', $post?->media_type) === 'image')>Image post</option>
                <option value="reel" @selected(old('media_type', $post?->media_type) === 'reel')>Reel (MP4)</option>
            </select>
            @error('media_type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="meta-caption">Caption or post text</label>
            <textarea class="form-control" id="meta-caption" name="caption" rows="5">{{ old('caption', $post?->caption) }}</textarea>
            <div class="form-text" id="meta-caption-counter" aria-live="polite">
                Platform limits are characters, not words: Facebook 63,206; Instagram 2,200; TikTok 2,200 UTF-16 characters.
            </div>
            <div class="form-text">Text-only posts are available for Facebook only.</div>
            @error('caption')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div @class(['col-12', 'd-none' => old('media_type', $post?->media_type ?? 'text') !== 'reel']) id="meta-scene-plan-field">
            <label class="form-label" for="meta-scene-plan">Reel scene plan</label>
            <textarea class="form-control" id="meta-scene-plan" name="scene_plan" rows="5" maxlength="10000"
                placeholder="Plan each scene, shot, on-screen text, or voice-over.">{{ old('scene_plan', $post?->scene_plan) }}</textarea>
            <div class="form-text">Add shot-by-shot planning notes for Reels, separate from the caption. Leave blank for text or image posts. These notes are saved with the content plan and are not published.</div>
            @error('scene_plan')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="meta-media">Image or video</label>
            <x-image-upload-input id="meta-media" name="media" :multiple="false" :required="false" accept="image/jpeg,image/png,image/webp,video/mp4" camera-label="Take photo for image posts" camera-media-type-id="meta-media-type" camera-media-type-value="image" />
            <div class="form-text">Choose an image, or an MP4 for a Reel. You can save or schedule a Reel plan without a video; it will stay in the planner until you attach the video. Attach an MP4 before publishing. Use the camera for image posts. Images: JPEG, PNG, or WebP (Instagram requires JPEG). Maximum upload size: 100 MB.</div>
            <div id="meta-video-duration-guidance" @class(['form-text', 'd-none' => old('media_type', $post?->media_type ?? 'text') !== 'reel']) aria-live="polite">
                Reels must be 3–90 seconds for Facebook and 3 seconds–15 minutes for Instagram. TikTok videos can be up to 10 minutes, though creator accounts may have shorter limits. Duration is checked automatically; FFprobe is required on the server.
            </div>
            <span class="d-none" id="meta-existing-video-duration" data-duration="{{ $post?->media_duration_seconds }}"
                data-has-media="{{ $post?->media_path ? '1' : '0' }}"></span>
            <div class="alert alert-light border mt-2 mb-0" id="meta-media-recommendations" role="note">
                <strong>Recommended dimensions:</strong>
                <span data-image-recommendation>Feed images: 1080 × 1350 px (4:5 portrait) or 1080 × 1080 px (1:1 square). Instagram image posts require JPEG.</span>
                <span data-video-recommendation class="d-none">Reels and TikTok videos: 1080 × 1920 px (9:16 vertical), MP4. Keep important content centered within the frame.</span>
            </div>
            @if ($post?->media_path)
                <div class="small text-body-secondary mt-2">A media file is already attached. Upload a replacement only if needed.</div>
            @endif
            @error('media')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="meta-scheduled-at">Schedule for (optional)</label>
            <input class="form-control" id="meta-scheduled-at" name="scheduled_at" type="datetime-local"
                value="{{ old('scheduled_at', $post?->scheduled_at?->format('Y-m-d\TH:i')) }}">
            @error('scheduled_at')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 d-none" id="tiktok-planning-notice">
            <div class="alert alert-info mb-0">
                TikTok content will be saved in your planner but will not auto-publish yet. Direct publishing requires TikTok app approval and account authorization.
            </div>
        </div>
        <div class="col-12">
            <div class="alert alert-warning mb-0">
                Meta must be able to access the media URL over the public internet. Uploading files to a local-only
                development URL will not work with Meta publishing.
            </div>
        </div>
    </div>
    <div class="card-footer bg-body d-flex justify-content-between">
        <a class="btn btn-outline-secondary" href="{{ route('meta-content.index') }}">Cancel</a>
        <div class="d-flex gap-2">
            @if (! $post)
                <button class="btn btn-primary" id="meta-publish-now" type="submit" name="publish_now" value="1">Publish now</button>
            @endif
            <button class="btn btn-outline-primary" type="submit">{{ $submitLabel }}</button>
        </div>
    </div>
</form>
<script>
    (() => {
        const platform = document.getElementById('meta-platform');
        const format = document.getElementById('meta-media-type');
        const publishNow = document.getElementById('meta-publish-now');
        const tiktokNotice = document.getElementById('tiktok-planning-notice');
        const mediaRecommendations = document.getElementById('meta-media-recommendations');
        const imageRecommendation = document.querySelector('[data-image-recommendation]');
        const videoRecommendation = document.querySelector('[data-video-recommendation]');
        const scenePlanField = document.getElementById('meta-scene-plan-field');
        const caption = document.getElementById('meta-caption');
        const captionCounter = document.getElementById('meta-caption-counter');
        const mediaInput = document.getElementById('meta-media');
        const videoDurationGuidance = document.getElementById('meta-video-duration-guidance');
        const existingDurationValue = document.getElementById('meta-existing-video-duration').dataset.duration;
        const existingDuration = existingDurationValue === '' ? null : Number(existingDurationValue);
        const hasExistingMedia = document.getElementById('meta-existing-video-duration').dataset.hasMedia === '1';
        const captionLimits = { facebook: 63206, instagram: 2200, tiktok: 2200 };
        const reelDurationLimits = { facebook: 90, instagram: 900, tiktok: 600 };
        const reelMinimumDurationLimits = { facebook: 3, instagram: 3, tiktok: 0 };
        const platformNames = { facebook: 'Facebook', instagram: 'Instagram', tiktok: 'TikTok' };
        let selectedVideoDuration = Number.isFinite(existingDuration) ? existingDuration : null;
        let videoObjectUrl = null;
        const selectedPlatforms = () => {
            const platforms = platform.multiple
                ? Array.from(platform.selectedOptions, (option) => option.value)
                : [platform.value];

            return platforms.length ? platforms : ['facebook'];
        };
        const formatDuration = (seconds) => {
            const wholeSeconds = Math.floor(seconds);
            return `${Math.floor(wholeSeconds / 60)}:${String(wholeSeconds % 60).padStart(2, '0')}`;
        };
        const updateCaptionCounter = () => {
            const platforms = selectedPlatforms();
            const limit = Math.min(...platforms.map((selectedPlatform) => captionLimits[selectedPlatform]));
            const limitingPlatforms = platforms.filter((selectedPlatform) => captionLimits[selectedPlatform] === limit);
            const captionLength = platforms.includes('tiktok')
                ? caption.value.length
                : Array.from(caption.value).length;
            const words = caption.value.trim() ? caption.value.trim().split(/\s+/u).length : 0;
            const tooLong = captionLength > limit;
            captionCounter.textContent = `${words.toLocaleString()} words · ${captionLength.toLocaleString()} / ${limit.toLocaleString()} characters (${limitingPlatforms.map((name) => platformNames[name]).join(' and ')} maximum)`;
            captionCounter.classList.toggle('text-danger', tooLong);
            caption.setCustomValidity(tooLong ? `The caption exceeds the ${limit.toLocaleString()}-character limit for ${limitingPlatforms.map((name) => platformNames[name]).join(' and ')}.` : '');
        };
        const updateVideoDurationGuidance = () => {
            const platforms = selectedPlatforms();
            const limit = Math.min(...platforms.map((selectedPlatform) => reelDurationLimits[selectedPlatform]));
            const limitingPlatforms = platforms.filter((selectedPlatform) => reelDurationLimits[selectedPlatform] === limit);
            const minimum = Math.max(...platforms.map((selectedPlatform) => reelMinimumDurationLimits[selectedPlatform]));
            const platformLabel = limitingPlatforms.map((name) => platformNames[name]).join(' and ');
            let message = `Selected platform limit: ${minimum > 0 ? `${formatDuration(minimum)}–` : 'up to '}${formatDuration(limit)} for ${platformLabel}.`;
            let validationMessage = '';
            if (selectedVideoDuration !== null) {
                message += ` Video duration: ${formatDuration(selectedVideoDuration)}.`;
                if (selectedVideoDuration < minimum) {
                    validationMessage = `This video must be at least ${formatDuration(minimum)} for the selected platforms.`;
                } else if (selectedVideoDuration > limit) {
                    validationMessage = `This video exceeds the ${formatDuration(limit)} maximum for ${platformLabel}.`;
                }
            } else {
                message += ' Choose a video to check its duration.';
            }
            if (platforms.includes('tiktok')) {
                message += ' TikTok accounts may have a shorter limit.';
            }
            videoDurationGuidance.textContent = message;
            videoDurationGuidance.classList.toggle('text-danger', Boolean(validationMessage));
            mediaInput.setCustomValidity(format.value === 'reel' ? validationMessage : '');
        };
        const updatePublishButton = () => {
            if (publishNow) {
                const hasReelMedia = hasExistingMedia || Boolean(mediaInput.files?.length);
                publishNow.classList.toggle('d-none', selectedPlatforms().includes('tiktok')
                    || (format.value === 'reel' && !hasReelMedia));
            }
        };
        const inspectSelectedVideo = (file) => {
            if (videoObjectUrl) {
                URL.revokeObjectURL(videoObjectUrl);
                videoObjectUrl = null;
            }
            selectedVideoDuration = null;
            const video = document.createElement('video');
            video.preload = 'metadata';
            const objectUrl = URL.createObjectURL(file);
            videoObjectUrl = objectUrl;
            video.onloadedmetadata = () => {
                if (videoObjectUrl !== objectUrl) {
                    return;
                }
                selectedVideoDuration = video.duration;
                URL.revokeObjectURL(objectUrl);
                videoObjectUrl = null;
                updateVideoDurationGuidance();
            };
            video.onerror = () => {
                if (videoObjectUrl !== objectUrl) {
                    return;
                }
                URL.revokeObjectURL(objectUrl);
                videoObjectUrl = null;
                mediaInput.setCustomValidity('Could not read the video duration. Choose a valid MP4 file.');
                videoDurationGuidance.textContent = 'Could not read the video duration. Choose a valid MP4 file.';
                videoDurationGuidance.classList.add('text-danger');
            };
            video.src = objectUrl;
        };
        const updateFormats = () => {
            const platforms = selectedPlatforms();
            const hasNonFacebookPlatform = platforms.some((selectedPlatform) => selectedPlatform !== 'facebook');
            const hasTikTok = platforms.includes('tiktok');
            const textOption = format.querySelector('option[value="text"]');
            textOption.disabled = hasNonFacebookPlatform;
            if (hasNonFacebookPlatform && format.value === 'text') {
                format.value = 'image';
            }
            updatePublishButton();
            tiktokNotice.classList.toggle('d-none', !hasTikTok);
            mediaRecommendations.classList.toggle('d-none', format.value === 'text');
            imageRecommendation.classList.toggle('d-none', format.value === 'reel');
            videoRecommendation.classList.toggle('d-none', format.value !== 'reel');
            scenePlanField.classList.toggle('d-none', format.value !== 'reel');
            videoDurationGuidance.classList.toggle('d-none', format.value !== 'reel');
            updateCaptionCounter();
            updateVideoDurationGuidance();
            if (format.value === 'reel' && selectedVideoDuration === null && mediaInput.files?.[0]) {
                inspectSelectedVideo(mediaInput.files[0]);
            }
        };
        platform.addEventListener('change', updateFormats);
        format.addEventListener('change', updateFormats);
        caption.addEventListener('input', updateCaptionCounter);
        mediaInput.addEventListener('change', () => {
            const file = mediaInput.files?.[0];
            selectedVideoDuration = null;
            if (!file) {
                updateVideoDurationGuidance();
            } else if (format.value === 'reel') {
                inspectSelectedVideo(file);
            } else {
                updateVideoDurationGuidance();
            }
            updatePublishButton();
        });
        updateFormats();
    })();
</script>
