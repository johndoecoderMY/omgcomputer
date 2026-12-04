<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\DB;

class Project extends Model
{
    public const PLANNING_STATUSES = [
        'draft' => 'Draft',
        'awaiting_approval' => 'Awaiting client approval',
        'approved' => 'Approved',
        'planning' => 'Planning',
        'development' => 'Development',
        'testing' => 'Testing',
        'client_review' => 'Client review',
        'completed' => 'Completed',
        'on_hold' => 'On hold',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'name',
        'logo_path',
        'created_by_user_id',
        'customer_user_id',
        'description',
        'requirements_notes',
        'business_background',
        'user_roles',
        'objectives',
        'problem_statement',
        'proposed_solution',
        'scope_in',
        'scope_out',
        'planning_status',
        'start_date',
        'target_end_date',
        'budget',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'target_end_date' => 'date',
            'budget' => 'decimal:2',
        ];
    }

    public function getPlanningStatusLabelAttribute(): string
    {
        return self::PLANNING_STATUSES[$this->planning_status]
            ?? str_replace('_', ' ', ucfirst($this->planning_status));
    }

    protected static function booted(): void
    {
        static::deleting(function (self $project): void {
            $taskIds = $project->tasks()->pluck('id')->all();
            $subtaskIds = $taskIds === []
                ? []
                : Task::query()->whereIn('parent_task_id', $taskIds)->pluck('id')->all();
            $project->assignees()->detach();

            $assignedTaskIds = array_merge($taskIds, $subtaskIds);
            if ($assignedTaskIds !== []) {
                DB::table('user_assignments')
                    ->where('assignable_type', Task::class)
                    ->whereIn('assignable_id', $assignedTaskIds)
                    ->delete();
            }
        });
    }

    public function scopeVisibleToCustomer(Builder $query, User $user): Builder
    {
        $email = strtolower(trim($user->email));
        if ($email === '') {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $projects) use ($email, $user): void {
            $projects->where('customer_user_id', $user->id)
                ->orWhereHas('customers', fn (Builder $customers) => $customers
                    ->whereRaw('LOWER(TRIM(email)) = ?', [$email]))
                ->orWhereHas('repairTickets.customer', fn (Builder $customers) => $customers
                    ->whereRaw('LOWER(TRIM(email)) = ?', [$email]));
        });
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ProjectActivity::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function assignees(): MorphToMany
    {
        return $this->morphToMany(User::class, 'assignable', 'user_assignments')->withTimestamps();
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    public function repairTickets(): HasMany
    {
        return $this->hasMany(RepairTicket::class);
    }

    public function billingDocuments(): HasMany
    {
        return $this->hasMany(BillingDocument::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function estimateItems(): HasMany
    {
        return $this->hasMany(ProjectEstimateItem::class);
    }

    public function technologyStack(): HasMany
    {
        return $this->hasMany(ProjectTechnology::class);
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(ProjectRequirement::class)->orderBy('sort_order');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(ProjectModule::class)->orderBy('sort_order');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class)->orderBy('sort_order');
    }

    public function qualityItems(): HasMany
    {
        return $this->hasMany(ProjectQualityItem::class);
    }

    public function links(): HasMany
    {
        return $this->hasMany(ProjectLink::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest();
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ProjectApproval::class);
    }

    public function projectDocuments(): HasMany
    {
        return $this->hasMany(ProjectDocument::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(ProjectFeedback::class);
    }

    public function revisionRequests(): HasMany
    {
        return $this->hasMany(ProjectRevisionRequest::class)->latest();
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(ProjectChecklist::class)->orderBy('sort_order');
    }

    public function risks(): HasMany
    {
        return $this->hasMany(ProjectRisk::class)->latest();
    }

    public function retentionPolicy(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ProjectRetentionPolicy::class);
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(ProjectTimeEntry::class);
    }

    public function costEntries(): HasMany
    {
        return $this->hasMany(ProjectCostEntry::class);
    }

    public function flowCharts(): BelongsToMany
    {
        return $this->belongsToMany(FlowChart::class)->withTimestamps();
    }

    public function inventoryParts(): BelongsToMany
    {
        return $this->belongsToMany(InventoryPart::class, 'project_inventory_part')
            ->using(ProjectInventoryPart::class)
            ->withPivot(['quantity', 'notes', 'url_sources', 'unit_price', 'price_source', 'added_by'])
            ->withTimestamps();
    }

    public function getProgressAttribute(): int
    {
        $total = $this->tasks_count ?? $this->tasks()->count();
        $completed = $this->completed_tasks_count
            ?? $this->tasks()->where('status', 'done')->count();

        return $total === 0 ? 0 : (int) round($completed / $total * 100);
    }
}
