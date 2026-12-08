<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\ProjectApproval;
use App\Models\ProjectChecklistItem;
use App\Models\ProjectCostEntry;
use App\Models\ProjectDocument;
use App\Models\ProjectRevisionRequest;
use App\Models\ProjectRisk;
use App\Models\ProjectTemplate;
use App\Models\ProjectTimeEntry;
use App\Services\AttachmentStorage;
use App\Support\ProjectHandoverSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectEnhancementController extends Controller
{
    public function show(Request $request, Project $project): View
    {
        $project->load([
            'approvals.respondedBy',
            'projectDocuments.uploader',
            'feedback',
            'checklists.items',
            'risks.owner',
            'retentionPolicy',
            'timeEntries.user',
            'costEntries',
            'inventoryParts',
            'billingDocuments',
            'revisionRequests.customer',
            'revisionRequests.attachments.uploader',
        ]);

        $inventoryCost = $project->inventoryParts->sum(
            fn ($part): float => (float) $part->pivot->quantity * (float) ($part->cost_price ?? 0),
        );
        $costEntries = (float) $project->costEntries->sum('amount');
        $timeCost = (float) $project->timeEntries->sum(
            fn (ProjectTimeEntry $entry): float => (float) $entry->hours * (float) $entry->hourly_rate,
        );
        $actualCost = $inventoryCost + $costEntries + $timeCost;
        $actualRevenue = (float) $project->billingDocuments->sum('paid_amount');
        $quotedRevenue = (float) $project->billingDocuments->sum('total');
        $margin = $actualRevenue - $actualCost;
        $handoverSummary = ProjectHandoverSummary::make($project);

        return view('projects.enhancements', [
            'project' => $project,
            'handoverSummary' => $handoverSummary,
            'templates' => ProjectTemplate::where('is_active', true)->latest()->get(),
            'profitability' => [
                'actualCost' => $actualCost,
                'inventoryCost' => $inventoryCost,
                'costEntries' => $costEntries,
                'timeCost' => $timeCost,
                'actualRevenue' => $actualRevenue,
                'quotedRevenue' => $quotedRevenue,
                'margin' => $margin,
                'marginPercent' => $actualRevenue > 0 ? round($margin / $actualRevenue * 100, 2) : null,
                'hours' => (float) $project->timeEntries->sum('hours'),
            ],
        ]);
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::in(['pc_build', 'repair', 'website', 'fyp', 'other'])],
            'description' => ['nullable', 'string', 'max:5000'],
            'objectives' => ['nullable', 'string', 'max:5000'],
            'scope_in' => ['nullable', 'string', 'max:5000'],
            'scope_out' => ['nullable', 'string', 'max:5000'],
            'modules' => ['nullable', 'string', 'max:5000'],
            'milestones' => ['nullable', 'string', 'max:5000'],
            'checklist_items' => ['nullable', 'string', 'max:5000'],
        ]);

        foreach (['modules', 'milestones', 'checklist_items'] as $field) {
            $data[$field] = collect(preg_split('/\r\n|\r|\n/', (string) ($data[$field] ?? '')))
                ->map(fn (string $line): string => trim($line))
                ->filter()
                ->values()
                ->all();
        }
        $data['created_by_user_id'] = $request->user()->id;
        ProjectTemplate::create($data);

        return back()->with('success', 'Project template created.');
    }

    public function applyTemplate(Request $request, Project $project, ProjectTemplate $template): RedirectResponse
    {
        DB::transaction(function () use ($project, $template): void {
            $project->update([
                'objectives' => $project->objectives ?: $template->objectives,
                'scope_in' => $project->scope_in ?: $template->scope_in,
                'scope_out' => $project->scope_out ?: $template->scope_out,
            ]);

            foreach ($template->modules ?? [] as $index => $name) {
                $module = $project->modules()->firstOrCreate(
                    ['name' => $name],
                    ['description' => null, 'sort_order' => $project->modules()->count() + $index],
                );
            }
            foreach ($template->milestones ?? [] as $index => $name) {
                $project->milestones()->firstOrCreate(
                    ['name' => $name],
                    ['description' => null, 'status' => 'planned', 'sort_order' => $project->milestones()->count() + $index],
                );
            }
            if (($template->checklist_items ?? []) !== []) {
                $checklist = $project->checklists()->create([
                    'title' => $template->name.' delivery checklist',
                    'sort_order' => $project->checklists()->count(),
                ]);
                foreach ($template->checklist_items as $index => $title) {
                    $checklist->items()->create([
                        'title' => $title,
                        'is_required' => true,
                        'sort_order' => $index,
                    ]);
                }
            }
        });

        return back()->with('success', 'Project template applied.');
    }

    public function storeApproval(Request $request, Project $project): RedirectResponse
    {
        $project->approvals()->create([
            ...$request->validate([
                'type' => ['required', Rule::in(['quotation', 'requirement', 'milestone', 'deliverable'])],
                'title' => ['required', 'string', 'max:180'],
                'description' => ['nullable', 'string', 'max:5000'],
                'requires_signature' => ['nullable', 'boolean'],
            ]),
            'created_by_user_id' => $request->user()->id,
            'status' => 'pending',
            'requires_signature' => $request->boolean('requires_signature'),
        ]);

        return back()->with('success', 'Client approval request added.');
    }

    public function respondToApproval(Request $request, Project $project, ProjectApproval $approval): RedirectResponse
    {
        abort_unless($approval->project_id === $project->id, 404);
        abort_unless($approval->status === 'pending', 422, 'This approval has already been answered.');
        if ($request->user()->hasRole('customer')) {
            abort_unless(
                Project::query()->visibleToCustomer($request->user())->whereKey($project->id)->exists(),
                404,
            );
        }
        $isSignoff = $approval->requires_signature && $request->input('status') === 'approved';
        $isCustomerSignoff = $isSignoff && $request->user()->hasRole('customer');
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'changes_requested', 'rejected'])],
            'customer_response' => ['nullable', 'string', 'max:5000'],
            'signer_name' => [Rule::requiredIf($isSignoff), 'nullable', 'string', 'max:180'],
            'signature_data' => [Rule::requiredIf($isCustomerSignoff), 'nullable', 'string', 'max:1500000'],
            'acceptance_confirmed' => [
                Rule::requiredIf($isCustomerSignoff),
                $isCustomerSignoff ? 'accepted' : 'nullable',
            ],
        ]);
        unset($data['acceptance_confirmed']);
        $signaturePath = null;
        if ($isCustomerSignoff) {
            $signaturePath = $this->storeApprovalSignature($project, $approval, $data['signature_data']);
        }
        unset($data['signature_data']);
        $approval->update([
            ...$data,
            'signer_name' => $isSignoff ? $data['signer_name'] : null,
            'signature_path' => $signaturePath,
            'responded_by_user_id' => $request->user()->id,
            'responded_at' => now(),
        ]);

        if ($approval->type === 'deliverable' && $approval->title === 'Client handover acceptance') {
            $signoffItem = $project->checklists()
                ->where('title', 'Client handover')
                ->first()
                ?->items()
                ->where('title', 'Client sign-off recorded')
                ->first();
            $signoffItem?->update([
                'is_completed' => $data['status'] === 'approved',
                'completed_by' => $data['status'] === 'approved' ? $request->user()->id : null,
                'completed_at' => $data['status'] === 'approved' ? now() : null,
            ]);
        }

        return back()->with('success', 'Approval response saved.');
    }

    public function showApprovalSignature(
        Request $request,
        Project $project,
        ProjectApproval $approval,
    ): BinaryFileResponse {
        abort_unless($approval->project_id === $project->id, 404);
        if ($request->user()->hasRole('customer')) {
            abort_unless(
                Project::query()->visibleToCustomer($request->user())->whereKey($project->id)->exists(),
                404,
            );
        }
        abort_unless($approval->signature_path && Storage::disk('local')->exists($approval->signature_path), 404);

        return response()->file(Storage::disk('local')->path($approval->signature_path), [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function storeApprovalSignature(Project $project, ProjectApproval $approval, string $signatureData): string
    {
        if (! preg_match('/\Adata:image\/png;base64,([A-Za-z0-9+\/=]+)\z/', $signatureData, $matches)) {
            throw ValidationException::withMessages([
                'signature_data' => 'Please preview a valid signature before approving.',
            ]);
        }

        $image = base64_decode($matches[1], true);
        $imageInfo = $image === false ? false : getimagesizefromstring($image);
        if (
            $image === false
            || $imageInfo === false
            || $imageInfo[0] !== 800
            || $imageInfo[1] !== 240
            || $imageInfo['mime'] !== 'image/png'
        ) {
            throw ValidationException::withMessages([
                'signature_data' => 'The signature image is invalid. Please draw or upload your signature again.',
            ]);
        }

        $decodedImage = imagecreatefromstring($image);
        if ($decodedImage === false) {
            throw ValidationException::withMessages([
                'signature_data' => 'The signature image could not be read. Please draw or upload it again.',
            ]);
        }

        $hasInk = false;
        for ($y = 0; $y < 240 && ! $hasInk; $y++) {
            for ($x = 0; $x < 800; $x++) {
                $color = imagecolorat($decodedImage, $x, $y);
                if (((($color >> 16) & 0xFF) + (($color >> 8) & 0xFF) + ($color & 0xFF)) < 735) {
                    $hasInk = true;
                    break;
                }
            }
        }
        imagedestroy($decodedImage);
        if (! $hasInk) {
            throw ValidationException::withMessages([
                'signature_data' => 'Please add a visible signature before approving.',
            ]);
        }

        $path = "project-signatures/{$project->id}/{$approval->id}-".Str::uuid().'.png';
        if (! Storage::disk('local')->put($path, $image)) {
            throw new RuntimeException('The client signature image could not be stored.');
        }

        return $path;
    }

    public function storeDocument(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::in(['contract', 'drawing', 'handover', 'warranty', 'meeting', 'other'])],
            'document_date' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'visible_to_customer' => ['nullable', 'boolean'],
            'request_client_approval' => ['nullable', 'boolean'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp', 'max:20480'],
        ]);
        if ($request->boolean('request_client_approval') && $data['category'] !== 'contract') {
            throw ValidationException::withMessages([
                'request_client_approval' => 'Client sign-off can only be requested for contract documents.',
            ]);
        }
        $file = $request->file('file');
        $path = $file->store('project-documents', 'local');

        $document = $project->projectDocuments()->create([
            'uploaded_by' => $request->user()->id,
            'title' => $data['title'],
            'category' => $data['category'],
            'document_date' => $data['document_date'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'visible_to_customer' => $request->boolean('visible_to_customer')
                || $request->boolean('request_client_approval'),
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);
        if ($request->boolean('request_client_approval')) {
            $project->approvals()->create([
                'created_by_user_id' => $request->user()->id,
                'type' => 'deliverable',
                'title' => 'Contract approval: '.$document->title,
                'description' => 'Please review the shared contract in Project documents. Your approval records the signatory name, signature, customer account, and time.',
                'status' => 'pending',
                'requires_signature' => true,
            ]);
        }

        return back()->with('success', $request->boolean('request_client_approval')
            ? 'Contract uploaded and sent to the client for sign-off.'
            : 'Project document uploaded.');
    }

    public function downloadDocument(Request $request, Project $project, ProjectDocument $document): BinaryFileResponse
    {
        abort_unless($document->project_id === $project->id, 404);
        if ($request->user()->hasRole('customer')) {
            abort_unless($document->visible_to_customer, 404);
        }
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return response()->download(
            Storage::disk('local')->path($document->path),
            $document->original_name,
            ['Content-Type' => $document->mime_type],
        );
    }

    public function storeChecklist(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'items' => ['nullable', 'string', 'max:5000'],
        ]);
        if (strcasecmp(trim($data['title']), 'Client handover') === 0) {
            throw ValidationException::withMessages([
                'title' => 'Use the guided Client handover checklist instead.',
            ]);
        }
        $checklist = $project->checklists()->create([
            'title' => $data['title'],
            'sort_order' => $project->checklists()->count(),
        ]);
        foreach (preg_split('/\r\n|\r|\n/', (string) ($data['items'] ?? '')) as $index => $title) {
            $title = trim($title);
            if ($title !== '') {
                $checklist->items()->create([
                    'title' => $title,
                    'is_required' => false,
                    'sort_order' => $index,
                ]);
            }
        }

        return back()->with('success', 'Project checklist added.');
    }

    public function startClientHandover(Project $project): RedirectResponse
    {
        DB::transaction(function () use ($project): void {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            if ($lockedProject->checklists()->whereRaw('LOWER(TRIM(title)) = ?', ['client handover'])->exists()) {
                return;
            }

            $checklist = $lockedProject->checklists()->create([
                'title' => 'Client handover',
                'sort_order' => $lockedProject->checklists()->count(),
            ]);
            foreach ([
                'Test the production website and agreed user journeys',
                'Confirm domain, DNS, and hosting ownership',
                'Transfer administrator access securely (do not store passwords here)',
                'Hand over source code, repository, and license details',
                'Share backup and restore instructions',
                'Complete client training and share user guidance',
                'Confirm support, warranty, and maintenance terms',
                'Client sign-off recorded',
            ] as $index => $title) {
                $checklist->items()->create([
                    'title' => $title,
                    'is_required' => true,
                    'sort_order' => $index,
                ]);
            }
        });

        return back()->with('success', 'Client handover checklist is ready.');
    }

    public function toggleChecklistItem(Request $request, Project $project, ProjectChecklistItem $item): RedirectResponse
    {
        abort_unless($item->checklist->project_id === $project->id, 404);
        abort_if(
            $item->checklist->title === 'Client handover' && $item->title === 'Client sign-off recorded',
            422,
            'Client sign-off is recorded through the approval workflow.',
        );
        $completed = ! $item->is_completed;
        $item->update([
            'is_completed' => $completed,
            'completed_by' => $completed ? $request->user()->id : null,
            'completed_at' => $completed ? now() : null,
        ]);

        return back();
    }

    public function requestHandoverApproval(Request $request, Project $project): RedirectResponse
    {
        $requested = DB::transaction(function () use ($project, $request): bool {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $checklist = $lockedProject->checklists()
                ->whereRaw('LOWER(TRIM(title)) = ?', ['client handover'])
                ->with('items')
                ->firstOrFail();
            $signoffItemTitle = 'Client sign-off recorded';
            $requiredItems = $checklist->items->where('is_required');
            $preSignoffItems = $requiredItems->reject(fn (ProjectChecklistItem $item): bool => $item->title === $signoffItemTitle);
            abort_unless(
                $preSignoffItems->isNotEmpty() && $preSignoffItems->every(fn (ProjectChecklistItem $item): bool => $item->is_completed),
                422,
                'Complete all required handover tasks before requesting client sign-off.',
            );

            $latestApproval = $lockedProject->approvals()
                ->where('title', 'Client handover acceptance')
                ->latest('id')
                ->first();
            if ($latestApproval && in_array($latestApproval->status, ['pending', 'approved'], true)) {
                return false;
            }

            $lockedProject->approvals()->create([
                'created_by_user_id' => $request->user()->id,
                'type' => 'deliverable',
                'title' => 'Client handover acceptance',
                'description' => 'Please review the completed website handover and confirm acceptance. Your sign-off is recorded with your name, customer account, and time.',
                'status' => 'pending',
                'requires_signature' => true,
            ]);

            return true;
        });

        return back()->with('success', $requested
            ? 'Client handover sign-off has been requested.'
            : 'A handover approval is already pending or approved.');
    }

    public function storeRisk(Request $request, Project $project): RedirectResponse
    {
        $project->risks()->create($request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'probability' => ['required', Rule::in(['low', 'medium', 'high'])],
            'impact' => ['required', Rule::in(['low', 'medium', 'high'])],
            'mitigation' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['open', 'mitigating', 'resolved', 'accepted'])],
            'due_on' => ['nullable', 'date'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
        ]));

        return back()->with('success', 'Project risk added.');
    }

    public function updateRisk(Request $request, Project $project, ProjectRisk $risk): RedirectResponse
    {
        abort_unless($risk->project_id === $project->id, 404);
        $risk->update($request->validate([
            'status' => ['required', Rule::in(['open', 'mitigating', 'resolved', 'accepted'])],
            'mitigation' => ['nullable', 'string', 'max:5000'],
        ]));

        return back()->with('success', 'Project risk updated.');
    }

    public function updateRetention(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'retention_days' => ['nullable', 'integer', 'min:1', 'max:36500'],
            'action' => ['required', Rule::in(['archive', 'delete'])],
            'legal_hold' => ['nullable', 'boolean'],
        ]);
        $project->retentionPolicy()->updateOrCreate(
            ['project_id' => $project->id],
            [
                'retention_days' => $data['retention_days'] ?? null,
                'action' => $data['action'],
                'legal_hold' => $request->boolean('legal_hold'),
                'archived_at' => null,
            ],
        );

        return back()->with('success', 'Retention policy saved.');
    }

    public function storeTimeEntry(Request $request, Project $project): RedirectResponse
    {
        $project->timeEntries()->create([
            ...$request->validate([
                'worked_on' => ['required', 'date'],
                'hours' => ['required', 'numeric', 'min:0.01', 'max:1000'],
                'hourly_rate' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ]),
            'user_id' => $request->user()->id,
            'hourly_rate' => $request->input('hourly_rate', 0),
            'billable' => $request->boolean('billable'),
        ]);

        return back()->with('success', 'Time entry added.');
    }

    public function storeCostEntry(Request $request, Project $project): RedirectResponse
    {
        $project->costEntries()->create($request->validate([
            'category' => ['required', Rule::in(['labor', 'hardware', 'software', 'travel', 'other'])],
            'title' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'incurred_on' => ['required', 'date'],
        ]));

        return back()->with('success', 'Project cost added.');
    }

    public function destroyCostEntry(Project $project, ProjectCostEntry $entry): RedirectResponse
    {
        abort_unless($entry->project_id === $project->id, 404);
        $entry->delete();

        return back()->with('success', 'Project cost removed.');
    }

    public function storeFeedback(Request $request, Project $project): RedirectResponse
    {
        abort_unless(
            Project::query()->visibleToCustomer($request->user())->whereKey($project->id)->exists(),
            404,
        );
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ]);
        $project->feedback()->updateOrCreate(
            ['customer_user_id' => $request->user()->id],
            [...$data, 'submitted_at' => now()],
        );

        return back()->with('success', 'Thank you for your feedback.');
    }

    public function storeRevisionRequest(Request $request, Project $project, AttachmentStorage $storage): RedirectResponse
    {
        abort_unless($request->user()->hasRole('customer'), 403);
        abort_unless(
            Project::query()->visibleToCustomer($request->user())->whereKey($project->id)->exists(),
            404,
        );

        $data = $request->validate([
            'description' => ['nullable', 'string', 'max:5000'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        if (blank($data['description'] ?? null) && ! $request->hasFile('photos')) {
            throw ValidationException::withMessages([
                'description' => 'Describe the revision or attach at least one reference image.',
            ]);
        }

        $revisionRequest = $project->revisionRequests()->create([
            'customer_user_id' => $request->user()->id,
            'description' => $data['description'] ?? null,
        ]);
        $storage->store($revisionRequest->attachments(), $data['photos'] ?? [], $request->user());

        return back()->with('success', 'Your revision request has been submitted.');
    }

    public function respondToRevisionRequest(
        Request $request,
        Project $project,
        ProjectRevisionRequest $revisionRequest,
    ): RedirectResponse {
        abort_unless($revisionRequest->project_id === $project->id, 404);
        $revisionRequest->update([
            ...$request->validate([
                'status' => ['required', Rule::in(array_keys(ProjectRevisionRequest::STATUSES))],
                'staff_response' => ['nullable', 'string', 'max:5000'],
            ]),
            'responded_by_user_id' => $request->user()->id,
            'responded_at' => now(),
        ]);

        return back()->with('success', 'Revision request response saved.');
    }

    public function showRevisionAttachment(
        Request $request,
        Project $project,
        ProjectRevisionRequest $revisionRequest,
        Attachment $attachment,
    ): BinaryFileResponse {
        abort_unless($revisionRequest->project_id === $project->id, 404);
        if ($request->user()->hasRole('customer')) {
            abort_unless(
                $revisionRequest->customer_user_id === $request->user()->id
                    && Project::query()->visibleToCustomer($request->user())->whereKey($project->id)->exists(),
                404,
            );
        }

        $attachment = $revisionRequest->attachments()->whereKey($attachment->id)->firstOrFail();
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return response()->file(Storage::disk('local')->path($attachment->path), [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
