@php
    $projectScopeHtml = app(\App\Support\RepairTicketIssueSanitizer::class)
        ->sanitize((string) $document->project_scope);
    $proposalProject = $document->project;
@endphp
<section class="project-quotation-terms">
    <h2 class="h5">{{ __('billing.project_terms.title') }}</h2>
    <h3 class="h6">{{ __('billing.project_terms.proposal') }}</h3>
    <p class="text-pre-line">{{ $document->project_proposal ?: __('billing.project_terms.proposal_default') }}</p>
    @if ($proposalProject)
        @include('projects._website-concept-preview', [
            'project' => $proposalProject,
            'proposalText' => $document->project_proposal,
        ])
    @endif
    <dl class="mb-2">
        <dt>{{ __('billing.project_terms.included_scope') }}</dt>
        <dd>
            @if ($projectScopeHtml)
                {!! $projectScopeHtml !!}
            @else
                {{ __('billing.project_terms.scope_default') }}
            @endif
        </dd>

        <dt>{{ __('billing.project_terms.revisions') }}</dt>
        <dd>
            {{ __('billing.project_terms.revisions_text', ['count' => $document->included_revision_rounds]) }}
        </dd>

        <dt>{{ __('billing.project_terms.target_completion') }}</dt>
        <dd>
            {{ $document->project_due_date?->locale(app()->getLocale())->translatedFormat('F j, Y') ?? __('billing.project_terms.target_default') }}
            {{ __('billing.project_terms.schedule_start') }}
        </dd>

        <dt>{{ __('billing.project_terms.payment_schedule') }}</dt>
        <dd>{!! nl2br(e($document->payment_terms ?: __('billing.project_terms.payment_default'))) !!}</dd>

        <dt>{{ __('billing.project_terms.payment_methods') }}</dt>
        <dd>
            @if ($document->project_payment_methods)
                {{ collect($document->project_payment_methods)->map(fn (string $method): string => __('billing.pdf.payment_method_'.$method))->implode(', ') }}
            @else
                {{ __('billing.project_terms.payment_methods_default') }}
            @endif
        </dd>

        <dt>{{ __('billing.project_terms.maintenance') }}</dt>
        <dd>{{ $document->project_maintenance_terms ?: __('billing.project_terms.maintenance_default') }}</dd>
    </dl>
    <p>{{ __('billing.project_terms.delivery_terms') }}</p>
    <p>{{ __('billing.project_terms.client_responsibility') }}</p>
    <p class="mb-0">{{ __('billing.project_terms.handover_terms') }}</p>
</section>
