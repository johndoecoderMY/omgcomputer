<?php

namespace App\Console\Commands;

use App\Models\Project;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ApplyProjectRetention extends Command
{
    protected $signature = 'projects:apply-retention';

    protected $description = 'Archive or delete projects whose retention period has elapsed.';

    public function handle(): int
    {
        $cutoff = now();
        $archived = 0;
        $deleted = 0;

        Project::query()
            ->with('retentionPolicy')
            ->whereHas('retentionPolicy', function ($query): void {
                $query->where('legal_hold', false)
                    ->whereNotNull('retention_days');
            })
            ->chunkById(100, function ($projects) use ($cutoff, &$archived, &$deleted): void {
                foreach ($projects as $project) {
                    $policy = $project->retentionPolicy;
                    if (! $policy || $policy->legal_hold || $policy->retention_days === null) {
                        continue;
                    }

                    $inactiveAt = $project->updated_at;
                    if (! $inactiveAt || $inactiveAt->copy()->addDays($policy->retention_days)->gt($cutoff)) {
                        continue;
                    }

                    DB::transaction(function () use ($project, $policy, &$archived, &$deleted): void {
                        $policy = $project->retentionPolicy()->lockForUpdate()->first();
                        if (! $policy || $policy->legal_hold) {
                            return;
                        }

                        if ($policy->action === 'delete') {
                            $project->delete();
                            $deleted++;
                            return;
                        }

                        if ($policy->archived_at === null) {
                            $policy->update(['archived_at' => now()]);
                            $archived++;
                        }
                    });
                }
            });

        $this->info("Retention applied: {$archived} project(s) archived, {$deleted} project(s) deleted.");

        return self::SUCCESS;
    }
}
