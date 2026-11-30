<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ProjectRetentionPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_retention_command_archives_expired_project(): void
    {
        $project = Project::query()->create(['name' => 'Archived project']);
        $project->retentionPolicy()->create([
            'retention_days' => 30,
            'action' => 'archive',
            'legal_hold' => false,
        ]);
        $project->forceFill(['updated_at' => now()->subDays(31)])->saveQuietly();

        $this->assertSame(0, Artisan::call('projects:apply-retention'));

        $this->assertNotNull($project->retentionPolicy()->firstOrFail()->archived_at);
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_retention_command_deletes_expired_project_when_allowed(): void
    {
        $project = Project::query()->create(['name' => 'Deleted project']);
        $project->retentionPolicy()->create([
            'retention_days' => 30,
            'action' => 'delete',
            'legal_hold' => false,
        ]);
        $project->forceFill(['updated_at' => now()->subDays(31)])->saveQuietly();

        $this->assertSame(0, Artisan::call('projects:apply-retention'));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_retention_command_respects_legal_hold(): void
    {
        $project = Project::query()->create(['name' => 'Held project']);
        $project->retentionPolicy()->create([
            'retention_days' => 30,
            'action' => 'delete',
            'legal_hold' => true,
        ]);
        $project->forceFill(['updated_at' => now()->subDays(31)])->saveQuietly();

        $this->assertSame(0, Artisan::call('projects:apply-retention'));

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
        $this->assertDatabaseHas('project_retention_policies', [
            'project_id' => $project->id,
            'legal_hold' => true,
        ]);
    }
}
