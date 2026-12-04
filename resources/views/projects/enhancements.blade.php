@extends('layouts.app')

@section('title', 'Project workspace · '.$project->name)

@section('content')
<div class="container-fluid py-3">
    <x-page-header eyebrow="Project workspace" :title="$project->name"
        description="Track delivery, client handover, approvals, documents, and project operations."
        :breadcrumbs="[['label' => $project->name, 'url' => route('projects.show', $project)], ['label' => 'Delivery & handover']]"
        :back-url="route('projects.show', $project)" back-label="Project overview" />

    @include('projects._workspace-nav', ['project' => $project, 'active' => 'delivery'])

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @php
        $handoverLabel = match (true) {
            $handoverSummary['is_complete'] => 'Complete',
            $handoverSummary['approval']?->status === 'pending' => 'Awaiting client sign-off',
            $handoverSummary['ready_for_signoff'] => 'Ready for client sign-off',
            $handoverSummary['checklist'] && $handoverSummary['remaining_count'] > 0 => $handoverSummary['remaining_count'].' item'.($handoverSummary['remaining_count'] === 1 ? '' : 's').' remaining',
            default => 'Not started',
        };
    @endphp
    <section class="card mb-4" aria-labelledby="handover-readiness-heading">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="flex-grow-1">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <h2 class="h5 mb-0" id="handover-readiness-heading">Handover readiness</h2>
                    <span class="badge {{ $handoverSummary['is_complete'] ? 'text-bg-success' : 'text-bg-light border' }}">{{ $handoverLabel }}</span>
                </div>
                @if ($handoverSummary['checklist'])
                    <div class="small text-body-secondary mb-1">{{ $handoverSummary['completed_count'] }} of {{ $handoverSummary['required_count'] }} required items complete</div>
                    <div class="progress" role="progressbar" aria-label="Client handover readiness"
                        aria-valuenow="{{ $handoverSummary['progress'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: {{ $handoverSummary['progress'] }}%"></div>
                    </div>
                @else
                    <p class="small text-body-secondary mb-0">Start a checklist to track delivery, client training, access, and sign-off.</p>
                @endif
            </div>
            <a class="btn btn-outline-primary" href="#client-handover">Review handover</a>
        </div>
    </section>

    <nav class="nav nav-pills flex-wrap gap-2 mb-4" aria-label="Delivery workspace sections">
        <a class="nav-link" href="#client-handover">Handover</a>
        <a class="nav-link" href="#client-approvals">Approvals</a>
        <a class="nav-link" href="#project-documents">Documents</a>
        <a class="nav-link" href="#delivery-checklists">Checklists</a>
        <a class="nav-link" href="#project-risks">Risks</a>
    </nav>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0">Templates</h2>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#template-create-modal">New template</button>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($templates as $template)
                        <div class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <strong>{{ $template->name }}</strong>
                                <span class="badge text-bg-light border ms-1">{{ str_replace('_', ' ', ucfirst($template->category)) }}</span>
                                @if ($template->description)<div class="small text-body-secondary">{{ $template->description }}</div>@endif
                            </div>
                            <form method="POST" action="{{ route('projects.enhancements.templates.apply', [$project, $template]) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary">Apply to project</button>
                            </form>
                        </div>
                    @empty
                        <p class="list-group-item text-body-secondary mb-0">No project templates have been created.</p>
                    @endforelse
                </div>
            </div>

            <div class="card mb-4" id="client-approvals">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0">Client approvals</h2>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#approval-create-modal">Request approval</button>
                </div>
                <div class="card-body border-bottom py-2">
                    <p class="small text-body-secondary mb-0">Approval titles, descriptions, and client responses are shared with the customer.</p>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($project->approvals as $approval)
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between gap-2">
                                <div><strong>{{ $approval->title }}</strong><div class="small text-body-secondary">{{ ucfirst(str_replace('_', ' ', $approval->type)) }}</div></div>
                                <span class="badge text-bg-light border">{{ str_replace('_', ' ', ucfirst($approval->status)) }}</span>
                            </div>
                            @if ($approval->description)<p class="mt-2 mb-1">{{ $approval->description }}</p>@endif
                            @if ($approval->customer_response)<p class="small mb-0"><strong>Response:</strong> {{ $approval->customer_response }}</p>@endif
                            @if ($approval->requires_signature && $approval->status === 'approved')
                                <p class="small text-success mt-2 mb-0">
                                    Signed by {{ $approval->signer_name ?: $approval->respondedBy?->name ?: 'client' }}
                                    @if ($approval->responded_at) on {{ $approval->responded_at->format('M j, Y g:i A') }}@endif
                                </p>
                            @endif
                            @if ($approval->status === 'pending')
                                <form class="row g-2 mt-2" method="POST" action="{{ route('projects.enhancements.approvals.respond', [$project, $approval]) }}">
                                    @csrf @method('PATCH')
                                    <div class="col-md-4"><select class="form-select form-select-sm" name="status"><option value="approved">Approve</option><option value="changes_requested">Request changes</option><option value="rejected">Reject</option></select></div>
                                    @if ($approval->requires_signature)
                                        <div class="col-md-4"><input class="form-control form-control-sm" name="signer_name" maxlength="180" placeholder="Authorized signatory" aria-label="Authorized signatory"></div>
                                    @endif
                                    <div class="col-md-{{ $approval->requires_signature ? 2 : 6 }}"><input class="form-control form-control-sm" name="customer_response" placeholder="Client-facing note"></div>
                                    <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Save</button></div>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="list-group-item text-body-secondary mb-0">No approval requests yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="card mb-4" id="project-documents">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0">Project documents</h2>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#document-upload-modal">Upload document</button>
                </div>
                <div class="list-group list-group-flush">
                    @foreach ([true => 'Shared with client', false => 'Staff only'] as $visibility => $label)
                        <div class="list-group-item bg-body-tertiary fw-semibold">{{ $label }}</div>
                        @forelse ($project->projectDocuments->where('visible_to_customer', $visibility) as $document)
                            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <strong>{{ $document->title }}</strong>
                                    <span class="badge text-bg-light border ms-1">{{ ucfirst($document->category) }}</span>
                                    @if ($document->expires_at && $document->expires_at->lessThanOrEqualTo(today()->addDays(30)))
                                        <span class="badge {{ $document->expires_at->isBefore(today()) ? 'text-bg-danger' : 'text-bg-warning' }} ms-1">
                                            {{ $document->expires_at->isBefore(today()) ? 'Expired' : 'Expires soon' }} · {{ $document->expires_at->format('M j, Y') }}
                                        </span>
                                    @endif
                                </div>
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('projects.enhancements.documents.download', [$project, $document]) }}">Download</a>
                            </div>
                        @empty
                            <p class="list-group-item text-body-secondary mb-0">No {{ strtolower($label) }} documents.</p>
                        @endforelse
                    @endforeach
                </div>
            </div>

            <div class="card mb-4" id="delivery-checklists">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0">Delivery checklists</h2>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#checklist-create-modal">New checklist</button>
                </div>
                <div class="card-body">
                    @forelse ($project->checklists->reject(fn ($item) => strcasecmp(trim($item->title), 'Client handover') === 0) as $checklist)
                        <h3 class="h6">{{ $checklist->title }}</h3>
                        @foreach ($checklist->items as $item)
                            <form method="POST" action="{{ route('projects.enhancements.checklists.toggle', [$project, $item]) }}" class="mb-2">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm {{ $item->is_completed ? 'btn-success' : 'btn-outline-secondary' }}">
                                    <i class="bi {{ $item->is_completed ? 'bi-check-square' : 'bi-square' }} me-1"></i>{{ $item->title }}
                                </button>
                            </form>
                        @endforeach
                    @empty
                        <p class="text-body-secondary mb-0">No delivery checklists yet.</p>
                    @endforelse
                </div>
            </div>

            @php($handoverChecklist = $handoverSummary['checklist'])
            <section class="card mb-4" aria-labelledby="client-handover-heading" id="client-handover">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h5 mb-1" id="client-handover-heading">Client handover</h2>
                        <p class="small text-body-secondary mb-0">Prepare the website, access, documentation, training, and sign-off for delivery.</p>
                    </div>
                    @if (!$handoverChecklist)
                        <form method="POST" action="{{ route('projects.enhancements.handover.start', $project) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary" type="submit">
                                <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Start handover
                            </button>
                        </form>
                    @endif
                </div>
                <div class="card-body">
                    @if ($handoverChecklist)
                        <div class="d-flex justify-content-between small mb-1">
                            <span>{{ $handoverSummary['completed_count'] }} of {{ $handoverSummary['required_count'] }} required items complete</span>
                            <strong>{{ $handoverSummary['progress'] }}%</strong>
                        </div>
                        <div class="progress mb-3" role="progressbar" aria-label="Client handover progress"
                            aria-valuenow="{{ $handoverSummary['progress'] }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: {{ $handoverSummary['progress'] }}%"></div>
                        </div>
                        @foreach ($handoverSummary['items'] as $item)
                            @if ($item->title === 'Client sign-off recorded')
                                <div class="py-2 border-bottom">
                                    <i class="bi {{ $item->is_completed ? 'bi-check-square text-success' : 'bi-hourglass-split text-body-secondary' }} me-2" aria-hidden="true"></i>
                                    {{ $item->title }}
                                    <span class="small text-body-secondary">{{ $item->is_completed ? 'Approved' : 'Waiting for customer approval' }}</span>
                                </div>
                            @else
                                <form method="POST" action="{{ route('projects.enhancements.checklists.toggle', [$project, $item]) }}"
                                    class="d-flex align-items-center gap-2 py-2 border-bottom">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm {{ $item->is_completed ? 'btn-success' : 'btn-outline-secondary' }}"
                                        type="submit" aria-pressed="{{ $item->is_completed ? 'true' : 'false' }}">
                                        <i class="bi {{ $item->is_completed ? 'bi-check-square' : 'bi-square' }} me-1" aria-hidden="true"></i>
                                        {{ $item->title }}
                                    </button>
                                </form>
                            @endif
                        @endforeach
                        @if ($handoverSummary['ready_for_signoff'])
                            <form method="POST" action="{{ route('projects.enhancements.handover.approval', $project) }}" class="mt-3">
                                @csrf
                                <button class="btn btn-primary" type="submit">Request client sign-off</button>
                                <div class="form-text">The client approves from their project portal. The sign-off name, account, and timestamp are recorded.</div>
                            </form>
                        @elseif ($handoverSummary['approval']?->status === 'pending')
                            <div class="alert alert-info mt-3 mb-0" role="status">Waiting for the client to review and sign off.</div>
                        @elseif ($handoverSummary['approval']?->status === 'approved')
                            <div class="alert alert-success mt-3 mb-0" role="status">
                                Handover signed by {{ $handoverSummary['approval']->signer_name ?: $handoverSummary['approval']->respondedBy?->name ?: 'client' }}
                                @if ($handoverSummary['approval']->responded_at) on {{ $handoverSummary['approval']->responded_at->format('M j, Y g:i A') }}@endif.
                            </div>
                        @endif
                    @else
                        <p class="mb-0">Start a guided checklist for website testing, domain and hosting ownership, secure access transfer, source files, backups, client training, support terms, and acceptance.</p>
                    @endif
                    @if (in_array($handoverSummary['deadline_state'], ['overdue', 'due_soon'], true))
                        <div class="alert {{ $handoverSummary['deadline_state'] === 'overdue' ? 'alert-danger' : 'alert-warning' }} mt-3 mb-0" role="status">
                            Handover target {{ $handoverSummary['deadline_state'] === 'overdue' ? 'passed' : 'is within 7 days' }}:
                            {{ $handoverSummary['deadline']->format('M j, Y') }}.
                        </div>
                    @endif
                    @foreach ($handoverSummary['expiring_documents'] as $document)
                        <div class="alert {{ $document->expires_at->isBefore(today()) ? 'alert-danger' : 'alert-warning' }} mt-3 mb-0" role="status">
                            {{ $document->title }} {{ $document->expires_at->isBefore(today()) ? 'expired' : 'expires within 30 days' }}
                            ({{ $document->expires_at->format('M j, Y') }}).
                            @unless ($document->visible_to_customer) This document is staff-only.@endunless
                        </div>
                    @endforeach
                    <div class="alert alert-info small mt-3 mb-0" role="note">
                        Upload handover files in Project documents and mark them customer-visible when appropriate.
                        Never store passwords here; transfer access through an approved password manager.
                    </div>
                </div>
            </section>

            <div class="card mb-4" id="project-risks">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0">Risks &amp; issues</h2>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#risk-create-modal">Add risk</button>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($project->risks as $risk)
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between gap-2">
                                <strong>{{ $risk->title }}</strong>
                                <span class="badge text-bg-light border">{{ ucfirst($risk->status) }}</span>
                            </div>
                            <div class="small text-body-secondary">Probability: {{ ucfirst($risk->probability) }} · Impact: {{ ucfirst($risk->impact) }}</div>
                            @if ($risk->mitigation)<p class="mb-1 mt-2">{{ $risk->mitigation }}</p>@endif
                            <form method="POST" action="{{ route('projects.enhancements.risks.update', [$project, $risk]) }}" class="row g-2 mt-2">
                                @csrf @method('PATCH')
                                <div class="col-md-4"><select class="form-select form-select-sm" name="status">@foreach (['open','mitigating','resolved','accepted'] as $status)<option value="{{ $status }}" @selected($risk->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
                                <div class="col-md-6"><input class="form-control form-control-sm" name="mitigation" value="{{ $risk->mitigation }}" placeholder="Mitigation"></div>
                                <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Update</button></div>
                            </form>
                        </div>
                    @empty
                        <p class="list-group-item text-body-secondary mb-0">No project risks recorded.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <details class="card">
                <summary class="card-header fw-semibold">More operations <span class="badge text-bg-light border ms-1">Staff only</span></summary>
                <div class="card-body p-2">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between"><h2 class="h5 mb-0">Profitability</h2></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span>Quoted revenue</span><strong>RM {{ number_format($profitability['quotedRevenue'], 2) }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span>Inventory cost</span><strong>RM {{ number_format($profitability['inventoryCost'], 2) }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span>Other costs</span><strong>RM {{ number_format($profitability['costEntries'], 2) }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span>Time cost</span><strong>RM {{ number_format($profitability['timeCost'], 2) }}</strong></div>
                    <hr>
                    <div class="d-flex justify-content-between"><span>Margin %</span><strong>{{ $profitability['marginPercent'] === null ? '—' : $profitability['marginPercent'].'%' }}</strong></div>
                    <form method="POST" action="{{ route('projects.enhancements.time.store', $project) }}" class="mt-3 border-top pt-3">
                        @csrf
                        <input class="form-control form-control-sm mb-2" type="date" name="worked_on" value="{{ now()->format('Y-m-d') }}" required>
                        <div class="row g-2 mb-2"><div class="col"><input class="form-control form-control-sm" type="number" step="0.01" name="hours" placeholder="Hours" required></div><div class="col"><input class="form-control form-control-sm" type="number" step="0.01" name="hourly_rate" placeholder="Rate" value="0"></div></div>
                        <input class="form-control form-control-sm mb-2" name="notes" placeholder="Work notes">
                        <button class="btn btn-sm btn-outline-primary w-100">Add time</button>
                    </form>
                    <form method="POST" action="{{ route('projects.enhancements.cost.store', $project) }}" class="mt-3 border-top pt-3">
                        @csrf
                        <input class="form-control form-control-sm mb-2" name="title" placeholder="Cost description" required>
                        <div class="row g-2 mb-2"><div class="col"><select class="form-select form-select-sm" name="category">@foreach (['labor','hardware','software','travel','other'] as $category)<option value="{{ $category }}">{{ ucfirst($category) }}</option>@endforeach</select></div><div class="col"><input class="form-control form-control-sm" type="number" step="0.01" name="amount" placeholder="Amount" required></div></div>
                        <input class="form-control form-control-sm mb-2" type="date" name="incurred_on" value="{{ now()->format('Y-m-d') }}" required>
                        <button class="btn btn-sm btn-outline-primary w-100">Add cost</button>
                    </form>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h2 class="h5 mb-0">Retention policy</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('projects.enhancements.retention.update', $project) }}">
                        @csrf @method('PUT')
                        <label class="form-label">Retention days</label>
                        <input class="form-control mb-2" type="number" name="retention_days" min="1" value="{{ $project->retentionPolicy?->retention_days }}">
                        <label class="form-label">After retention</label>
                        <select class="form-select mb-2" name="action"><option value="archive" @selected(($project->retentionPolicy?->action ?? 'archive') === 'archive')>Archive</option><option value="delete" @selected(($project->retentionPolicy?->action ?? '') === 'delete')>Delete</option></select>
                        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="legal_hold" value="1" id="legal-hold" @checked($project->retentionPolicy?->legal_hold)><label class="form-check-label" for="legal-hold">Legal hold</label></div>
                        @if ($project->retentionPolicy?->archived_at)
                            <p class="small text-body-secondary mb-2">Archived {{ $project->retentionPolicy->archived_at->format('M j, Y g:i A') }}.</p>
                        @endif
                        <button class="btn btn-primary w-100">Save retention policy</button>
                    </form>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h2 class="h5 mb-0">Customer revision requests</h2></div>
                <div class="list-group list-group-flush">
                    @forelse ($project->revisionRequests as $revisionRequest)
                        <article class="list-group-item">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <h3 class="h6 mb-1">{{ $revisionRequest->customer?->name ?? 'Customer' }} · {{ $revisionRequest->created_at->format('M j, Y g:i A') }}</h3>
                                    <span class="badge text-bg-light border">{{ \App\Models\ProjectRevisionRequest::STATUSES[$revisionRequest->status] ?? $revisionRequest->status }}</span>
                                </div>
                            </div>
                            @if ($revisionRequest->description)<p class="text-pre-line mt-2 mb-2">{{ $revisionRequest->description }}</p>@endif
                            @if ($revisionRequest->attachments->isNotEmpty())
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    @foreach ($revisionRequest->attachments as $attachment)
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('projects.enhancements.revision-requests.attachments.show', [$project, $revisionRequest, $attachment]) }}">
                                            <i class="bi bi-image me-1" aria-hidden="true"></i>{{ $attachment->original_name }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                            @if ($revisionRequest->staff_response)<p class="small text-body-secondary"><strong>Previous response:</strong> {{ $revisionRequest->staff_response }}</p>@endif
                            <form method="POST" action="{{ route('projects.enhancements.revision-requests.respond', [$project, $revisionRequest]) }}" class="row g-2">
                                @csrf @method('PATCH')
                                <div class="col-md-3">
                                    <label class="visually-hidden" for="revision-status-{{ $revisionRequest->id }}">Request status</label>
                                    <select class="form-select form-select-sm" id="revision-status-{{ $revisionRequest->id }}" name="status" required>
                                        @foreach (\App\Models\ProjectRevisionRequest::STATUSES as $status => $label)
                                            <option value="{{ $status }}" @selected($revisionRequest->status === $status)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label class="visually-hidden" for="revision-response-{{ $revisionRequest->id }}">Response to customer</label>
                                    <input class="form-control form-control-sm" id="revision-response-{{ $revisionRequest->id }}" name="staff_response" maxlength="5000" value="{{ $revisionRequest->staff_response }}" placeholder="Reply to the customer">
                                </div>
                                <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Save response</button></div>
                            </form>
                        </article>
                    @empty
                        <p class="list-group-item text-body-secondary mb-0">No customer revision requests yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="h5 mb-0">Customer feedback</h2></div>
                <div class="card-body">
                    @forelse ($project->feedback as $feedback)
                        <div class="fw-semibold">{{ $feedback->rating }}/5 <span class="text-warning">{{ str_repeat('★', $feedback->rating) }}</span></div>
                        @if ($feedback->comment)<p class="mb-0 mt-2">{{ $feedback->comment }}</p>@endif
                    @empty
                        <p class="text-body-secondary mb-0">No customer feedback yet.</p>
                    @endforelse
                </div>
            </div>
                </div>
            </details>
        </div>
    </div>
</div>

<div class="modal fade" id="template-create-modal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
<form method="POST" action="{{ route('projects.enhancements.templates.store') }}">@csrf
<div class="modal-header"><h2 class="modal-title h5">Create project template</h2><button class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body row g-3">
<div class="col-md-8"><label class="form-label">Name</label><input class="form-control" name="name" required></div>
<div class="col-md-4"><label class="form-label">Category</label><select class="form-select" name="category">@foreach (['pc_build'=>'PC build','repair'=>'Repair','website'=>'Website','fyp'=>'FYP','other'=>'Other'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
<div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
<div class="col-md-4"><label class="form-label">Objectives</label><textarea class="form-control" name="objectives" rows="4"></textarea></div>
<div class="col-md-4"><label class="form-label">Scope in</label><textarea class="form-control" name="scope_in" rows="4"></textarea></div>
<div class="col-md-4"><label class="form-label">Scope out</label><textarea class="form-control" name="scope_out" rows="4"></textarea></div>
<div class="col-md-4"><label class="form-label">Modules (one per line)</label><textarea class="form-control" name="modules" rows="5"></textarea></div>
<div class="col-md-4"><label class="form-label">Milestones (one per line)</label><textarea class="form-control" name="milestones" rows="5"></textarea></div>
<div class="col-md-4"><label class="form-label">Checklist items (one per line)</label><textarea class="form-control" name="checklist_items" rows="5"></textarea></div>
</div><div class="modal-footer"><button class="btn btn-primary">Create template</button></div></form></div></div></div>

<div class="modal fade" id="approval-create-modal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST" action="{{ route('projects.enhancements.approvals.store', $project) }}">@csrf
<div class="modal-header"><h2 class="modal-title h5">Request client approval</h2><button class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
<label class="form-label">Approval type</label><select class="form-select mb-3" name="type">@foreach (['quotation','requirement','milestone','deliverable'] as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select>
<label class="form-label">Title</label><input class="form-control mb-3" name="title" required>
<label class="form-label">Description</label><textarea class="form-control mb-3" name="description" rows="4"></textarea>
<div class="form-check"><input class="form-check-input" type="checkbox" name="requires_signature" value="1" id="approval-requires-signature"><label class="form-check-label" for="approval-requires-signature">Require client sign-off</label></div>
<div class="form-text">When enabled, approval requires the client’s authorized name and is recorded with their account and response time.</div></div>
<div class="modal-footer"><button class="btn btn-primary">Add approval request</button></div></form></div></div></div>

<div class="modal fade" id="document-upload-modal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST" action="{{ route('projects.enhancements.documents.store', $project) }}" enctype="multipart/form-data">@csrf
<div class="modal-header"><h2 class="modal-title h5">Upload project document</h2><button class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
<label class="form-label">Title</label><input class="form-control mb-3" name="title" required>
<label class="form-label" for="document-category">Category</label><select class="form-select mb-3" id="document-category" name="category" data-document-category>@foreach (['contract','drawing','handover','warranty','meeting','other'] as $category)<option value="{{ $category }}">{{ ucfirst($category) }}</option>@endforeach</select>
<div class="row g-2 mb-3"><div class="col"><label class="form-label">Document date</label><input class="form-control" type="date" name="document_date"></div><div class="col"><label class="form-label">Expires</label><input class="form-control" type="date" name="expires_at"></div></div>
<div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="visible_to_customer" value="1" id="document-visible"><label class="form-check-label" for="document-visible">Share with customer</label></div>
<div class="form-text mb-3">Documents are staff-only by default.</div>
<div class="border rounded p-3 mb-3" data-contract-approval-option>
    <div class="form-check"><input class="form-check-input" type="checkbox" name="request_client_approval" value="1" id="contract-requires-approval"><label class="form-check-label fw-semibold" for="contract-requires-approval">Request client sign-off for this contract</label></div>
    <div class="form-text">Optional for B2B. The contract is shared with the customer, who approves it from their account using an authorized name.</div>
</div>
<label class="form-label">File</label><input class="form-control" type="file" name="file" required></div>
<div class="modal-footer"><button class="btn btn-primary">Upload</button></div></form></div></div></div>

<div class="modal fade" id="checklist-create-modal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST" action="{{ route('projects.enhancements.checklists.store', $project) }}">@csrf
<div class="modal-header"><h2 class="modal-title h5">Create delivery checklist</h2><button class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body"><label class="form-label">Title</label><input class="form-control mb-3" name="title" required><label class="form-label">Items (one per line)</label><textarea class="form-control" name="items" rows="8"></textarea></div>
<div class="modal-footer"><button class="btn btn-primary">Create checklist</button></div></form></div></div></div>

<div class="modal fade" id="risk-create-modal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST" action="{{ route('projects.enhancements.risks.store', $project) }}">@csrf
<div class="modal-header"><h2 class="modal-title h5">Add project risk</h2><button class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body"><label class="form-label">Title</label><input class="form-control mb-3" name="title" required>
<div class="row g-2 mb-3"><div class="col"><label class="form-label">Probability</label><select class="form-select" name="probability">@foreach(['low','medium','high'] as $value)<option value="{{ $value }}">{{ ucfirst($value) }}</option>@endforeach</select></div><div class="col"><label class="form-label">Impact</label><select class="form-select" name="impact">@foreach(['low','medium','high'] as $value)<option value="{{ $value }}">{{ ucfirst($value) }}</option>@endforeach</select></div></div>
<label class="form-label">Status</label><select class="form-select mb-3" name="status">@foreach(['open','mitigating','resolved','accepted'] as $value)<option value="{{ $value }}">{{ ucfirst($value) }}</option>@endforeach</select>
<label class="form-label">Mitigation</label><textarea class="form-control mb-3" name="mitigation" rows="3"></textarea>
<label class="form-label">Due date</label><input class="form-control" type="date" name="due_on"></div>
<div class="modal-footer"><button class="btn btn-primary">Add risk</button></div></form></div></div></div>
<script>
    (() => {
        const category = document.querySelector('[data-document-category]');
        const approvalOption = document.querySelector('[data-contract-approval-option]');
        const approvalCheckbox = document.getElementById('contract-requires-approval');

        if (!category || !approvalOption || !approvalCheckbox) return;

        const updateContractApprovalVisibility = () => {
            const isContract = category.value === 'contract';
            approvalOption.hidden = !isContract;
            if (!isContract) approvalCheckbox.checked = false;
        };

        category.addEventListener('change', updateContractApprovalVisibility);
        updateContractApprovalVisibility();
    })();
</script>
@endsection
