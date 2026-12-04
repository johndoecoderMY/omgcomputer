<?php

namespace App\Support;

use App\Models\Project;

class ProjectHandoverSummary
{
    public static function make(Project $project): array
    {
        $project->loadMissing([
            'checklists.items',
            'approvals.respondedBy',
            'projectDocuments',
        ]);

        $checklist = $project->checklists->first(
            fn ($item) => strcasecmp(trim($item->title), 'Client handover') === 0,
        );
        $items = $checklist?->items ?? collect();
        $requiredItems = $items->where('is_required');
        $completedItems = $requiredItems->where('is_completed');
        $handoverApproval = $project->approvals
            ->where('type', 'deliverable')
            ->where('title', 'Client handover acceptance')
            ->sortByDesc('id')
            ->first();
        $preSignoffItems = $requiredItems->reject(fn ($item): bool => $item->title === 'Client sign-off recorded');
        $expiringDocuments = $project->projectDocuments
            ->filter(fn ($document): bool => (
                $document->category === 'warranty'
                || str_contains(strtolower($document->title), 'support')
            ) && $document->expires_at
                && $document->expires_at->lessThanOrEqualTo(today()->addDays(30)))
            ->sortBy('expires_at')
            ->values();
        $deadline = $project->target_end_date;
        $isComplete = $requiredItems->isNotEmpty()
            && $completedItems->count() === $requiredItems->count()
            && $handoverApproval?->status === 'approved';
        $isHandoverStage = in_array($project->planning_status, ['client_review', 'completed'], true);

        return [
            'checklist' => $checklist,
            'items' => $items,
            'required_count' => $requiredItems->count(),
            'completed_count' => $completedItems->count(),
            'remaining_count' => $requiredItems->count() - $completedItems->count(),
            'progress' => $requiredItems->isNotEmpty()
                ? (int) round($completedItems->count() / $requiredItems->count() * 100)
                : 0,
            'approval' => $handoverApproval,
            'ready_for_signoff' => $preSignoffItems->isNotEmpty()
                && $preSignoffItems->every(fn ($item): bool => $item->is_completed)
                && ! in_array($handoverApproval?->status, ['pending', 'approved'], true),
            'is_complete' => $isComplete,
            'deadline' => $deadline,
            'deadline_state' => $isHandoverStage && $deadline && ! $isComplete
                ? ($deadline->isBefore(today()) ? 'overdue' : ($deadline->lessThanOrEqualTo(today()->addDays(7)) ? 'due_soon' : 'upcoming'))
                : null,
            'expiring_documents' => $expiringDocuments,
        ];
    }
}
