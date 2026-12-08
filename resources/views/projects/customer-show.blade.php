@extends('layouts.app')

@section('title', $project->name)

@section('content')
<div class="container-fluid py-3">
    <x-page-header eyebrow="My project" :title="$project->name"
        :description="$project->description"
        :back-url="route('projects.index')" back-label="My projects" />
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @include('projects._status-tracker', ['project' => $project])

    <div class="card mb-4" aria-labelledby="customer-project-requirements-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-requirements-heading">Project requirements</h2>
        </div>
        <div class="card-body">
            @if ($project->requirements_notes)
                <p class="mb-3" style="white-space: pre-line">{{ $project->requirements_notes }}</p>
            @endif
            <h3 class="h6">Checklist</h3>
            @forelse ($project->requirements as $requirement)
                <div class="d-flex align-items-start gap-2 py-2 border-bottom">
                    <i class="bi {{ $requirement->is_completed ? 'bi-check-square text-success' : 'bi-square text-body-secondary' }} mt-1" aria-hidden="true"></i>
                    <span @class(['text-decoration-line-through text-body-secondary' => $requirement->is_completed])>{{ $requirement->requirement }}</span>
                    <span class="visually-hidden">{{ $requirement->is_completed ? 'Complete' : 'Incomplete' }}</span>
                </div>
            @empty
                @unless ($project->requirements_notes)
                    <p class="text-body-secondary mb-0">No project requirements have been added yet.</p>
                @endunless
            @endforelse
        </div>
    </div>

    <div class="card mb-4" aria-labelledby="customer-project-schedule-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-schedule-heading">Project schedule</h2>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($project->events as $event)
                <article class="list-group-item px-3 py-3">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <h3 class="h6 mb-0">{{ $event->title }}</h3>
                        <span class="badge text-bg-light border">{{ \App\Models\Event::TYPES[$event->event_type] ?? 'Event' }}</span>
                    </div>
                    <p class="small text-body-secondary mt-2 mb-1">
                        {{ $event->starts_at->format('D, M j, Y · g:i A') }}
                        @if ($event->ends_at) – {{ $event->ends_at->format('g:i A') }}@endif
                    </p>
                    @if ($event->location)<p class="small text-body-secondary mb-1">{{ $event->location }}</p>@endif
                    @if ($event->description)<p class="mb-0">{{ $event->description }}</p>@endif
                </article>
            @empty
                <p class="list-group-item text-body-secondary mb-0">No scheduled project events yet.</p>
            @endforelse
        </div>
    </div>

    <div class="card mb-4" aria-labelledby="customer-project-flowcharts-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-flowcharts-heading">Flow charts &amp; SOPs</h2>
        </div>
        <div class="card-body">
            @forelse ($project->flowCharts as $flowChart)
                @php
                    $flowSteps = collect($flowChart->steps ?? []);
                    $stepsById = $flowSteps->keyBy('id');
                @endphp
                <article @class(['pb-3', 'mb-3 border-bottom' => !$loop->last])>
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                        <div>
                            <h3 class="h6 mb-1">{{ $flowChart->title }}</h3>
                            @if ($flowChart->subject_name)
                                <p class="small text-body-secondary mb-0">{{ $flowChart->subject_name }}</p>
                            @endif
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge text-bg-light border">{{ $flowChart->categoryLabel() }}</span>
                            <button class="btn btn-sm btn-outline-primary" type="button"
                                data-bs-toggle="modal" data-bs-target="#customer-flowchart-{{ $flowChart->id }}">
                                <i class="bi bi-diagram-3 me-1" aria-hidden="true"></i>View flow chart
                            </button>
                        </div>
                    </div>
                    @if ($flowChart->description)
                        <p class="small mt-2 mb-2">{{ $flowChart->description }}</p>
                    @endif
                    @if ($flowSteps->isNotEmpty())
                        <ol class="list-group list-group-numbered mt-3">
                            @foreach ($flowSteps as $step)
                                <li class="list-group-item">
                                    <span class="badge text-bg-light border me-2">{{ ucfirst($step['kind'] ?? 'step') }}</span>
                                    <span class="fw-semibold">{{ $step['label'] ?? 'Untitled step' }}</span>
                                    @php
                                        $nextSteps = collect($step['connections'] ?? [])
                                            ->map(fn ($id) => $stepsById->get($id)['label'] ?? null)
                                            ->filter();
                                    @endphp
                                    @if ($nextSteps->isNotEmpty())
                                        <div class="small text-body-secondary mt-1">Next: {{ $nextSteps->join(', ') }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <p class="small text-body-secondary mt-2 mb-0">No steps have been recorded for this flow chart.</p>
                    @endif
                </article>
                <div class="modal fade" id="customer-flowchart-{{ $flowChart->id }}" tabindex="-1"
                    aria-labelledby="customer-flowchart-title-{{ $flowChart->id }}" aria-hidden="true"
                    data-customer-flowchart-modal>
                    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <div>
                                    <h2 class="modal-title h5" id="customer-flowchart-title-{{ $flowChart->id }}">{{ $flowChart->title }}</h2>
                                    @if ($flowChart->description)
                                        <p class="small text-body-secondary mb-0 mt-1">{{ $flowChart->description }}</p>
                                    @endif
                                </div>
                                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                @if ($flowSteps->isNotEmpty())
                                    <div class="flow-chart-viewport" data-customer-flowchart>
                                        <div class="flow-chart-canvas">
                                            <svg class="flow-chart-wires" aria-hidden="true">
                                                <defs>
                                                    <marker id="customer-flowchart-arrow-{{ $flowChart->id }}" viewBox="0 0 10 10"
                                                        markerWidth="12" markerHeight="12" refX="10" refY="5"
                                                        orient="auto" markerUnits="userSpaceOnUse">
                                                        <path d="M 0 0 L 10 5 L 0 10 z"></path>
                                                    </marker>
                                                </defs>
                                            </svg>
                                            @foreach ($flowSteps as $index => $step)
                                                <article class="flow-chart-node-card flow-chart-node-{{ $step['kind'] ?? 'page' }}"
                                                    data-node-id="{{ $step['id'] ?? $index }}"
                                                    data-node-index="{{ $index }}"
                                                    data-connections="{{ json_encode($step['connections'] ?? []) }}"
                                                    data-connection-sides="{{ json_encode($step['connection_sides'] ?? []) }}"
                                                    data-position-x="{{ $step['x'] ?? '' }}"
                                                    data-position-y="{{ $step['y'] ?? '' }}">
                                                    <span class="flow-chart-node-kind">{{ ($step['kind'] ?? 'step') === 'page' && ! $flowChart->isWebsite() ? 'step' : ($step['kind'] ?? 'step') }}</span>
                                                    <strong>{{ $step['label'] ?? 'Untitled step' }}</strong>
                                                </article>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <p class="text-body-secondary mb-0">No steps have been recorded for this flow chart.</p>
                                @endif
                            </div>
                            <div class="modal-footer">
                                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-body-secondary mb-0">No flow charts or SOPs have been linked to this project.</p>
            @endforelse
        </div>
    </div>

    <div class="card mb-4" aria-labelledby="customer-project-technologies-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-technologies-heading">Project technology stack</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 table-bordered">
                <thead><tr><th>Technology</th><th>Version</th><th>Notes</th></tr></thead>
                <tbody>
                    @forelse ($project->technologyStack as $technology)
                        <tr>
                            <th scope="row">{{ $technology->name }}</th>
                            <td>{{ $technology->version ?: '—' }}</td>
                            <td>{{ $technology->notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-body-secondary py-4">No technologies have been recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mb-4" aria-labelledby="customer-project-parts-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-parts-heading">Parts &amp; hardware</h2>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($project->inventoryParts as $part)
                <article class="list-group-item">
                    <h3 class="h6 mb-1">{{ $part->name }}</h3>
                    <p class="small text-body-secondary mb-0">{{ $part->pivot->quantity }} {{ \Illuminate\Support\Str::plural('unit', $part->pivot->quantity) }} recommended</p>
                    @if ($part->description)<p class="small mt-2 mb-0">{{ $part->description }}</p>@endif
                </article>
            @empty
                @if ($project->estimateItems->where('category', 'hardware')->isEmpty())
                    <p class="list-group-item text-body-secondary mb-0">No parts or hardware have been recommended.</p>
                @endif
            @endforelse
            @foreach ($project->estimateItems->where('category', 'hardware') as $item)
                <article class="list-group-item">
                    <h3 class="h6 mb-1">{{ $item->description }}</h3>
                    <p class="small text-body-secondary mb-0">{{ $item->quantity }} {{ \Illuminate\Support\Str::plural('unit', $item->quantity) }} recommended · custom project part</p>
                </article>
            @endforeach
        </div>
    </div>

    <div class="card mb-4" aria-labelledby="customer-project-costs-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-costs-heading">Software &amp; other project costs</h2>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($project->estimateItems->where('category', '!=', 'hardware') as $item)
                <article class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <span class="badge text-bg-light border">{{ ucfirst($item->category) }}</span>
                        <span class="fw-semibold ms-2">{{ $item->description }}</span>
                        <div class="small text-body-secondary mt-1">{{ $item->quantity }} × RM {{ number_format((float) $item->unit_price, 2) }}</div>
                    </div>
                    <strong>RM {{ number_format($item->line_total, 2) }}</strong>
                </article>
            @empty
                <p class="list-group-item text-body-secondary mb-0">No software or other project costs have been recorded.</p>
            @endforelse
        </div>
    </div>

    <div class="card mb-4" aria-labelledby="customer-project-assignees-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-assignees-heading">Assigned people</h2>
        </div>
        <div class="card-body">
            @forelse ($project->assignees as $assignee)
                <span class="badge text-bg-light border me-1 mb-1">{{ $assignee->name }}</span>
            @empty
                <p class="text-body-secondary mb-0">No people are currently assigned to this project.</p>
            @endforelse
        </div>
    </div>

    @php
        $ganttTasks = $project->tasks->flatMap(fn ($task) => collect([$task])->concat($task->subtasks))->values();
        $datedGanttTasks = $ganttTasks->filter(fn ($task) => $task->start_date || $task->due_date);
        $ganttStart = $datedGanttTasks->map(fn ($task) => $task->start_date ?? $task->due_date)
            ->sortBy(fn ($date) => $date->timestamp)->first();
        $ganttEnd = $datedGanttTasks->map(fn ($task) => $task->due_date ?? $task->start_date)
            ->sortByDesc(fn ($date) => $date->timestamp)->first();
        $ganttDays = $ganttStart && $ganttEnd ? max(1, (int) $ganttStart->diffInDays($ganttEnd) + 1) : 0;
    @endphp
    <div class="card mb-4" aria-labelledby="customer-project-gantt-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-gantt-heading">Project roadmap</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 table-bordered">
                <thead><tr><th>Task</th><th>Status</th><th>Schedule</th></tr></thead>
                <tbody>
                    @forelse ($ganttTasks as $task)
                        @php
                            $barStart = $task->start_date ?? $task->due_date;
                            $barEnd = $task->due_date ?? $task->start_date;
                            $barOffset = $barStart && $ganttStart ? (int) $ganttStart->diffInDays($barStart) : 0;
                            $barDuration = $barStart && $barEnd ? (int) $barStart->diffInDays($barEnd) + 1 : 0;
                            $barWidth = $ganttDays > 0 ? max(1, $barDuration / $ganttDays * 100) : 0;
                            $barLeft = $ganttDays > 0 ? $barOffset / $ganttDays * 100 : 0;
                        @endphp
                        <tr>
                            <th scope="row">
                                @if ($task->parent_task_id)<span class="text-body-secondary me-1" aria-hidden="true">↳</span>@endif
                                {{ $task->title }}
                            </th>
                            <td><x-status-badge :status="$task->status" :label="\App\Models\Task::STATUSES[$task->status] ?? $task->status" /></td>
                            <td style="min-width: 240px;">
                                @if ($barStart && $barEnd && $ganttDays > 0)
                                    <div class="position-relative bg-body-tertiary rounded" style="height: 1.5rem;">
                                        <div class="position-absolute top-0 h-100 rounded bg-{{ \App\Support\StatusBadge::colorClass($task->status) }}"
                                            style="left: {{ number_format($barLeft, 3, '.', '') }}%; width: {{ number_format(min($barWidth, 100 - $barLeft), 3, '.', '') }}%;"
                                            title="{{ $barStart->format('M j, Y') }} – {{ $barEnd->format('M j, Y') }}"></div>
                                    </div>
                                    <span class="small text-body-secondary">{{ $barStart->format('M j') }}–{{ $barEnd->format('M j, Y') }}</span>
                                @else
                                    <span class="small text-body-secondary">Unscheduled</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-body-secondary py-4">No tasks are available for the project schedule.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mb-4" aria-labelledby="customer-project-tasks-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-tasks-heading">Tasks</h2>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($project->tasks as $task)
                <article class="list-group-item">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                        <h3 class="h6 mb-0">{{ $task->title }}</h3>
                        <x-status-badge :status="$task->status" :label="\App\Models\Task::STATUSES[$task->status] ?? $task->status" />
                    </div>
                    @if ($task->description)<p class="small text-body-secondary mt-2 mb-2">{{ $task->description }}</p>@endif
                    <div class="d-flex flex-wrap gap-2 small text-body-secondary">
                        <span>{{ \App\Models\Task::PRIORITIES[$task->priority] ?? ucfirst($task->priority) }} priority</span>
                        @if ($task->start_date)<span>Starts {{ $task->start_date->format('M j, Y') }}</span>@endif
                        @if ($task->due_date)<span>Due {{ $task->due_date->format('M j, Y') }}</span>@endif
                        @if ($task->assignees->isNotEmpty())<span>Assigned to {{ $task->assignees->pluck('name')->join(', ') }}</span>@endif
                    </div>
                    @if ($task->subtasks->isNotEmpty())
                        <ul class="list-group list-group-flush mt-3">
                            @foreach ($task->subtasks as $subtask)
                                <li class="list-group-item px-0">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="text-body-secondary" aria-hidden="true">↳</span>
                                        <span class="fw-semibold">{{ $subtask->title }}</span>
                                        <x-status-badge :status="$subtask->status" :label="\App\Models\Task::STATUSES[$subtask->status] ?? $subtask->status" />
                                        @if ($subtask->assignees->isNotEmpty())
                                            <span class="small text-body-secondary">Assigned to {{ $subtask->assignees->pluck('name')->join(', ') }}</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @empty
                <p class="list-group-item text-body-secondary mb-0">No project tasks have been added yet.</p>
            @endforelse
        </div>
    </div>

    <div class="card mb-4" aria-labelledby="customer-project-approvals-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-approvals-heading">Approvals</h2>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($project->approvals as $approval)
                <article class="list-group-item">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div>
                            <h3 class="h6 mb-1">{{ $approval->title }}</h3>
                            <span class="badge text-bg-light border">{{ ucfirst(str_replace('_', ' ', $approval->type)) }}</span>
                        </div>
                        <span class="badge text-bg-light border">{{ str_replace('_', ' ', ucfirst($approval->status)) }}</span>
                    </div>
                    @if ($approval->description)<p class="mt-2 mb-2">{{ $approval->description }}</p>@endif
                    @if ($approval->customer_response)<p class="small mb-2"><strong>Response:</strong> {{ $approval->customer_response }}</p>@endif
                    @if ($approval->requires_signature && $approval->status === 'approved')
                        <p class="small text-success mt-2 mb-0">
                            Signed by {{ $approval->signer_name ?: $approval->respondedBy?->name ?: 'client' }}
                            @if ($approval->responded_at) on {{ $approval->responded_at->format('M j, Y g:i A') }}@endif
                        </p>
                        @if ($approval->signature_path)
                            <img class="img-fluid border rounded mt-2" style="max-width: 400px"
                                src="{{ route('projects.enhancements.approvals.signature', [$project, $approval]) }}"
                                alt="Signature from {{ $approval->signer_name ?: 'the client' }}">
                        @endif
                    @endif
                    @if ($approval->status === 'pending')
                        <form method="POST" action="{{ route('projects.enhancements.approvals.respond', [$project, $approval]) }}"
                            class="row g-2 mt-2" @if ($approval->requires_signature) data-signature-form @endif>
                            @csrf @method('PATCH')
                            <div class="col-md-4">
                                <select class="form-select form-select-sm" name="status" required
                                    @if ($approval->requires_signature) data-signature-status @endif>
                                    <option value="approved">Approve</option>
                                    <option value="changes_requested">Request changes</option>
                                    <option value="rejected">Reject</option>
                                </select>
                            </div>
                            @if ($approval->requires_signature)
                                <div class="col-md-4">
                                    <label class="visually-hidden" for="approval-signer-{{ $approval->id }}">Authorized signatory name</label>
                                    <input class="form-control form-control-sm" id="approval-signer-{{ $approval->id }}"
                                        name="signer_name" maxlength="180" placeholder="Authorized signatory (required to approve)"
                                        data-signature-name>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="acceptance_confirmed" value="1"
                                            id="approval-confirm-{{ $approval->id }}" data-signature-confirm>
                                        <label class="form-check-label small" for="approval-confirm-{{ $approval->id }}">
                                            I am authorized to approve this document or handover on behalf of the client.
                                        </label>
                                    </div>
                                    <div class="form-text">Draw your signature using touch or a mouse, or upload an image of it. Review the preview before approving. Your name, signature, customer account, and response time will be recorded; this is not a certified digital-signature service.</div>
                                </div>
                                <div class="col-12" data-signature-editor>
                                    <label class="form-label small mb-1" for="approval-canvas-{{ $approval->id }}">Draw your signature</label>
                                    <canvas id="approval-canvas-{{ $approval->id }}" width="800" height="240"
                                        class="border rounded w-100" style="max-width: 800px; touch-action: none; background: #fff"
                                        aria-label="Draw your signature here"></canvas>
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-signature-clear>Clear signature</button>
                                        <label class="btn btn-sm btn-outline-secondary mb-0" for="approval-image-{{ $approval->id }}">Upload signature image</label>
                                        <input class="visually-hidden" id="approval-image-{{ $approval->id }}" type="file"
                                            accept="image/png,image/jpeg,image/webp" data-signature-upload>
                                    </div>
                                    <div class="form-text">PNG, JPG or WebP. The image is fitted to the signature area.</div>
                                    <input type="hidden" name="signature_data" data-signature-data>
                                    <button class="btn btn-sm btn-primary mt-2" type="button" data-signature-preview>Preview signature</button>
                                </div>
                                <div class="col-12 d-none" data-signature-review>
                                    <p class="small fw-semibold mb-1">Review your signature</p>
                                    <img class="img-fluid border rounded d-block" style="max-width: 400px"
                                        alt="Preview of your signature" data-signature-preview-image>
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-signature-edit>Edit signature</button>
                                        <button class="btn btn-sm btn-primary" type="submit" data-signature-approve>Approve with this signature</button>
                                    </div>
                                </div>
                            @endif
                            <div class="col-md-{{ $approval->requires_signature ? 10 : 6 }}">
                                <label class="visually-hidden" for="approval-response-{{ $approval->id }}">Comment</label>
                                <input class="form-control form-control-sm" id="approval-response-{{ $approval->id }}" name="customer_response" placeholder="Comment (optional)">
                            </div>
                            <div class="col-md-2" @if ($approval->requires_signature) data-signature-submit @endif>
                                <button class="btn btn-sm btn-primary w-100">Submit response</button>
                            </div>
                        </form>
                    @endif
                </article>
            @empty
                <p class="list-group-item text-body-secondary mb-0">No approvals are pending or previously submitted.</p>
            @endforelse
        </div>
    </div>

    <div class="card mb-4" aria-labelledby="customer-project-documents-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-documents-heading">Project documents</h2>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($project->projectDocuments as $document)
                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2"
                    href="{{ route('projects.enhancements.documents.download', [$project, $document]) }}">
                    <span>
                        <strong>{{ $document->title }}</strong>
                        <span class="badge text-bg-light border ms-1">{{ ucfirst($document->category) }}</span>
                    </span>
                    <i class="bi bi-download" aria-hidden="true"></i>
                </a>
            @empty
                <p class="list-group-item text-body-secondary mb-0">No documents have been shared yet.</p>
            @endforelse
        </div>
    </div>

    <div class="card mb-4" aria-labelledby="customer-project-revisions-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-revisions-heading">Request a revision</h2>
        </div>
        <div class="card-body">
            <p class="small text-body-secondary">Describe the change you would like and attach reference images if helpful. Requests outside the agreed scope or included revision rounds may need a separate quote.</p>
            <form method="POST" action="{{ route('projects.enhancements.revision-requests.store', $project) }}" enctype="multipart/form-data">
                @csrf
                <label class="form-label" for="revision-description">Revision details</label>
                <textarea class="form-control mb-3" id="revision-description" name="description" rows="4" maxlength="5000" placeholder="Tell us what you would like changed and where.">{{ old('description') }}</textarea>
                <label class="form-label" for="revision-photos">Reference images (optional, up to 8)</label>
                <input class="form-control mb-3" id="revision-photos" name="photos[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
                <div class="form-text mb-3">JPG, PNG or WebP; maximum 10 MB per image. Provide either written details or at least one image.</div>
                <button class="btn btn-primary" type="submit">Submit revision request</button>
            </form>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($project->revisionRequests as $revisionRequest)
                <article class="list-group-item">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                        <strong>Request submitted {{ $revisionRequest->created_at->format('M j, Y g:i A') }}</strong>
                        <span class="badge text-bg-light border">{{ \App\Models\ProjectRevisionRequest::STATUSES[$revisionRequest->status] ?? $revisionRequest->status }}</span>
                    </div>
                    @if ($revisionRequest->description)<p class="text-pre-line mb-2">{{ $revisionRequest->description }}</p>@endif
                    @if ($revisionRequest->attachments->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            @foreach ($revisionRequest->attachments as $attachment)
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('projects.enhancements.revision-requests.attachments.show', [$project, $revisionRequest, $attachment]) }}">
                                    <i class="bi bi-image me-1" aria-hidden="true"></i>{{ $attachment->original_name }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                    @if ($revisionRequest->staff_response)
                        <div class="alert alert-light border mb-0"><strong>Project team response:</strong><p class="text-pre-line mb-0 mt-1">{{ $revisionRequest->staff_response }}</p></div>
                    @endif
                </article>
            @empty
                <p class="list-group-item text-body-secondary mb-0">No revision requests have been submitted yet.</p>
            @endforelse
        </div>
    </div>

    <div class="card mb-4" aria-labelledby="customer-project-feedback-heading">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0" id="customer-project-feedback-heading">Service feedback</h2>
        </div>
        <div class="card-body">
            @php $existingFeedback = $project->feedback->first(); @endphp
            <form method="POST" action="{{ route('projects.enhancements.feedback.store', $project) }}">
                @csrf
                <label class="form-label" for="project-feedback-rating">Rating</label>
                <select class="form-select mb-3" id="project-feedback-rating" name="rating" required>
                    @for ($rating = 5; $rating >= 1; $rating--)
                        <option value="{{ $rating }}" @selected(($existingFeedback?->rating ?? 5) === $rating)>{{ $rating }} - {{ $rating === 5 ? 'Excellent' : ($rating === 1 ? 'Poor' : 'Rating '.$rating) }}</option>
                    @endfor
                </select>
                <label class="form-label" for="project-feedback-comment">Comment</label>
                <textarea class="form-control mb-3" id="project-feedback-comment" name="comment" rows="3" maxlength="5000">{{ $existingFeedback?->comment }}</textarea>
                <button class="btn btn-primary">{{ $existingFeedback ? 'Update feedback' : 'Submit feedback' }}</button>
            </form>
        </div>
    </div>

    @include('projects._billing-documents', ['project' => $project, 'billingDocuments' => $billingDocuments, 'canManageBilling' => false])

    @if ($project->links->isNotEmpty())
        <div class="card mb-4" aria-labelledby="customer-project-links-heading">
            <div class="card-header bg-body">
                <h2 class="h5 mb-0" id="customer-project-links-heading">Project links</h2>
            </div>
            <div class="list-group list-group-flush">
                @foreach ($project->links as $link)
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2"
                        href="{{ $link->url }}" target="_blank" rel="noopener noreferrer">
                        <span>{{ $link->label }}</span>
                        <i class="bi bi-box-arrow-up-right text-body-secondary" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    (() => {
        document.querySelectorAll('[data-signature-form]').forEach((form) => {
            const canvas = form.querySelector('canvas');
            const context = canvas.getContext('2d');
            const status = form.querySelector('[data-signature-status]');
            const signerName = form.querySelector('[data-signature-name]');
            const acceptance = form.querySelector('[data-signature-confirm]');
            const editor = form.querySelector('[data-signature-editor]');
            const review = form.querySelector('[data-signature-review]');
            const previewButton = form.querySelector('[data-signature-preview]');
            const previewImage = form.querySelector('[data-signature-preview-image]');
            const signatureData = form.querySelector('[data-signature-data]');
            const normalSubmit = form.querySelector('[data-signature-submit]');
            const upload = form.querySelector('[data-signature-upload]');
            let drawing = false;
            let hasInk = false;
            let previewed = false;

            const clearCanvas = () => {
                context.fillStyle = '#fff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                hasInk = false;
                signatureData.value = '';
                previewed = false;
                review.classList.add('d-none');
                syncControls();
            };

            const syncControls = () => {
                const requiresSignature = status.value === 'approved';
                signerName.required = requiresSignature;
                acceptance.required = requiresSignature;
                editor.classList.toggle('d-none', !requiresSignature || previewed);
                review.classList.toggle('d-none', !requiresSignature || !previewed);
                normalSubmit.classList.toggle('d-none', requiresSignature);
            };

            const position = (event) => {
                const bounds = canvas.getBoundingClientRect();
                return {
                    x: (event.clientX - bounds.left) * canvas.width / bounds.width,
                    y: (event.clientY - bounds.top) * canvas.height / bounds.height,
                };
            };

            context.lineWidth = 3;
            context.lineCap = 'round';
            context.lineJoin = 'round';
            clearCanvas();

            canvas.addEventListener('pointerdown', (event) => {
                event.preventDefault();
                drawing = true;
                hasInk = true;
                canvas.setPointerCapture(event.pointerId);
                const point = position(event);
                context.beginPath();
                context.moveTo(point.x, point.y);
                context.lineTo(point.x + 0.1, point.y + 0.1);
                context.stroke();
            });
            canvas.addEventListener('pointermove', (event) => {
                if (!drawing) return;
                event.preventDefault();
                const point = position(event);
                context.lineTo(point.x, point.y);
                context.stroke();
            });
            const finishStroke = () => {
                drawing = false;
                context.beginPath();
            };
            canvas.addEventListener('pointerup', finishStroke);
            canvas.addEventListener('pointercancel', finishStroke);
            form.querySelector('[data-signature-clear]').addEventListener('click', clearCanvas);

            upload.addEventListener('change', () => {
                const file = upload.files[0];
                if (!file) return;
                if (file.type && !['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
                    window.alert('Choose a PNG, JPG, or WebP signature image.');
                    upload.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onerror = () => window.alert('The signature image could not be read. Please choose another image.');
                reader.onload = () => {
                    const image = new Image();
                    image.onerror = () => window.alert('The signature image could not be opened. Please choose another image.');
                    image.onload = () => {
                        context.fillStyle = '#fff';
                        context.fillRect(0, 0, canvas.width, canvas.height);
                        const scale = Math.min(canvas.width / image.width, canvas.height / image.height);
                        const width = image.width * scale;
                        const height = image.height * scale;
                        context.drawImage(image, (canvas.width - width) / 2, (canvas.height - height) / 2, width, height);
                        hasInk = true;
                        previewed = false;
                        signatureData.value = '';
                        review.classList.add('d-none');
                        syncControls();
                    };
                    image.src = reader.result;
                };
                reader.readAsDataURL(file);
            });

            previewButton.addEventListener('click', () => {
                if (!form.reportValidity()) return;
                if (!hasInk) {
                    window.alert('Draw your signature or upload an image before previewing it.');
                    return;
                }
                signatureData.value = canvas.toDataURL('image/png');
                previewImage.src = signatureData.value;
                previewed = true;
                syncControls();
            });
            form.querySelector('[data-signature-edit]').addEventListener('click', () => {
                previewed = false;
                signatureData.value = '';
                syncControls();
            });
            status.addEventListener('change', () => {
                previewed = false;
                signatureData.value = '';
                syncControls();
            });
            syncControls();
        });
    })();
</script>
<script>
    (() => {
        const sideVector = {
            top: { x: 0, y: -1 },
            bottom: { x: 0, y: 1 },
            left: { x: -1, y: 0 },
            right: { x: 1, y: 0 },
        };
        const oppositeSide = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' };

        document.querySelectorAll('[data-customer-flowchart-modal]').forEach((modal) => {
            modal.addEventListener('shown.bs.modal', () => {
                const viewport = modal.querySelector('[data-customer-flowchart]');
                if (!viewport) return;

                const canvas = viewport.querySelector('.flow-chart-canvas');
                const svg = canvas.querySelector('.flow-chart-wires');
                const nodes = [...canvas.querySelectorAll('.flow-chart-node-card')];
                if (!nodes.length) return;

                const connections = new Map(nodes.map((node) => [
                    node.dataset.nodeId,
                    JSON.parse(node.dataset.connections || '[]'),
                ]));
                const connectionSides = new Map(nodes.map((node) => [
                    node.dataset.nodeId,
                    JSON.parse(node.dataset.connectionSides || '{}'),
                ]));
                const levels = new Map();
                const incoming = new Map(nodes.map((node) => [node.dataset.nodeId, 0]));
                connections.forEach((targets) => targets.forEach((targetId) => {
                    if (incoming.has(targetId)) incoming.set(targetId, incoming.get(targetId) + 1);
                }));
                const placeComponent = (start) => {
                    if (levels.has(start.dataset.nodeId)) return;
                    const queue = [start];
                    levels.set(start.dataset.nodeId, 0);
                    for (let index = 0; index < queue.length; index += 1) {
                        const source = queue[index];
                        (connections.get(source.dataset.nodeId) || []).forEach((targetId) => {
                            if (levels.has(targetId)) return;
                            if (!nodes.some((node) => node.dataset.nodeId === targetId)) return;
                            levels.set(targetId, levels.get(source.dataset.nodeId) + 1);
                            queue.push(nodes.find((node) => node.dataset.nodeId === targetId));
                        });
                    }
                };

                nodes.filter((node) => incoming.get(node.dataset.nodeId) === 0).forEach(placeComponent);
                nodes.forEach(placeComponent);

                const rows = new Map();
                nodes.forEach((node) => {
                    const level = levels.get(node.dataset.nodeId);
                    if (!rows.has(level)) rows.set(level, []);
                    rows.get(level).push(node);
                });
                let width = Math.max(viewport.clientWidth - 2, ...[...rows.values()].map((row) => row.length * 250 + 80));
                rows.forEach((row, level) => {
                    const rowWidth = row.length * 250;
                    const startX = Math.max(40, (width - rowWidth) / 2);
                    row.forEach((node, index) => {
                        node.style.left = node.dataset.positionX !== ''
                            ? `${Number(node.dataset.positionX)}px`
                            : `${startX + index * 250}px`;
                        node.style.top = node.dataset.positionY !== ''
                            ? `${Number(node.dataset.positionY)}px`
                            : `${40 + level * 340}px`;
                    });
                });

                width = Math.max(width, ...nodes.map((node) => node.offsetLeft + node.offsetWidth + 40));
                const height = Math.max(220, ...nodes.map((node) => node.offsetTop + node.offsetHeight + 40));
                canvas.style.width = `${width}px`;
                canvas.style.height = `${height}px`;
                svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
                svg.setAttribute('width', width);
                svg.setAttribute('height', height);
                svg.querySelectorAll('.flow-chart-wire').forEach((wire) => wire.remove());

                nodes.forEach((source) => {
                    (connections.get(source.dataset.nodeId) || []).forEach((targetId) => {
                        const target = nodes.find((node) => node.dataset.nodeId === targetId);
                        if (!target) return;
                        const dx = target.offsetLeft + target.offsetWidth / 2 - (source.offsetLeft + source.offsetWidth / 2);
                        const dy = target.offsetTop + target.offsetHeight / 2 - (source.offsetTop + source.offsetHeight / 2);
                        const savedSides = connectionSides.get(source.dataset.nodeId)[targetId];
                        const sourceSide = (typeof savedSides === 'object' ? savedSides?.source : savedSides)
                            || (Math.abs(dx) > Math.abs(dy) ? (dx >= 0 ? 'right' : 'left') : (dy >= 0 ? 'bottom' : 'top'));
                        const targetSide = (typeof savedSides === 'object' ? savedSides?.target : null) || oppositeSide[sourceSide];
                        const sourceVector = sideVector[sourceSide];
                        const targetVector = sideVector[targetSide];
                        if (!sourceVector || !targetVector) return;
                        const sourceX = source.offsetLeft + source.offsetWidth / 2 + sourceVector.x * source.offsetWidth / 2;
                        const sourceY = source.offsetTop + source.offsetHeight / 2 + sourceVector.y * source.offsetHeight / 2;
                        const targetX = target.offsetLeft + target.offsetWidth / 2 + targetVector.x * (target.offsetWidth / 2 + 9);
                        const targetY = target.offsetTop + target.offsetHeight / 2 + targetVector.y * (target.offsetHeight / 2 + 9);
                        const control = Math.max(40, Math.min(150, Math.hypot(targetX - sourceX, targetY - sourceY) * 0.45));
                        const wire = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                        wire.setAttribute('class', 'flow-chart-wire');
                        wire.setAttribute('d', `M ${sourceX} ${sourceY} C ${sourceX + sourceVector.x * control} ${sourceY + sourceVector.y * control}, ${targetX + targetVector.x * control} ${targetY + targetVector.y * control}, ${targetX} ${targetY}`);
                        wire.setAttribute('marker-end', `url(#customer-flowchart-arrow-${modal.id.replace('customer-flowchart-', '')})`);
                        svg.append(wire);
                    });
                });
            });
        });
    })();
</script>
@endpush
