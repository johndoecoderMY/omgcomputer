<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;

class CafePosProjectSeeder extends Seeder
{
    public function run(): void
    {
        $project = Project::query()->firstOrCreate(
            ['name' => 'Cafe POS System'],
            [
                'description' => 'Plan a point-of-sale system for cafe counter service, order handling, and sales reporting.',
                'planning_status' => 'planning',
            ],
        );

        $legacySeedValues = [
            'proposed_solution' => 'Build a touch-friendly cafe POS that manages menu items, dine-in and takeaway orders, payment records, kitchen tickets, and sales reporting.',
            'scope_in' => 'Menu and availability management; dine-in and takeaway orders; configurable charges and discounts; payment recording; receipts and kitchen tickets; manager-approved voids and refunds; sales reports; basic ingredient stock alerts.',
        ];

        foreach ([
            'description' => 'Plan a point-of-sale system for cafe counter service, order handling, and sales reporting.',
            'requirements_notes' => 'Confirm the cafe operating model, tax and service-charge rules, receipt needs, payment providers, and local compliance requirements with the cafe owner before implementation. Do not store payment-card details.',
            'business_background' => 'Cafe staff need a consistent way to take orders, communicate with the kitchen, accept payments, and reconcile sales.',
            'user_roles' => "Owner: configure the cafe and review reports.\nManager: manage menu, staff access, and approved adjustments.\nCashier: take orders, accept payments, and issue receipts.\nKitchen staff: view and update order preparation status.",
            'objectives' => "Reduce order and payment-entry errors.\nSpeed up counter service and kitchen communication.\nGive the owner accurate sales and payment summaries.",
            'problem_statement' => 'Paper tickets and manual sales records make it difficult to keep orders accurate, communicate changes, and reconcile daily payments.',
            'proposed_solution' => 'Create a touch-first point-of-sale experience for counter staff, supported by provider-hosted payment checkout, cafe management tools, kitchen workflow, and a live sales dashboard.',
            'scope_in' => 'Touch-friendly POS; dine-in and takeaway orders; menu and staff management; provider-hosted card, FPX, and e-wallet checkout; receipts and kitchen tickets; manager-approved voids and refunds; sales analytics and reconciliation; basic ingredient stock alerts.',
            'scope_out' => 'Payroll, accounting, delivery-marketplace integrations, multi-branch operations, and storage of payment-card data are excluded from the initial release.',
        ] as $field => $value) {
            if (blank($project->getAttribute($field)) || $project->getAttribute($field) === ($legacySeedValues[$field] ?? null)) {
                $project->setAttribute($field, $value);
            }
        }

        if ($project->isDirty()) {
            $project->save();
        }

        $moduleIds = [];
        foreach ([
            [
                'key' => 'pos',
                'name' => 'Point of Sale',
                'description' => 'The primary cashier screen for quick, accurate dine-in and takeaway ordering.',
                'features' => [
                    ['name' => 'Touch-friendly menu and order entry', 'description' => 'Find menu items quickly, choose options, and add quantities or kitchen notes.'],
                    ['name' => 'Dine-in and takeaway workflow', 'description' => 'Capture table or collection details and keep order type visible.'],
                    ['name' => 'Live order total and checkout', 'description' => 'Show subtotal, discounts, configured charges, payment state, and receipt action.'],
                    ['name' => 'Kitchen ticket status', 'description' => 'Send accepted orders to the kitchen and show preparing or ready status.'],
                ],
            ],
            [
                'key' => 'payments',
                'name' => 'Payments & Gateway',
                'description' => 'A clear payment step that hands card and wallet processing to the selected payment provider.',
                'features' => [
                    ['name' => 'Card, FPX, and e-wallet options', 'description' => 'Present the payment methods enabled for the cafe and selected gateway.'],
                    ['name' => 'Hosted provider checkout', 'description' => 'Use the provider flow for sensitive payment entry; the POS does not store card details.'],
                    ['name' => 'Payment confirmation and retry safety', 'description' => 'Record provider references and prevent repeated submissions from creating duplicate sales.'],
                    ['name' => 'Refund and settlement tracking', 'description' => 'Let authorized managers review refunds and reconcile transaction status.'],
                ],
            ],
            [
                'key' => 'management',
                'name' => 'Cafe Management',
                'description' => 'Back-office controls for the menu, staff permissions, stock alerts, and audited exceptions.',
                'features' => [
                    ['name' => 'Menu, category, price, and availability', 'description' => 'Maintain the items shown on the cashier POS and mark sold-out items unavailable.'],
                    ['name' => 'Staff roles and access', 'description' => 'Separate owner, manager, cashier, and kitchen permissions.'],
                    ['name' => 'Controlled voids and refunds', 'description' => 'Require manager access and a recorded reason for sensitive order changes.'],
                    ['name' => 'Ingredient stock alerts', 'description' => 'Track selected ingredients and highlight items that need replenishment.'],
                ],
            ],
            [
                'key' => 'analytics',
                'name' => 'Dashboard & Analytics',
                'description' => 'A management overview of sales trends, payment mix, order volume, and reconciliation.',
                'features' => [
                    ['name' => 'Sales trend dashboard', 'description' => 'Compare daily sales and order counts across a selected date range.'],
                    ['name' => 'Payment method breakdown', 'description' => 'Compare cash, card, FPX, and e-wallet totals for reconciliation.'],
                    ['name' => 'Best-selling menu items', 'description' => 'Review item performance to support menu and stock decisions.'],
                    ['name' => 'Exportable reports', 'description' => 'Filter and export sales summaries for the selected period.'],
                ],
            ],
        ] as $sortOrder => $moduleData) {
            $module = $project->modules()->firstOrCreate(
                ['name' => $moduleData['name']],
                [
                    'description' => $moduleData['description'],
                    'sort_order' => $sortOrder,
                ],
            );
            $moduleIds[$moduleData['key']] = $module->id;

            foreach ($moduleData['features'] as $feature) {
                $module->features()->firstOrCreate(
                    ['name' => $feature['name']],
                    [
                        'description' => $feature['description'],
                        'priority' => 'must',
                        'status' => 'planned',
                    ],
                );
            }
        }

        $requirements = [
            [
                'code' => 'BR-01',
                'requirement_type' => 'business',
                'priority' => 'must',
                'requirement' => 'The cafe can record orders and sales through one POS workflow, reducing manual order and payment tracking.',
                'user_story' => 'As the cafe owner, I want orders and sales recorded in one system so daily operations do not depend on paper notes.',
                'acceptance_criteria' => 'Each completed sale has an order record, item details, totals, payment method, and timestamp.',
            ],
            [
                'code' => 'BR-02',
                'requirement_type' => 'business',
                'priority' => 'must',
                'requirement' => 'The owner can review sales and payment totals to support daily reconciliation and operating decisions.',
                'user_story' => 'As the owner, I want to compare sales by date and payment method so I can reconcile the cafe takings.',
                'acceptance_criteria' => 'A date-based report shows order count, gross sales, discounts, refunds, and totals by payment method.',
            ],
            [
                'code' => 'BR-03',
                'requirement_type' => 'business',
                'priority' => 'must',
                'requirement' => 'Price changes, discounts, voids, and refunds are limited to authorized staff and can be reviewed.',
                'user_story' => 'As the owner, I want sensitive sales changes controlled and recorded so I can review exceptions.',
                'acceptance_criteria' => 'Restricted actions require manager permission and record the actor, time, reason, and affected order.',
            ],
            [
                'code' => 'FR-01',
                'requirement_type' => 'functional',
                'priority' => 'must',
                'requirement' => 'An authorized manager can manage menu categories, items, prices, options, and availability.',
                'user_story' => 'As a manager, I want to maintain the menu so cashiers can only sell current items at approved prices.',
                'acceptance_criteria' => 'Managers can add, edit, and deactivate menu entries; unavailable items cannot be added to new orders.',
            ],
            [
                'code' => 'FR-02',
                'requirement_type' => 'functional',
                'priority' => 'must',
                'requirement' => 'A cashier can create dine-in and takeaway orders with quantities, item options, notes, and a table or collection identifier.',
                'user_story' => 'As a cashier, I want to capture the order type and item details so the kitchen receives clear instructions.',
                'acceptance_criteria' => 'The cashier can add, change, and remove items before payment; dine-in orders identify a table and takeaway orders identify a collection order.',
            ],
            [
                'code' => 'FR-03',
                'requirement_type' => 'functional',
                'priority' => 'must',
                'requirement' => 'The POS calculates item totals, discounts, tax, and service charges using manager-configured rules.',
                'user_story' => 'As a cashier, I want to see a correct total and its breakdown before collecting payment.',
                'acceptance_criteria' => 'The order shows subtotal, each discount or charge, and final total; configured rates can be changed by an authorized manager.',
            ],
            [
                'code' => 'FR-04',
                'requirement_type' => 'functional',
                'priority' => 'must',
                'requirement' => 'A cashier can record cash, card, or e-wallet payment and issue a receipt without storing card details.',
                'user_story' => 'As a cashier, I want to record the confirmed tender and provide a receipt so each order has a clear payment record.',
                'acceptance_criteria' => 'The payment method and amount are recorded; an order is marked paid only after confirmation; no card number or security code is stored.',
            ],
            [
                'code' => 'FR-05',
                'requirement_type' => 'functional',
                'priority' => 'should',
                'requirement' => 'The kitchen can view order tickets and update preparation status.',
                'user_story' => 'As kitchen staff, I want to see new orders and mark their progress so the counter can give accurate updates.',
                'acceptance_criteria' => 'A new accepted order appears with its items, options, notes, and order identifier; staff can mark it preparing and ready.',
            ],
            [
                'code' => 'FR-06',
                'requirement_type' => 'functional',
                'priority' => 'must',
                'requirement' => 'An authorized manager can void an order or record a refund with a reason.',
                'user_story' => 'As a manager, I want to correct an exceptional sale while retaining an audit record.',
                'acceptance_criteria' => 'A void or refund requires permission and a reason; the original sale remains visible in reports with its adjusted status.',
            ],
            [
                'code' => 'FR-07',
                'requirement_type' => 'functional',
                'priority' => 'should',
                'requirement' => 'The owner can view and export sales reports by date range, menu item, order type, and payment method.',
                'user_story' => 'As the owner, I want reports that explain what sold and how customers paid so I can plan cafe operations.',
                'acceptance_criteria' => 'Authorized users can filter the report by date range and export the displayed summary as CSV.',
            ],
            [
                'code' => 'FR-08',
                'requirement_type' => 'functional',
                'priority' => 'could',
                'requirement' => 'The cafe can track selected ingredient stock and receive a low-stock warning.',
                'user_story' => 'As a manager, I want to monitor selected ingredients so I can plan replenishment before stock runs out.',
                'acceptance_criteria' => 'A manager can set a stock threshold and sees a warning when a tracked ingredient reaches or falls below it.',
            ],
            [
                'code' => 'NFR-01',
                'requirement_type' => 'non_functional',
                'priority' => 'must',
                'requirement' => 'The system enforces role-based access and protects order and customer information.',
                'user_story' => 'As the owner, I want each staff member to have only the access needed for their role.',
                'acceptance_criteria' => 'Owner, manager, cashier, and kitchen permissions are distinct; payment-card data is not retained by the POS.',
            ],
            [
                'code' => 'NFR-02',
                'requirement_type' => 'non_functional',
                'priority' => 'should',
                'requirement' => 'The checkout interface is usable on the cafe counter tablet and desktop display.',
                'user_story' => 'As a cashier, I want clear, touch-friendly controls so I can operate the POS during busy service.',
                'acceptance_criteria' => 'Core order and payment actions are readable and operable on supported tablet and desktop sizes, with keyboard access for primary actions.',
            ],
            [
                'code' => 'NFR-03',
                'requirement_type' => 'non_functional',
                'priority' => 'should',
                'requirement' => 'Common menu and checkout actions respond within two seconds under the agreed test workload.',
                'user_story' => 'As a cashier, I want order entry and checkout to remain responsive during normal service.',
                'acceptance_criteria' => 'With the agreed sample menu and test workload, menu loading, order updates, and total calculation each complete within two seconds.',
            ],
            [
                'code' => 'NFR-04',
                'requirement_type' => 'non_functional',
                'priority' => 'must',
                'requirement' => 'Order and payment records are backed up and can be restored.',
                'user_story' => 'As the owner, I want to recover business records after an operational or technical failure.',
                'acceptance_criteria' => 'Backups run at the agreed frequency, are access-controlled, and a documented restore test succeeds before launch.',
            ],
            [
                'code' => 'NFR-05',
                'requirement_type' => 'non_functional',
                'priority' => 'must',
                'requirement' => 'Retrying a payment or order submission does not create duplicate completed sales.',
                'user_story' => 'As a cashier, I want safe retries when a connection is interrupted so customers are not charged twice.',
                'acceptance_criteria' => 'Repeated submission of the same checkout attempt results in at most one completed sale and one corresponding payment record.',
            ],
        ];

        $requirementModules = [
            'FR-01' => 'management',
            'FR-02' => 'pos',
            'FR-03' => 'pos',
            'FR-04' => 'payments',
            'FR-05' => 'pos',
            'FR-06' => 'management',
            'FR-07' => 'analytics',
            'FR-08' => 'management',
            'NFR-02' => 'pos',
            'NFR-03' => 'pos',
            'NFR-05' => 'payments',
        ];

        foreach ($requirements as $sortOrder => $requirement) {
            $code = $requirement['code'];
            unset($requirement['code']);

            $projectRequirement = $project->requirements()->firstOrCreate(
                ['code' => $code],
                [
                    ...$requirement,
                    'status' => 'planned',
                    'is_completed' => false,
                    'sort_order' => $sortOrder,
                    'project_module_id' => isset($requirementModules[$code])
                        ? $moduleIds[$requirementModules[$code]]
                        : null,
                ],
            );

            if (isset($requirementModules[$code]) && ! $projectRequirement->project_module_id) {
                $projectRequirement->update([
                    'project_module_id' => $moduleIds[$requirementModules[$code]],
                ]);
            }
        }

        $this->seedContractExample($project);
    }

