@extends('layouts.app')

@section('title', 'Content Planner')

@section('content')
<div class="container-fluid py-3">
    <x-page-header eyebrow="Marketing" title="Content Planner"
        description="Plan, schedule, and manage content for TikTok, Facebook, and Instagram.">
        <x-slot:actions>
            <a class="btn btn-primary" href="{{ route('meta-content.create') }}">
                <i class="bi bi-plus me-2" aria-hidden="true"></i>Create content
            </a>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if ($result = session('meta_result'))
        <div class="alert {{ $result['success'] ? 'alert-success' : 'alert-danger' }}" role="status">
            {{ $result['message'] }}
        </div>
    @endif

    <div class="alert alert-info">
        TikTok posts can be planned and scheduled here, but will not auto-publish until TikTok Content Posting API access is approved and connected.
        <a href="{{ route('marketing.tiktok') }}" class="alert-link">Review TikTok setup</a>.
    </div>

    @unless ($configured['page_access_token'] && $configured['page_id'])
        <div class="alert alert-warning">Facebook Page publishing needs <code>META_PAGE_ID</code> and a page token in <code>META_PAGE_ACCESS_TOKEN</code> (or <code>META_ACCESS_TOKEN</code>).</div>
    @endunless
    @unless ($configured['instagram_access_token'] && $configured['instagram_user_id'])
        <div class="alert alert-warning">Instagram publishing needs <code>META_INSTAGRAM_USER_ID</code> and a token in <code>META_INSTAGRAM_ACCESS_TOKEN</code> (or <code>META_ACCESS_TOKEN</code>).</div>
    @endunless
    @unless ($configured['public_media_url'])
        <div class="alert alert-warning">
            Set <code>APP_URL</code> or <code>META_PUBLIC_MEDIA_BASE_URL</code> to a publicly reachable HTTPS URL
            so Meta can fetch uploaded images and videos.
        </div>
    @endunless

    <div class="alert alert-info">
        Scheduled content is published by Laravel's scheduler. Run <code>php artisan schedule:work</code> locally
        or configure the production scheduler to run <code>php artisan schedule:run</code> every minute.
    </div>

    <div class="card p-2">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead>
                    <tr><th>Content</th><th>Platform</th><th>Type</th><th>Status</th><th>Schedule / published</th><th>Remote post</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($postGroups as $postGroup)
                        @foreach ($postGroup as $post)
                            <tr @class(['table-light' => $postGroup->count() > 1])>
                                @if ($loop->first)
                                    @php($scenePlanText = app(\App\Support\RepairTicketIssueSanitizer::class)->plainText($post->scene_plan ?? ''))
                                    <td @if ($postGroup->count() > 1) rowspan="{{ $postGroup->count() }}" class="align-middle" @endif>
                                        <div class="fw-semibold">{{ \Illuminate\Support\Str::limit($post->caption ?: $scenePlanText ?: 'Media post', 110) }}</div>
                                        @if ($post->caption && $scenePlanText)
                                            <div class="small text-body-secondary">{{ \Illuminate\Support\Str::limit('Scene plan: '.$scenePlanText, 110) }}</div>
                                        @endif
                                        @if ($postGroup->count() > 1)
                                            <span class="badge rounded-pill text-bg-light border mt-1">Shared across {{ $postGroup->count() }} platforms</span>
                                        @endif
                                    </td>
                                @endif
                                <td>
                                    {{ match ($post->platform) {
                                        'facebook' => 'Facebook Page',
                                        'instagram' => 'Instagram',
                                        'tiktok' => 'TikTok',
                                        default => ucfirst($post->platform),
                                    } }}
                                    @if ($post->error_message)
                                        <div class="small text-danger mt-1">{{ $post->error_message }}</div>
                                    @endif
                                </td>
                                <td>{{ ucfirst($post->media_type) }}</td>
                                <td><x-status-badge :status="$post->status" /></td>
                                <td>
                                    @if ($post->platform === 'tiktok' && $post->scheduled_at)
                                        Planned for {{ $post->scheduled_at->format('M j, Y g:i A') }}
                                    @elseif ($post->media_type === 'reel' && ! $post->media_path && $post->scheduled_at)
                                        Planned for {{ $post->scheduled_at->format('M j, Y g:i A') }} · video needed to publish
                                    @else
                                        {{ $post->published_at?->format('M j, Y g:i A') ?? $post->scheduled_at?->format('M j, Y g:i A') ?? '—' }}
                                    @endif
                                </td>
                                <td>{{ $post->meta_post_id ?: '—' }}</td>
                                <td class="text-nowrap">
                                    @if ($post->platform === 'tiktok' && in_array($post->status, ['draft', 'scheduled', 'failed'], true))
                                        <span class="small text-body-secondary">TikTok publishing is not connected</span>
                                    @elseif (in_array($post->status, ['draft', 'failed'], true)
                                        && ! ($post->media_type === 'reel' && ! $post->media_path))
                                        <form class="d-inline" method="POST" action="{{ route('meta-content.publish', $post) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-primary" type="submit">Publish now</button>
                                        </form>
                                    @endif
                                    @if (in_array($post->status, ['draft', 'scheduled', 'failed'], true))
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('meta-content.edit', $post) }}">Edit</a>
                                        <form class="d-inline" method="POST" action="{{ route('meta-content.destroy', $post) }}"
                                            onsubmit="return confirm('Delete this unpublished content?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="7" class="text-center text-body-secondary py-5">No planned content yet. Create a draft, schedule a post, or publish to Facebook or Instagram.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-body">{{ $posts->links() }}</div>
    </div>
</div>
@endsection
