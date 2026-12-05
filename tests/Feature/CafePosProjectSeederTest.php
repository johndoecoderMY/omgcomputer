<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\CafePosProjectSeeder;
use Database\Seeders\PlannerRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CafePosProjectSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_it_seeds_a_cafe_pos_project_and_requirements_idempotently(): void
    {
        $seeder = new CafePosProjectSeeder;

        $seeder->run();
        $project = Project::query()->where('name', 'Cafe POS System')->firstOrFail();
        $project->refresh();
        $this->assertSame('Plan a point-of-sale system for cafe counter service, order handling, and sales reporting.', $project->description);
        $this->assertSame('planning', $project->planning_status);

        $project->update([
            'description' => 'Cafe owner-provided description.',
            'problem_statement' => 'Keep this project brief.',
        ]);
        $seeder->run();

        $project->refresh();
        $this->assertSame('Cafe owner-provided description.', $project->description);
        $this->assertSame('Keep this project brief.', $project->problem_statement);
        $this->assertSame('planning', $project->planning_status);
        $this->assertSame(4, $project->modules()->count());
        $this->assertSame(16, $project->modules()->withCount('features')->get()->sum('features_count'));
        $this->assertSame(
            'Point of Sale',
            $project->requirements()->where('code', 'FR-02')->firstOrFail()->module->name,
        );
        $this->assertSame(16, $project->requirements()->count());
        $this->assertSame(3, $project->requirements()->where('requirement_type', 'business')->count());
        $this->assertSame(8, $project->requirements()->where('requirement_type', 'functional')->count());
        $this->assertSame(5, $project->requirements()->where('requirement_type', 'non_functional')->count());
        $this->assertSame(16, $project->requirements()->whereNotNull('code')->distinct('code')->count('code'));
        $quotation = $project->billingDocuments()->where('number', 'QUO-CAFE-POS-DEMO-001')->firstOrFail();
        $this->assertSame('draft', $quotation->status);
        $this->assertTrue($quotation->requires_client_signoff);
        $this->assertSame(18500.0, (float) $quotation->total);
        $this->assertSame(4, $quotation->items()->count());
        $this->assertSame(1, $project->projectDocuments()->where('category', 'contract')->count());
        $this->assertSame(1, $project->approvals()->where('title', 'Contract approval: Cafe POS System Project Contract (Sample)')->count());
        Storage::disk('local')->assertExists('project-documents/cafe-pos-system-project-contract-sample.pdf');
        $this->assertStringStartsWith(
            '%PDF-',
            Storage::disk('local')->get('project-documents/cafe-pos-system-project-contract-sample.pdf'),
        );
        $this->assertDatabaseHas('project_requirements', [
            'project_id' => $project->id,
            'code' => 'FR-04',
            'requirement_type' => 'functional',
            'requirement' => 'A cashier can record cash, card, or e-wallet payment and issue a receipt without storing card details.',
        ]);
        $this->assertDatabaseHas('project_requirements', [
            'project_id' => $project->id,
            'code' => 'NFR-05',
            'requirement_type' => 'non_functional',
            'status' => 'planned',
        ]);

        $this->actingAs($this->adminUser())
            ->get(route('projects.planning', $project))
            ->assertOk()
            ->assertSee('Cafe POS System')
            ->assertSee('FR-01')
            ->assertSee('NFR-05')
            ->assertSee('A cashier can record cash, card, or e-wallet payment');
        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Project billing and quotations')
            ->assertSee('QUO-CAFE-POS-DEMO-001');
        $this->get(route('projects.enhancements', $project))
            ->assertOk()
            ->assertSee('Cafe POS System Project Contract (Sample)')
            ->assertSee('Contract approval: Cafe POS System Project Contract (Sample)')
            ->assertSee('Sample contract sign-off for demonstration only');

        $project->requirements()->create([
            'code' => 'CUSTOM-01',
            'requirement' => 'Cafe-specific custom requirement.',
        ]);
        $seeder->run();

        $this->assertSame(17, $project->requirements()->count());
        $this->assertDatabaseHas('project_requirements', [
            'project_id' => $project->id,
            'code' => 'CUSTOM-01',
            'requirement' => 'Cafe-specific custom requirement.',
        ]);
    }

    public function test_seeded_cafe_proposal_shows_pos_payments_management_and_analytics_screens(): void
    {
        $this->seed(CafePosProjectSeeder::class);
        $project = Project::query()
            ->with(['modules.features', 'requirements'])
            ->where('name', 'Cafe POS System')
            ->firstOrFail();

        $preview = view('projects._website-concept-preview', [
            'project' => $project,
            'proposalText' => $project->proposed_solution,
        ])->render();

        foreach ([
            'Primary experience · cashier POS',
            'Current order',
            'Payments &amp; Gateway',
            'Hosted provider checkout',
            'Cafe Management',
            'Dashboard &amp; Analytics',
            'Illustrative sales trend · sample figures',
            'What this screen covers',
        ] as $content) {
            $this->assertStringContainsString($content, $preview);
        }

        $this->actingAs($this->adminUser());
        $response = $this->post(route('projects.export', $project), [
            'sections' => ['proposal'],
            'flowchart_mode' => 'all',
        ]);
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    private function adminUser(): User
    {
        $this->seed(PlannerRoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}