    private function seedContractExample(Project $project): void
    {
        $quotation = $project->billingDocuments()->firstOrCreate(
            ['number' => 'QUO-CAFE-POS-DEMO-001'],
            [
                'type' => 'quotation',
                'status' => 'draft',
                'customer_name' => 'Cafe POS Demo Client (Sample)',
                'customer_email' => 'cafe-pos-demo@example.test',
                'issue_date' => today(),
                'due_date' => today()->addDays(14),
                'subtotal' => 18500,
                'tax_rate' => 0,
                'tax_amount' => 0,
                'total' => 18500,
                'paid_amount' => 0,
                'notes' => 'Sample quotation only. Confirm tax treatment and final terms with the client before sending.',
                'project_scope' => 'Cafe POS ordering, hosted payment gateway integration, cafe management, kitchen workflow, sales analytics, and staff handover.',
                'included_revision_rounds' => 2,
                'project_due_date' => today()->addWeeks(8),
                'payment_terms' => '40% on written acceptance, 40% on staging approval, and 20% on launch handover.',
                'project_proposal' => 'Deliver a touch-friendly cafe POS with secure provider-hosted payments, back-office controls, and actionable sales reporting.',
                'project_payment_methods' => ['bank_transfer'],
                'project_maintenance_terms' => 'Post-launch maintenance is not included in this sample quotation and must be agreed separately.',
                'requires_client_signoff' => true,
            ],
        );

        foreach ([
            ['description' => 'Touch-friendly POS and kitchen order workflow', 'unit_price' => 6800],
            ['description' => 'Hosted payment gateway integration', 'unit_price' => 3600],
            ['description' => 'Cafe menu, staff, and management tools', 'unit_price' => 4300],
            ['description' => 'Sales dashboard, reporting, and staff handover', 'unit_price' => 3800],
        ] as $lineItem) {
            $quotation->items()->firstOrCreate(
                ['description' => $lineItem['description']],
                [
                    'quantity' => 1,
                    'unit_price' => $lineItem['unit_price'],
                    'line_total' => $lineItem['unit_price'],
                ],
            );
        }

        $contractTitle = 'Cafe POS System Project Contract (Sample)';
        $contractPath = 'project-documents/cafe-pos-system-project-contract-sample.pdf';
        $disk = Storage::disk('local');

        if (! $disk->exists($contractPath)) {
            $pdf = new Mpdf(['format' => 'A4']);
            $pdf->SetTitle($contractTitle);
            $pdf->WriteHTML('
                <style>
                    body { font-family: dejavusans, sans-serif; color: #263746; font-size: 10pt; line-height: 1.5; }
                    h1 { color: #145b73; font-size: 22pt; margin-bottom: 4pt; }
                    h2 { color: #145b73; font-size: 13pt; margin: 18pt 0 5pt; }
                    .notice { padding: 10pt; background: #fff3cd; border: 1px solid #e8c85b; font-weight: bold; }
                    .muted { color: #687782; }
                    table { width: 100%; border-collapse: collapse; }
                    th, td { padding: 7pt; border-bottom: 1px solid #d9e1e5; text-align: left; }
                    th { background: #edf3f5; }
                    .signature { width: 48%; display: inline-block; margin-top: 30pt; }
                    .line { border-top: 1px solid #637984; padding-top: 5pt; margin-top: 28pt; }
                </style>
                <div class="notice">DEMO CONTRACT - NOT FOR SIGNATURE. Replace sample parties, price, dates, and terms before client use.</div>
                <h1>Cafe POS System Project Contract</h1>
                <p class="muted">Sample agreement for the Cafe POS System project. Prepared '.e(now()->format('j M Y')).'.</p>
                <p><strong>Service provider:</strong> OMG Computer<br><strong>Client:</strong> Cafe POS Demo Client (Sample)</p>
                <h2>1. Project scope and deliverables</h2>
                <p>The provider will plan and deliver a touch-friendly point-of-sale experience for cafe counter staff, including:</p>
                <ul>
                    <li>Dine-in and takeaway ordering, order totals, receipts, and kitchen ticket status.</li>
                    <li>Integration with one mutually selected provider-hosted payment gateway. Card details remain with the payment provider.</li>
                    <li>Menu, availability, staff-role, and manager-controlled refund or void workflows.</li>
                    <li>Sales trend, payment mix, best-selling items, and exportable reporting screens.</li>
                    <li>Project handover notes and one staff walkthrough.</li>
                </ul>
                <p>Payroll, accounting, delivery-marketplace integrations, multi-branch operations, hardware, gateway fees, and migration of historical sales are excluded unless separately agreed in writing.</p>
                <h2>2. Schedule and client responsibilities</h2>
                <p>The illustrative delivery period is eight weeks from kickoff, subject to timely client feedback, content, menu data, access, and payment-provider onboarding. The client is responsible for merchant accounts, provider fees, tax rules, and approval of the final operating requirements.</p>
                <h2>3. Price and payment milestones</h2>
                <table><thead><tr><th>Milestone</th><th>Share</th><th>Sample amount</th></tr></thead><tbody>
                    <tr><td>Written acceptance and kickoff</td><td>40%</td><td>RM 7,400.00</td></tr>
                    <tr><td>Staging review</td><td>40%</td><td>RM 7,400.00</td></tr>
                    <tr><td>Launch handover</td><td>20%</td><td>RM 3,700.00</td></tr>
                    <tr><th colspan="2">Sample project fee (tax treatment to confirm)</th><th>RM 18,500.00</th></tr>
                </tbody></table>
                <h2>4. Review, changes, and acceptance</h2>
                <p>The sample fee includes two consolidated revision rounds during staging. New features, integrations, or changes to approved scope require written approval and may affect the schedule and fee. The client will review each milestone and provide written acceptance or a list of material issues.</p>
                <h2>5. Security, handover, and support</h2>
                <p>Payment-card data will not be stored by the POS. The client must protect its own credentials and payment-provider account. Source access, backups, staff training, warranty period, ongoing maintenance, and ownership transfer must be confirmed in the final signed agreement.</p>
                <h2>6. Signatures</h2>
                <p>This sample is unsigned and creates no client approval record.</p>
                <div class="signature"><div class="line">For OMG Computer<br>Name / date</div></div>
                <div class="signature"><div class="line">For the client<br>Authorized name / date</div></div>
                <p class="muted">This demonstration document is not legal advice. Have final commercial and legal terms reviewed before use.</p>
            ');
            $disk->put($contractPath, $pdf->Output('', 'S'));
        }

        $contract = $project->projectDocuments()->firstOrCreate(
            ['title' => $contractTitle],
            [
                'category' => 'contract',
                'path' => $contractPath,
                'original_name' => 'cafe-pos-system-project-contract-sample.pdf',
                'mime_type' => 'application/pdf',
                'size' => $disk->size($contractPath),
                'visible_to_customer' => false,
                'document_date' => today(),
            ],
        );

        $project->approvals()->firstOrCreate(
            ['type' => 'deliverable', 'title' => 'Contract approval: '.$contract->title],
            [
                'status' => 'pending',
                'description' => 'Sample contract sign-off for demonstration only. Replace the sample parties and terms before requesting client approval.',
                'requires_signature' => true,
            ],
        );
    }
}
