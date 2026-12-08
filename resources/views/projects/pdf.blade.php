<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $project->name }} - Project Details</title>
    <style>
        body { font-family: sans-serif; font-size: 10pt; line-height: 1.45; color: #263746; }
        h1 { font-size: 20pt; margin-bottom: 4pt; color: #173b57; }
        h2 { font-size: 14pt; margin: 20pt 0 8pt; border-bottom: 1px solid #aebdca; padding-bottom: 4pt; color: #173b57; }
        h3 { font-size: 11pt; margin-bottom: 4pt; color: #264f6d; }
        p { margin: 4pt 0; }
        table { width: 100%; border-collapse: collapse; margin: 6pt 0 12pt; }
        th, td { border: 1px solid #cbd5df; text-align: left; padding: 5pt; vertical-align: top; }
        th { background: #edf3f7; color: #173b57; }
        .muted { color: #657789; }
        .report-cover { height: 215mm; padding: 15mm; border-top: 8pt solid #f34303; }
        .cover-kicker { margin-top: 28mm; color: #f34303; font-size: 10pt; font-weight: bold; letter-spacing: 2pt; text-transform: uppercase; }
        .cover-title { margin: 12pt 0; color: #173b57; font-size: 30pt; line-height: 1.15; }
        .cover-project { margin: 18pt 0 6pt; color: #264f6d; font-size: 18pt; }
        .cover-description { max-width: 145mm; color: #657789; font-size: 12pt; }
        .cover-meta { margin-top: 35mm; padding-top: 10pt; border-top: 1px solid #cbd5df; color: #526579; font-size: 9pt; }
        .section-cover { height: 190mm; padding: 45mm 16mm 15mm; page-break-inside: avoid; }
        .section-kicker { color: #f34303; font-size: 10pt; font-weight: bold; letter-spacing: 2pt; }
        .section-cover h1 { margin: 12pt 0; font-size: 30pt; }
        .section-cover > p:not(.section-kicker):not(.section-project) { color: #657789; font-size: 12pt; }
        .section-cover-rule { width: 48mm; margin: 20pt 0; border-top: 3pt solid #f34303; }
        .section-project { color: #526579; font-size: 10pt; }
        .figure-caption { margin: 5pt 0 12pt; color: #526579; font-size: 8.5pt; text-align: center; }
        .project-gantt-chart { display: inline; }
        .flow-chart-diagram { display: inline; margin-top: 8pt; }
    </style>
</head>
<body>
    @php
        $sectionTitles = [
            'overview' => ['Project overview', 'Project purpose, status, and key context.'],
            'proposal' => ['Project proposal', 'Objectives, recommended solution, scope, and visual concepts.'],
            'planning' => ['Planning and requirements', 'Project brief, requirements, delivery modules, milestones, and quality checks.'],
            'handover' => ['Client handover', 'Delivery readiness, handover materials, and client sign-off.'],
            'contracts' => ['Contracts and approvals', 'Agreement records, approval status, and supporting files.'],
            'links' => ['Project links', 'Reference destinations associated with the work.'],
            'photos' => ['Project photos and references', 'Supporting visual evidence and project references.'],
            'requirements' => ['Requirements register', 'Recorded project requirements and delivery notes.'],
            'customers' => ['Project stakeholders', 'Customer and account records linked to the project.'],
            'technology_stack' => ['Technology stack', 'Tools, platforms, and versions planned for delivery.'],
            'estimates' => ['Project estimates', 'Recorded software, hardware, and other cost estimates.'],
            'schedule' => ['Project schedule', 'Scheduled project events and review points.'],
            'gantt' => ['Project roadmap', 'Task timing and planned delivery sequence.'],
            'flowcharts' => ['Flow charts and SOPs', 'Process diagrams and standard operating procedures.'],
        ];
        $sectionSequence = collect(array_keys($sectionTitles))
            ->filter(fn (string $section): bool => in_array($section, $sections, true))
            ->values();
        $sectionNumbers = $sectionSequence->mapWithKeys(fn (string $section, int $index): array => [$section => $index + 1]);
        $reportTitle = $reportTitle ?? (
            in_array('planning', $sections, true)
            && (in_array('handover', $sections, true) || in_array('contracts', $sections, true))
                ? 'Project Planning & Delivery Report'
                : 'Project Report'
        );
    @endphp

    <div class="report-cover">
        <p class="cover-kicker">Project report</p>
        <h1 class="cover-title">{{ $reportTitle }}</h1>
        <p class="cover-project">{{ $project->name }}</p>
        <p class="cover-description">{{ $project->description ?: 'Planning, delivery, and project reference document.' }}</p>
        <div class="cover-meta">
            <p><strong>Project status:</strong> {{ $project->planning_status_label }}</p>
            <p><strong>Prepared:</strong> {{ now()->format('F j, Y') }}</p>
            <p><strong>Reporting period:</strong> {{ $project->start_date?->format('M j, Y') ?? 'Not set' }} – {{ $project->target_end_date?->format('M j, Y') ?? 'Not set' }}</p>
            <p class="muted">Prepared for project planning, review, and delivery coordination.</p>
        </div>
    </div>

    @if (in_array('overview', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['overview'], 'title' => $sectionTitles['overview'][0], 'subtitle' => $sectionTitles['overview'][1]])
        <h2>Project overview</h2>
        <p>{{ $project->description ?: 'No project description provided.' }}</p>
        <p><strong>Created:</strong> {{ $project->created_at?->format('F j, Y') ?? '—' }}</p>
    @endif

    @if (in_array('proposal', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['proposal'], 'title' => $sectionTitles['proposal'][0], 'subtitle' => $sectionTitles['proposal'][1]])
        <h2>Project proposal</h2>
        @foreach ([
            'Business background' => $project->business_background,
            'Objectives' => $project->objectives,
            'Proposed solution' => $project->proposed_solution,
            'Included scope' => $project->scope_in,
            'Excluded scope' => $project->scope_out,
        ] as $label => $content)
            @if ($content)<p><strong>{{ $label }}:</strong><br>{{ $content }}</p>@endif
        @endforeach
        @include('projects._website-concept-preview', [
            'project' => $project,
            'proposalText' => $project->proposed_solution,
            'chapterNumber' => $sectionNumbers['proposal'],
        ])
    @endif

    @if (in_array('planning', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['planning'], 'title' => $sectionTitles['planning'][0], 'subtitle' => $sectionTitles['planning'][1]])
        <h2>Project planning brief</h2>
        <p><strong>Status:</strong> {{ $project->planning_status_label }}</p>
        <p><strong>Target:</strong> {{ $project->start_date?->format('M j, Y') ?? 'Not set' }} – {{ $project->target_end_date?->format('M j, Y') ?? 'Not set' }}</p>
        <p><strong>Budget:</strong> {{ $project->budget !== null ? 'RM '.number_format((float) $project->budget, 2) : 'Not set' }}</p>
        @foreach ([
            'Business background' => $project->business_background,
            'User roles and responsibilities' => $project->user_roles,
            'Objectives' => $project->objectives,
            'Problem statement' => $project->problem_statement,
            'Proposed solution' => $project->proposed_solution,
            'In scope' => $project->scope_in,
            'Out of scope' => $project->scope_out,
        ] as $label => $content)
            @if ($content)<p><strong>{{ $label }}:</strong><br>{{ $content }}</p>@endif
        @endforeach

        <h3>Requirements and acceptance criteria</h3>
        @if ($project->requirements->isEmpty())
            <p class="muted">No structured requirements have been recorded.</p>
        @else
            <table>
                <thead><tr><th>ID / Type</th><th>Requirement / User story</th><th>Priority / Status</th><th>Acceptance criteria</th><th>Module / Parent</th></tr></thead>
                <tbody>
                    @foreach ($project->requirements as $requirement)
                        <tr>
                            <td>{{ $requirement->code ?: '—' }}<br>{{ \App\Models\ProjectRequirement::TYPES[$requirement->requirement_type] ?? $requirement->requirement_type }}</td>
                            <td>{{ $requirement->requirement }}@if ($requirement->user_story)<br><span class="muted">{{ $requirement->user_story }}</span>@endif</td>
                            <td>{{ \App\Models\ProjectRequirement::PRIORITIES[$requirement->priority] ?? $requirement->priority }}<br>{{ \App\Models\ProjectRequirement::STATUSES[$requirement->status] ?? $requirement->status }}</td>
                            <td>{{ $requirement->acceptance_criteria ?: '—' }}</td>
                            <td>{{ $requirement->module?->name ?: '—' }}<br>Parent: {{ $requirement->parent?->code ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h3>Modules and features</h3>
        @forelse ($project->modules as $module)
            <p><strong>{{ $module->name }}</strong>@if ($module->description) — {{ $module->description }}@endif</p>
            @if ($module->features->isNotEmpty())
                <table>
                    <thead><tr><th>Feature</th><th>Priority</th><th>Status</th></tr></thead>
                    <tbody>@foreach ($module->features as $feature)<tr><td>{{ $feature->name }}@if ($feature->description)<br>{{ $feature->description }}@endif</td><td>{{ \App\Models\ProjectRequirement::PRIORITIES[$feature->priority] ?? $feature->priority }}</td><td>{{ \App\Models\ProjectRequirement::STATUSES[$feature->status] ?? $feature->status }}</td></tr>@endforeach</tbody>
                </table>
            @endif
        @empty
            <p class="muted">No modules have been defined.</p>
        @endforelse

        <h3>Roadmap and milestones</h3>
        @if ($project->milestones->isEmpty())
            <p class="muted">No project milestones have been planned.</p>
        @else
            <table>
                <thead><tr><th>Milestone</th><th>Dates</th><th>Status</th><th>Dependency</th><th>Deliverable</th></tr></thead>
                <tbody>@foreach ($project->milestones as $milestone)
                    <tr>
                        <td>{{ $milestone->name }}@if ($milestone->description)<br>{{ $milestone->description }}@endif</td>
                        <td>{{ $milestone->starts_on?->format('M j, Y') ?? '—' }} – {{ $milestone->due_on?->format('M j, Y') ?? '—' }}</td>
                        <td>{{ \App\Models\ProjectMilestone::STATUSES[$milestone->status] ?? $milestone->status }}</td>
                        <td>{{ $milestone->dependency?->name ?? '—' }}</td>
                        <td>{{ $milestone->deliverable ?? '—' }}</td>
                    </tr>
                @endforeach</tbody>
            </table>
        @endif

        <h3>Test cases and issues</h3>
        @if ($project->qualityItems->isEmpty())
            <p class="muted">No test cases or issues have been recorded.</p>
        @else
            <table>
                <thead><tr><th>Type / Title</th><th>Status</th><th>Priority / Severity</th><th>Expected / Actual</th><th>Related requirement / Resolution</th></tr></thead>
                <tbody>@foreach ($project->qualityItems as $item)
                    <tr>
                        <td>{{ \App\Models\ProjectQualityItem::KINDS[$item->kind] ?? $item->kind }}<br>{{ $item->title }}@if ($item->description)<br>{{ $item->description }}@endif</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $item->status)) }}</td>
                        <td>
                            {{ ucfirst($item->priority) }}
                            @if ($item->severity)
                                <br>{{ ucfirst($item->severity) }} severity
                            @endif
                        </td>
                        <td><strong>Expected:</strong> {{ $item->expected_result ?: '—' }}<br><strong>Actual:</strong> {{ $item->actual_result ?: '—' }}</td>
                        <td>{{ $item->requirement?->code ?? 'Unlinked' }}@if ($item->resolution)<br><strong>Resolution:</strong> {{ $item->resolution }}@endif</td>
                    </tr>
                @endforeach</tbody>
            </table>
        @endif
    @endif

    @if (in_array('handover', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['handover'], 'title' => $sectionTitles['handover'][0], 'subtitle' => $sectionTitles['handover'][1]])
        <h2>Client handover</h2>
        <p class="muted">Handover source files are embedded as attachments in this PDF. Staff-only documents remain marked as such; review visibility before sharing this export.</p>
        @php
            $handoverChecklists = $project->checklists->filter(
                fn ($checklist) => strcasecmp(trim($checklist->title), 'Client handover') === 0,
            );
            $handoverApproval = $project->approvals
                ->where('type', 'deliverable')
                ->where('title', 'Client handover acceptance')
                ->sortByDesc('id')
                ->first();
        @endphp
        @forelse ($handoverChecklists as $checklist)
            <h3>{{ $checklist->title }}</h3>
            <table>
                <thead><tr><th>Checklist item</th><th>Required</th><th>Status</th><th>Completed</th></tr></thead>
                <tbody>
                    @foreach ($checklist->items as $item)
                        <tr>
                            <td>{{ $item->title }}</td>
                            <td>{{ $item->is_required ? 'Yes' : 'No' }}</td>
                            <td>{{ $item->is_completed ? 'Complete' : 'Incomplete' }}</td>
                            <td>{{ $item->completed_at?->format('M j, Y g:i A') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @empty
            <p class="muted">No client handover checklist has been started.</p>
        @endforelse
        @if ($handoverDocuments->isNotEmpty())
            <h3>Handover documents</h3>
            <table>
                <thead><tr><th>Document</th><th>File attachment</th><th>Visibility</th><th>Expires</th></tr></thead>
                <tbody>
                    @foreach ($handoverDocuments as $document)
                        <tr>
                            <td>{{ $document->title }}</td>
                            <td>{{ $document->original_name }}</td>
                            <td>{{ $document->visible_to_customer ? 'Shared with client' : 'Staff only' }}</td>
                            <td>{{ $document->expires_at?->format('M j, Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <h3>Client sign-off</h3>
        @if ($handoverApproval)
            <p><strong>Status:</strong> {{ ucfirst(str_replace('_', ' ', $handoverApproval->status)) }}</p>
            @if ($handoverApproval->status === 'approved')
                <p><strong>Signed by:</strong> {{ $handoverApproval->signer_name ?: $handoverApproval->respondedBy?->name ?: 'Client' }}</p>
                <p><strong>Recorded:</strong> {{ $handoverApproval->responded_at?->format('F j, Y g:i A') ?? '—' }}</p>
            @endif
            @if ($handoverApproval->customer_response)
                <p><strong>Client response:</strong><br>{{ $handoverApproval->customer_response }}</p>
            @endif
        @else
            <p class="muted">Client sign-off has not been requested.</p>
        @endif
    @endif

    @if (in_array('contracts', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['contracts'], 'title' => $sectionTitles['contracts'][0], 'subtitle' => $sectionTitles['contracts'][1]])
        <h2>Contracts and approvals</h2>
        <p class="muted">Contract source files are embedded as attachments in this PDF. Staff-only documents remain marked as such; review visibility before sharing this export.</p>
        @if ($contractDocuments->isEmpty())
            <p class="muted">No contract documents have been uploaded for this project.</p>
        @else
            <table>
                <thead><tr><th>Contract</th><th>File attachment</th><th>Visibility</th><th>Approval</th></tr></thead>
                <tbody>
                    @foreach ($contractDocuments as $document)
                        @php
                            $contractApproval = $project->approvals
                                ->where('type', 'deliverable')
                                ->where('title', 'Contract approval: '.$document->title)
                                ->sortByDesc('id')
                                ->first();
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $document->title }}</strong>
                                @if ($document->document_date)<br>Document date: {{ $document->document_date->format('M j, Y') }}@endif
                                @if ($document->expires_at)<br>Expires: {{ $document->expires_at->format('M j, Y') }}@endif
                            </td>
                            <td>{{ $document->original_name }}</td>
                            <td>{{ $document->visible_to_customer ? 'Shared with client' : 'Staff only' }}</td>
                            <td>
                                @if ($contractApproval)
                                    {{ ucfirst(str_replace('_', ' ', $contractApproval->status)) }}
                                    @if ($contractApproval->status === 'approved')
                                        <br>Signed by {{ $contractApproval->signer_name ?: $contractApproval->respondedBy?->name ?: 'Client' }}
                                        @if ($contractApproval->responded_at)<br>{{ $contractApproval->responded_at->format('M j, Y g:i A') }}@endif
                                        @if ($contractApproval->signature_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($contractApproval->signature_path))
                                            <br><img src="data:image/png;base64,{{ base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($contractApproval->signature_path)) }}"
                                                alt="Signature from {{ $contractApproval->signer_name ?: 'the client' }}" style="width: 180px; height: 54px">
                                        @endif
                                    @endif
                                @else
                                    No approval requested
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    @if (in_array('links', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['links'], 'title' => $sectionTitles['links'][0], 'subtitle' => $sectionTitles['links'][1]])
        <h2>Project links</h2>
        @if ($project->links->isEmpty())
            <p class="muted">No project links have been added.</p>
        @else
            <table>
                <thead>
                    <tr><th>Label</th><th>URL</th><th>Customer visibility</th></tr>
                </thead>
                <tbody>
                    @foreach ($project->links as $link)
                        <tr>
                            <td>{{ $link->label }}</td>
                            <td>{{ $link->url }}</td>
                            <td>{{ $link->visible_to_customer ? 'Visible to customer' : 'Staff only' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    @if (in_array('photos', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['photos'], 'title' => $sectionTitles['photos'][0], 'subtitle' => $sectionTitles['photos'][1]])
        <h2>Project photos and references</h2>
        @forelse ($projectPhotos as $photo)
            <div style="page-break-inside: avoid; margin: 12pt 0;">
                <img src="{{ $photo['src'] }}" alt="{{ $photo['caption'] }}" style="max-width: 100%; max-height: 220mm;">
                <p class="figure-caption">Figure {{ $sectionNumbers['photos'] }}.{{ $loop->iteration }} — {{ $photo['caption'] }}</p>
            </div>
        @empty
            <p class="muted">No project photos have been uploaded.</p>
        @endforelse
    @endif

    @if (in_array('requirements', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['requirements'], 'title' => $sectionTitles['requirements'][0], 'subtitle' => $sectionTitles['requirements'][1]])
        <h2>Project requirements</h2>
        @if ($project->requirements_notes)
            <p style="white-space: pre-wrap">{{ $project->requirements_notes }}</p>
        @endif
        @forelse ($project->requirements as $requirement)
            <p>[{{ $requirement->is_completed ? 'Complete' : 'Incomplete' }}] {{ $requirement->requirement }}</p>
        @empty
            <p class="muted">No requirements have been recorded for this project.</p>
        @endforelse
    @endif

    @if (in_array('customers', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['customers'], 'title' => $sectionTitles['customers'][0], 'subtitle' => $sectionTitles['customers'][1]])
        <h2>Customers</h2>
        @php
            $linkedCustomers = $project->customers->unique(
                fn ($customer) => strtolower(trim((string) $customer->email)) ?: 'record:'.$customer->id
            );
            $accountEmail = strtolower(trim((string) $project->customerAccount?->email));
            $accountHasLinkedRecord = $accountEmail !== '' && $linkedCustomers->contains(
                fn ($customer) => strtolower(trim((string) $customer->email)) === $accountEmail
            );
        @endphp
        @if ($project->customerAccount && !$accountHasLinkedRecord)
            <p><strong>{{ $project->customerAccount->name }}</strong> · {{ $project->customerAccount->email }} (customer account)</p>
        @endif
        @forelse ($linkedCustomers as $customer)
            <p><strong>{{ $customer->name }}</strong>
                @if ($customer->email) · {{ $customer->email }}@endif
                @if ($customer->phone) · {{ $customer->phone }}@endif
            </p>
        @empty
            @unless ($project->customerAccount)
                <p class="muted">No customers are linked to this project.</p>
            @endunless
        @endforelse
    @endif

    @if (in_array('technology_stack', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['technology_stack'], 'title' => $sectionTitles['technology_stack'][0], 'subtitle' => $sectionTitles['technology_stack'][1]])
        <h2>Project technology stack</h2>
        @if ($project->technologyStack->isEmpty())
            <p class="muted">No technologies have been recorded for this project.</p>
        @else
            <table>
                <thead>
                    <tr><th>Technology</th><th>Version</th><th>Notes</th></tr>
                </thead>
                <tbody>
                    @foreach ($project->technologyStack as $technology)
                        <tr><td>{{ $technology->name }}</td><td>{{ $technology->version ?: '—' }}</td><td>{{ $technology->notes ?: '—' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        </div>
    @endif

    @if (in_array('estimates', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['estimates'], 'title' => $sectionTitles['estimates'][0], 'subtitle' => $sectionTitles['estimates'][1]])
        <h2>Project estimates</h2>
        @if ($project->estimateItems->isEmpty())
            <p class="muted">No estimate items have been recorded.</p>
        @else
            <table>
                <thead>
                    <tr><th>Category</th><th>Description</th><th>Quantity</th><th>Unit price</th><th>Total</th></tr>
                </thead>
                <tbody>
                    @foreach ($project->estimateItems as $item)
                        <tr>
                            <td>{{ $item->category === 'hardware' ? 'Custom hardware' : ucfirst($item->category) }}</td>
                            <td>{{ $item->description }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>RM {{ number_format((float) $item->unit_price, 2) }}</td>
                            <td>RM {{ number_format($item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    @if (in_array('schedule', $sections, true))
        @include('projects._pdf-section-cover', ['sectionNumber' => $sectionNumbers['schedule'], 'title' => $sectionTitles['schedule'][0], 'subtitle' => $sectionTitles['schedule'][1]])
        <h2>Project schedule</h2>
        @if ($project->events->isEmpty())
            <p class="muted">No scheduled events have been recorded.</p>
        @else
            <table>
                <thead>
                    <tr><th>Event</th><th>Type</th><th>Starts</th><th>Ends</th><th>Location</th><th>Description</th></tr>
                </thead>
                <tbody>
                    @foreach ($project->events as $event)
                        <tr>
                            <td>{{ $event->title }}</td>
                            <td>{{ \App\Models\Event::TYPES[$event->event_type] ?? $event->event_type }}</td>
                            <td>{{ $event->starts_at->format('M j, Y g:i A') }}</td>
                            <td>{{ $event->ends_at?->format('M j, Y g:i A') ?? '—' }}</td>
                            <td>{{ $event->location ?: '—' }}</td>
                            <td>{{ $event->description ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    @if (in_array('gantt', $sections, true))
        @php
            $chapterNumber = $sectionNumbers['gantt'];
        @endphp
        @include('projects._pdf-section-cover', ['sectionNumber' => $chapterNumber, 'title' => $sectionTitles['gantt'][0], 'subtitle' => $sectionTitles['gantt'][1]])
        <div class="gantt-section">
        <h2>Project roadmap</h2>
        @php
            $ganttTasks = $project->tasks->flatMap(fn ($task) => collect([$task])->concat($task->subtasks))->values();
            $datedGanttTasks = $ganttTasks->filter(fn ($task) => $task->start_date || $task->due_date);
            $ganttStart = $datedGanttTasks->map(fn ($task) => $task->start_date ?? $task->due_date)->sortBy(fn ($date) => $date->timestamp)->first();
            $ganttEnd = $datedGanttTasks->map(fn ($task) => $task->due_date ?? $task->start_date)->sortByDesc(fn ($date) => $date->timestamp)->first();
            $ganttDays = $ganttStart && $ganttEnd ? max(1, (int) $ganttStart->diffInDays($ganttEnd) + 1) : 0;
            $scheduledGanttTasks = $datedGanttTasks->values();
            $ganttViewWidth = 1000;
            $ganttPlotX = 285;
            $ganttPlotWidth = 700;
            $ganttAxisHeight = 54;
            $ganttRowHeight = 34;
            $ganttTickCount = min(7, max(2, $ganttDays));
            $ganttTickOffsets = collect(range(0, $ganttTickCount - 1))
                ->map(fn ($index) => (int) round($index * max(0, $ganttDays - 1) / max(1, $ganttTickCount - 1)));
            $ganttTaskPages = $scheduledGanttTasks->chunk(22)->values();
        @endphp
        @if ($ganttTasks->isEmpty())
            <p class="muted">No tasks are available for this project.</p>
        @elseif ($scheduledGanttTasks->isEmpty())
            <p class="muted">No task dates have been set.</p>
            <ul>
                @foreach ($ganttTasks as $ganttTask)
                    <li>{{ $ganttTask->title }} — <span style="display:inline-block;padding:2px 6px;border-radius:3px;color:#fff;background-color:{{ \App\Support\StatusBadge::ganttPdfColor($ganttTask->status) }}">{{ \App\Models\Task::STATUSES[$ganttTask->status] ?? $ganttTask->status }}</span> — Unscheduled</li>
                @endforeach
            </ul>
        @else
            <p class="muted">{{ $ganttStart->format('M j, Y') }} – {{ $ganttEnd->format('M j, Y') }}</p>
            <p class="muted">Status:
                <span style="color: {{ \App\Support\StatusBadge::ganttPdfColor('done') }};">■ Done</span> ·
                <span style="color: {{ \App\Support\StatusBadge::ganttPdfColor('in_progress') }};">■ In progress</span> ·
                <span style="color: {{ \App\Support\StatusBadge::ganttPdfColor('backlog') }};">■ To do</span>
            </p>
            @foreach ($ganttTaskPages as $ganttPage)
                @php
                    $ganttPageHeight = $ganttAxisHeight + $ganttPage->count() * $ganttRowHeight;
                    $ganttPageHeightMm = $ganttPageHeight * .18;
                @endphp
                <div class="gantt-chart-page" style="{{ $loop->first ? '' : 'page-break-before: always;' }}">
                <table width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr><td align="center">
                <svg class="project-gantt-chart" xmlns="http://www.w3.org/2000/svg"
                    width="175mm" height="{{ number_format($ganttPageHeightMm, 2, '.', '') }}mm"
                    viewBox="0 0 {{ $ganttViewWidth }} {{ $ganttPageHeight }}">
                    <rect x="{{ $ganttPlotX }}" y="0" width="{{ $ganttPlotWidth }}" height="{{ $ganttPageHeight }}" fill="#ffffff"></rect>
                    <text x="5" y="20" font-family="sans-serif" font-size="14" font-weight="bold" fill="#344050">Task</text>
                    <text x="{{ $ganttPlotX }}" y="20" font-family="sans-serif" font-size="14" font-weight="bold" fill="#344050">Schedule</text>
                    @foreach ($ganttPage as $index => $ganttTask)
                        @if ($index % 2 === 1)
                            <rect x="0" y="{{ $ganttAxisHeight + $index * $ganttRowHeight }}"
                                width="{{ $ganttViewWidth }}" height="{{ $ganttRowHeight }}" fill="#f7f9fc"></rect>
                        @endif
                    @endforeach
                    @foreach ($ganttTickOffsets as $tickOffset)
                        @php
                            $tickX = $ganttPlotX + ($ganttDays > 1 ? $tickOffset / ($ganttDays - 1) * $ganttPlotWidth : 0);
                            $tickDate = $ganttStart->copy()->addDays($tickOffset);
                        @endphp
                        <line x1="{{ $tickX }}" y1="30" x2="{{ $tickX }}" y2="{{ $ganttPageHeight }}"
                            stroke="#d8dee8" stroke-width="1"></line>
                        <text x="{{ $tickX }}" y="44"
                            text-anchor="{{ $loop->first ? 'start' : ($loop->last ? 'end' : 'middle') }}"
                            font-family="sans-serif" font-size="11" fill="#5e6e82">{{ $tickDate->format('M j') }}</text>
                    @endforeach
                    @foreach ($ganttPage as $index => $ganttTask)
                        @php
                            $barStart = $ganttTask->start_date ?? $ganttTask->due_date;
                            $barEnd = $ganttTask->due_date ?? $ganttTask->start_date;
                            $barOffset = (int) $ganttStart->diffInDays($barStart);
                            $barDuration = (int) $barStart->diffInDays($barEnd) + 1;
                            $barX = $ganttPlotX + ($ganttDays > 1 ? $barOffset / ($ganttDays - 1) * $ganttPlotWidth : 0);
                            $barWidth = max(8, $barDuration / $ganttDays * $ganttPlotWidth);
                            $barWidth = min($barWidth, $ganttPlotX + $ganttPlotWidth - $barX);
                            $rowY = $ganttAxisHeight + $index * $ganttRowHeight;
                            $barColor = \App\Support\StatusBadge::ganttPdfColor($ganttTask->status);
                        @endphp
                        <text x="{{ $ganttTask->parent_task_id ? 18 : 5 }}" y="{{ $rowY + 15 }}"
                            font-family="sans-serif" font-size="12" font-weight="bold" fill="#344050"
                            textLength="260" lengthAdjust="spacingAndGlyphs">{{ $ganttTask->title }}</text>
                        <text x="{{ $ganttTask->parent_task_id ? 18 : 5 }}" y="{{ $rowY + 28 }}"
                            font-family="sans-serif" font-size="10" fill="{{ \App\Support\StatusBadge::ganttPdfColor($ganttTask->status) }}">{{ \App\Models\Task::STATUSES[$ganttTask->status] ?? $ganttTask->status }}</text>
                        <rect x="{{ number_format($barX, 2, '.', '') }}" y="{{ $rowY + 7 }}"
                            width="{{ number_format($barWidth, 2, '.', '') }}" height="20" rx="6"
                            fill="{{ $barColor }}">
                            <title>{{ $ganttTask->title }}: {{ $barStart->format('M j, Y') }} – {{ $barEnd->format('M j, Y') }}</title>
                        </rect>
                    @endforeach
                </svg>
                    </td></tr>
                </table>
                <p class="figure-caption">Figure {{ $chapterNumber }}.{{ $loop->iteration }} — Project task schedule, chart {{ $loop->iteration }} of {{ $ganttTaskPages->count() }}.</p>
                </div>
            @endforeach
            @php
                $unscheduledGanttTasks = $ganttTasks->reject(fn ($task) => $task->start_date || $task->due_date);
            @endphp
            @if ($unscheduledGanttTasks->isNotEmpty())
                <p class="muted">Unscheduled tasks: {{ $unscheduledGanttTasks->pluck('title')->implode(', ') }}</p>
            @endif
        @endif
    @endif

    @if (in_array('flowcharts', $sections, true))
        @php
            $chapterNumber = $sectionNumbers['flowcharts'];
        @endphp
        @include('projects._pdf-section-cover', ['sectionNumber' => $chapterNumber, 'title' => $sectionTitles['flowcharts'][0], 'subtitle' => $sectionTitles['flowcharts'][1]])
        <h2>Flow charts and SOPs</h2>
        @forelse ($flowCharts as $flowChart)
            @if (! $loop->first)
                <pagebreak />
            @endif
            @php
                $diagramSteps = collect($flowChart->steps ?? []);
            @endphp
            @if ($diagramSteps->isEmpty())
                <div class="flow-chart-page">
                    <h2>{{ $flowChart->title }}</h2>
                    <p class="muted">{{ $flowChart->categoryLabel() }}@if ($flowChart->subject_name) · {{ $flowChart->subject_name }}@endif</p>
                    @if ($flowChart->description)<p>{{ $flowChart->description }}</p>@endif
                    <p class="muted">No steps are recorded for this flow chart.</p>
                </div>
            @else
                @foreach ($flowChartImages[$flowChart->id]['pages'] as $imagePage)
                    @if (! $loop->first)
                        <pagebreak />
                    @endif
                    <div class="flow-chart-page">
                        <h2>{{ $flowChart->title }}@if (! $loop->first) (continued)@endif</h2>
                        @if ($loop->first)
                            <p class="muted">{{ $flowChart->categoryLabel() }}@if ($flowChart->subject_name) · {{ $flowChart->subject_name }}@endif</p>
                            @if ($flowChart->description)<p>{{ $flowChart->description }}</p>@endif
                        @endif
                        <div align="center">
                            <img class="flow-chart-diagram" src="{{ $imagePage['src'] }}"
                                alt="Flow chart: {{ $flowChart->title }}"
                                style="width: {{ $imagePage['width'] }}mm; height: {{ $imagePage['height'] }}mm;">
                        </div>
                        <p class="figure-caption">Figure {{ $chapterNumber }}.{{ $loop->parent->iteration }} — {{ $flowChart->title }}{{ $loop->first ? '' : ', continued' }}.</p>
                    </div>
                @endforeach
            @endif
        @empty
            <p class="muted">No selected flow charts are linked to this project.</p>
        @endforelse
    @endif

</body>
</html>
