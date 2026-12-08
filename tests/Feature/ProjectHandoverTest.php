<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectChecklist;
use App\Models\ProjectChecklistItem;
use App\Models\ProjectDocument;
use App\Models\User;
use Database\Seeders\PlannerRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectHandoverTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_workspace_combines_navigation_and_supports_a_client_handover_checklist(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $project = Project::query()->create(['name' => 'Website launch']);
        $this->actingAs($admin);

        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Project overview')
            ->assertSee('Plan &amp; build', false)
            ->assertSee('Delivery &amp; handover', false)
            ->assertSee('Open project workspace');

        $this->get(route('projects.planning', $project))
            ->assertOk()
            ->assertSee('Project workspace')
            ->assertSee('Plan &amp; build', false)
            ->assertSee('Delivery &amp; handover', false);

        $this->get(route('projects.enhancements', $project))
            ->assertOk()
            ->assertSee('Client handover')
            ->assertSee('Start handover')
            ->assertSee('Never store passwords here');

        $this->post(route('projects.enhancements.handover.start', $project))
            ->assertRedirect()
            ->assertSessionHas('success', 'Client handover checklist is ready.');

        $checklist = ProjectChecklist::query()->where('project_id', $project->id)->firstOrFail();
        $this->assertSame('Client handover', $checklist->title);
        $this->assertSame(8, $checklist->items()->count());
        $this->assertSame(8, $checklist->items()->where('is_required', true)->count());

        $this->post(route('projects.enhancements.handover.start', $project))->assertRedirect();
        $this->assertSame(1, ProjectChecklist::query()->where('project_id', $project->id)->count());
        $this->assertSame(8, ProjectChecklistItem::query()->where('project_checklist_id', $checklist->id)->count());

        $item = $checklist->items()->firstOrFail();
        $this->patch(route('projects.enhancements.checklists.toggle', [$project, $item]))
            ->assertRedirect();
        $this->assertDatabaseHas('project_checklist_items', [
            'id' => $item->id,
            'is_completed' => true,
            'completed_by' => $admin->id,
        ]);

        $this->get(route('projects.enhancements', $project))
            ->assertOk()
            ->assertSee('1 of 8 required items complete')
            ->assertSee('13%');
    }

    public function test_customers_cannot_create_a_client_handover_checklist(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $project = Project::query()->create(['name' => 'Customer website']);

        $this->actingAs($customer)
            ->post(route('projects.enhancements.handover.start', $project))
            ->assertForbidden();

        $this->assertDatabaseCount('project_checklists', 0);
    }

    public function test_handover_signoff_is_gated_and_records_the_customer_approval(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $project = Project::query()->create([
            'name' => 'Website handover approval',
            'planning_status' => 'client_review',
            'customer_user_id' => $customer->id,
        ]);
        $this->actingAs($admin);
        $this->post(route('projects.enhancements.handover.start', $project))->assertRedirect();
        $checklist = ProjectChecklist::query()->where('project_id', $project->id)->firstOrFail();
        $items = $checklist->items()->where('title', '!=', 'Client sign-off recorded')->get();

        $this->post(route('projects.enhancements.handover.approval', $project))
            ->assertUnprocessable();
        foreach ($items as $item) {
            $this->patch(route('projects.enhancements.checklists.toggle', [$project, $item]))
                ->assertRedirect();
        }

        $this->post(route('projects.enhancements.handover.approval', $project))
            ->assertRedirect();
        $approval = $project->approvals()->firstOrFail();
        $this->assertTrue($approval->requires_signature);
        $this->assertSame('pending', $approval->status);

        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Waiting for client sign-off');

        $this->actingAs($customer)
            ->patch(route('projects.enhancements.approvals.respond', [$project, $approval]), [
                'status' => 'approved',
                'signer_name' => 'Authorized Client',
                'acceptance_confirmed' => '1',
                'signature_data' => $this->signatureData(),
            ])->assertRedirect();

        $this->assertDatabaseHas('project_approvals', [
            'id' => $approval->id,
            'status' => 'approved',
            'signer_name' => 'Authorized Client',
            'responded_by_user_id' => $customer->id,
        ]);
        $this->assertNotNull($approval->fresh()->signature_path);
        $this->assertDatabaseHas('project_checklist_items', [
            'project_checklist_id' => $checklist->id,
            'title' => 'Client sign-off recorded',
            'is_completed' => true,
            'completed_by' => $customer->id,
        ]);

        $this->actingAs($admin)->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Client handover complete');
    }

    public function test_contract_signoff_shares_the_document_with_the_customer(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        Storage::fake('local');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $project = Project::query()->create([
            'name' => 'Contract sign-off project',
            'customer_user_id' => $customer->id,
        ]);

        $this->actingAs($admin)
            ->post(route('projects.enhancements.documents.store', $project), [
                'title' => 'Website services contract',
                'category' => 'contract',
                'request_client_approval' => '1',
                'file' => UploadedFile::fake()->create('website-contract.pdf', 20, 'application/pdf'),
            ])->assertRedirect()
            ->assertSessionHas('success', 'Contract uploaded and sent to the client for sign-off.');

        $document = ProjectDocument::query()->firstOrFail();
        $approval = $project->approvals()->firstOrFail();
        $this->assertTrue($document->visible_to_customer);
        $this->assertTrue($approval->requires_signature);
        Storage::disk('local')->assertExists($document->path);

        $this->actingAs($customer)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Contract approval: Website services contract')
            ->assertSee('Website services contract')
            ->assertSee('Draw your signature')
            ->assertSee('Upload signature image')
            ->assertSee('Preview signature');

        $this->actingAs($customer)
            ->patch(route('projects.enhancements.approvals.respond', [$project, $approval]), [
                'status' => 'approved',
                'signer_name' => 'Authorized Client',
                'acceptance_confirmed' => '1',
            ])->assertRedirect()
            ->assertSessionHasErrors('signature_data');
        $this->assertSame('pending', $approval->fresh()->status);

        $this->actingAs($customer)
            ->patch(route('projects.enhancements.approvals.respond', [$project, $approval]), [
                'status' => 'approved',
                'signer_name' => 'Authorized Client',
                'acceptance_confirmed' => '1',
                'signature_data' => $this->signatureData(false),
            ])->assertRedirect()
            ->assertSessionHasErrors('signature_data');
        $this->assertSame('pending', $approval->fresh()->status);

        $this->actingAs($customer)
            ->patch(route('projects.enhancements.approvals.respond', [$project, $approval]), [
                'status' => 'approved',
                'signer_name' => 'Authorized Client',
                'acceptance_confirmed' => '1',
                'signature_data' => $this->signatureData(),
            ])->assertRedirect();

        $approval->refresh();
        $this->assertSame('approved', $approval->status);
        $this->assertSame('Authorized Client', $approval->signer_name);
        $this->assertNotNull($approval->signature_path);
        Storage::disk('local')->assertExists($approval->signature_path);
        $this->actingAs($customer)
            ->get(route('projects.enhancements.approvals.signature', [$project, $approval]))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
        $this->actingAs(User::factory()->create()->assignRole('customer'))
            ->get(route('projects.enhancements.approvals.signature', [$project, $approval]))
            ->assertNotFound();
        $this->actingAs($customer)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee(route('projects.enhancements.approvals.signature', [$project, $approval]), false);
        $project->load([
            'approvals.respondedBy',
            'projectDocuments' => fn ($query) => $query->where('category', 'contract'),
        ]);
        $pdfHtml = view('projects.pdf', [
            'project' => $project,
            'sections' => ['contracts'],
            'flowCharts' => collect(),
            'flowChartImages' => collect(),
            'projectPhotos' => collect(),
            'contractDocuments' => $project->projectDocuments,
            'handoverDocuments' => collect(),
        ])->render();
        $this->assertStringContainsString(
            'data:image/png;base64,'.base64_encode(Storage::disk('local')->get($approval->signature_path)),
            $pdfHtml,
        );
    }

    private function signatureData(bool $withInk = true): string
    {
        $image = imagecreatetruecolor(800, 240);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 20, 35, 45);
        imagefill($image, 0, 0, $white);
        if ($withInk) {
            imageline($image, 50, 150, 300, 90, $black);
        }
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($png);
    }
}
