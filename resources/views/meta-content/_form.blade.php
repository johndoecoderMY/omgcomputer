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
        @if ($post?->content_group_id)
            <div class="col-12 alert alert-info mb-0" role="status">
                This post is part of a shared cross-platform plan. Changes here apply to {{ ucfirst($post->platform) }} only and separate it from the group.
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
                <div class="form-text">If you select multiple platforms, the caption, scene plan, and media are shared. Each platform keeps its own status and publishing action.</div>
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
            <label class="form-label" id="meta-caption-label" for="meta-caption">Caption or post text</label>
            <x-rich-text-editor id="meta-caption" name="caption_html" label="Caption"
                :initial-value="old('caption_html', $post?->caption_html ?? $post?->caption ?? old('caption'))"
                help-text="Formatting is saved in your planner. Publishing sends the plain-text caption."
                placeholder="Write your caption or post text." :maxlength="500000" />
            <div class="mt-2">
                <div class="d-flex flex-wrap justify-content-between gap-1">
                    <div class="form-text" id="meta-caption-counter" role="status" aria-live="polite" aria-atomic="true">
                        Platform limits: Facebook 63,206; Instagram 2,200; TikTok 2,200 UTF-16 characters.
                    </div>
                    <span class="form-text">Characters used</span>
                </div>
                <div class="progress mt-1" id="meta-caption-progress" role="progressbar"
                    aria-label="Caption character limit" aria-valuemin="0" aria-valuemax="63206" aria-valuenow="0">
                    <div class="progress-bar" id="meta-caption-progress-bar" style="width: 0%"></div>
                </div>
            </div>
            <div class="form-text">Text-only posts are available for Facebook only.</div>
            @error('caption')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            @error('caption_html')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div @class(['col-12', 'd-none' => old('media_type', $post?->media_type ?? 'text') !== 'reel']) id="meta-scene-plan-field">
            <label class="form-label" id="meta-scene-plan-label" for="meta-scene-plan">Reel scene plan</label>
            <x-rich-text-editor id="meta-scene-plan" name="scene_plan" label="Reel scene plan"
                :initial-value="old('scene_plan', $post?->scene_plan)"
                help-text="Use this space for shots, on-screen text, or voice-over. It is saved for planning and is not published."
                placeholder="Plan each scene, shot, on-screen text, or voice-over." :maxlength="100000" />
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
        const caption = document.getElementById('meta-caption-source');
        const captionSurface = document.getElementById('meta-caption');
        const captionCounter = document.getElementById('meta-caption-counter');
        const captionProgress = document.getElementById('meta-caption-progress');
        const captionProgressBar = document.getElementById('meta-caption-progress-bar');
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
        const plainText = (html) => {
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            parsed.querySelectorAll('script, style').forEach((element) => element.remove());
            parsed.querySelectorAll('br').forEach((element) => element.replaceWith('\n'));
            parsed.querySelectorAll('p, li, blockquote').forEach((element) => element.append('\n'));

            return (parsed.body.textContent || '').replace(/\n{2,}/g, '\n').trim();
        };
        const formatDuration = (seconds) => {
            const wholeSeconds = Math.floor(seconds);
            return `${Math.floor(wholeSeconds / 60)}:${String(wholeSeconds % 60).padStart(2, '0')}`;
        };
        const updateCaptionCounter = () => {
            const platforms = selectedPlatforms();
            const limit = Math.min(...platforms.map((selectedPlatform) => captionLimits[selectedPlatform]));
            const limitingPlatforms = platforms.filter((selectedPlatform) => captionLimits[selectedPlatform] === limit);
            const text = captionSurface.innerText || plainText(caption.value);
            const captionLength = platforms.includes('tiktok')
                ? text.length
                : Array.from(text).length;
            const words = text ? text.split(/\s+/u).length : 0;
            const tooLong = captionLength > limit;
            captionCounter.textContent = `${words.toLocaleString()} words · ${captionLength.toLocaleString()} / ${limit.toLocaleString()} characters (${limitingPlatforms.map((name) => platformNames[name]).join(' and ')} maximum)`;
            captionCounter.classList.toggle('text-danger', tooLong);
            captionProgress.setAttribute('aria-valuemax', String(limit));
            captionProgress.setAttribute('aria-valuenow', String(Math.min(captionLength, limit)));
            captionProgressBar.style.width = `${Math.min((captionLength / limit) * 100, 100)}%`;
            captionProgressBar.classList.toggle('bg-danger', tooLong);
            captionProgressBar.classList.toggle('bg-warning', !tooLong && captionLength >= limit * 0.8);
            captionProgressBar.classList.toggle('bg-primary', !tooLong && captionLength < limit * 0.8);
            captionSurface.setAttribute('aria-invalid', String(tooLong));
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
        caption.closest('form').addEventListener('submit', (event) => {
            caption.value = captionSurface.innerHTML;
            updateCaptionCounter();
            if (captionSurface.getAttribute('aria-invalid') === 'true') {
                event.preventDefault();
                captionSurface.focus();
            }
        });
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
