@extends('layouts.app')

@section('title', $editing ? 'Edit Draft' : 'Create Billing Document')

@push('styles')
    <style>
        [contenteditable][data-placeholder]:empty::before {
            color: var(--falcon-gray-600);
            content: attr(data-placeholder);
            pointer-events: none;
        }
    </style>
@endpush

@section('content')
@php
    $projectScopeHtml = app(\App\Support\RepairTicketIssueSanitizer::class)
        ->sanitize((string) old('project_scope', $document->project_scope ?? ''));
    $existingMaintenanceTerms = (string) old('project_maintenance_terms', $document->project_maintenance_terms ?? '');
    $maintenancePlan = old('maintenance_plan', $existingMaintenanceTerms !== '' ? 'custom' : 'none');
    $existingPaymentTerms = (string) old('payment_terms', $document->payment_terms ?? '');
    $paymentScheduleMode = old('payment_schedule_mode', $existingPaymentTerms !== '' ? 'custom' : 'builder');
    $paymentMilestones = old('payment_milestones');
    if (! is_array($paymentMilestones) || $paymentMilestones === []) {
        $paymentMilestones = [['stage' => 'Deposit', 'amount_type' => 'percent', 'amount' => '', 'due_date' => '']];
    }
    $paymentMilestones = array_slice($paymentMilestones, 0, 10);
@endphp
<div class="container-fluid py-3" data-project-ajax-root>
    <x-page-header eyebrow="Billing" :title="$editing ? (($document->status === 'rejected' ? 'Edit rejected quotation ' : 'Edit draft ') . $document->number) : 'Create ' . $type" :back-url="$editing ? route('billing.documents.show', $document) : ($project ? route('projects.show', $project) : route('billing.index'))" :back-label="$editing ? 'Back to document' : ($project ? 'Back to project' : 'Back to billing')" />
    @if (session('info'))<div class="alert alert-info">{{ session('info') }}</div>@endif
    @if ($ticket)<div class="alert alert-info">Quotation for repair ticket <a href="{{ route('tickets.show', $ticket) }}">{{ $ticket->ticket_number }}</a>. Customer and issue details have been prefilled.</div>@endif
    @if ($project)<div class="alert alert-info">Billing document for project <a href="{{ route('projects.show', $project) }}">{{ $project->name }}</a>. Customer details have been prefilled where available.</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ $formAction }}" data-offline-draft="billing-document">
        @csrf
        @if ($editing)@method('PUT')@endif
        <input type="hidden" name="type" value="{{ $type }}">
        @if ($ticket)<input type="hidden" name="repair_ticket_id" value="{{ $ticket->id }}">@endif
        @if (!empty($ticketModal) && $ticketModal && $ticket)
            <input type="hidden" name="modal_return_to_ticket" value="{{ $ticket->id }}">
        @endif
        @if ($project)<input type="hidden" name="project_id" value="{{ $project->id }}">@endif
        @if (! $editing && $project && request()->ajax() && request()->filled('project_id'))
            <input type="hidden" name="modal_return_to_project" value="1">
        @endif
        <div class="card mb-3"><div class="card-header fw-semibold">Customer and dates</div><div class="card-body row g-3">
            @if (! empty($customerRecipients))
                <div class="col-12">
                    <label class="form-label" for="customer-recipient">Select customer record or account</label>
                    <select class="form-select" id="customer-recipient" name="customer_recipient_key">
                        <option value="">Choose a customer...</option>
                        @foreach (['Customer records', 'Customer accounts'] as $groupName)
                            @php($groupRecipients = collect($customerRecipients)->where('group', $groupName))
                            @if ($groupRecipients->isNotEmpty())
                                <optgroup label="{{ $groupName }}">
                                    @foreach ($groupRecipients as $recipient)
                                        <option value="{{ $recipient['key'] }}"
                                            data-name="{{ $recipient['name'] }}"
                                            data-email="{{ $recipient['email'] }}"
                                            data-phone="{{ $recipient['phone'] }}"
                                            data-address="{{ $recipient['address'] }}"
                                            @selected(old('customer_recipient_key', $selectedCustomerRecipientKey) === $recipient['key'])>
                                            {{ $recipient['name'] }}{{ $recipient['email'] ? ' · '.$recipient['email'] : '' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    <div class="form-text">Choose a saved customer record or registered customer account to fill the details below.</div>
                </div>
            @endif
            @if ($projectRecipients->isNotEmpty())
                <div class="col-12">
                    <label class="form-label" for="project-recipient">Customer recipient from this project</label>
                    <select class="form-select" id="project-recipient" name="recipient_key">
                        @foreach ($projectRecipients as $recipient)
                            <option value="{{ $recipient['key'] }}"
                                data-name="{{ $recipient['name'] }}"
                                data-email="{{ $recipient['email'] }}"
                                data-phone="{{ $recipient['phone'] }}"
                                data-address="{{ $recipient['address'] }}"
                                @selected(old('recipient_key', $selectedRecipientKey) === $recipient['key'])>
                                {{ $recipient['name'] }}{{ $recipient['email'] ? ' · '.$recipient['email'] : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Selecting a linked customer fills in the quotation recipient details below.</div>
                </div>
            @endif
            <div class="col-md-6"><label class="form-label" for="customer_name">Customer name</label><input class="form-control" id="customer_name" name="customer_name" value="{{ old('customer_name', $document->customer_name) }}" required></div>
            <div class="col-md-3"><label class="form-label" for="customer_email">Email</label><input class="form-control" id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', $document->customer_email) }}"></div>
            <div class="col-md-3"><label class="form-label" for="customer_phone">Phone</label><x-phone-input id="customer_phone" name="customer_phone" :value="old('customer_phone', $document->customer_phone)" /></div>
            <div class="col-md-6"><label class="form-label" for="customer_address">Billing address</label><textarea class="form-control" id="customer_address" name="customer_address" rows="2">{{ old('customer_address', $document->customer_address) }}</textarea></div>
            <div class="col-md-3"><label class="form-label" for="issue_date">Issue date</label><input class="form-control" id="issue_date" name="issue_date" type="date" value="{{ old('issue_date', $document->issue_date?->format('Y-m-d') ?? now('Asia/Kuala_Lumpur')->toDateString()) }}" required></div>
            <div class="col-md-3"><label class="form-label" for="due_date">Due date</label><input class="form-control" id="due_date" name="due_date" type="date" value="{{ old('due_date', $document->due_date?->format('Y-m-d')) }}">@if ($project && $type !== 'invoice')<div class="form-text">Quotation/payment date, separate from the project target date.</div>@endif</div>
        </div></div>
        @if ($type === 'quotation')
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-check">
                        <input class="form-check-input" id="requires_client_signoff" name="requires_client_signoff"
                            type="checkbox" value="1" @checked((bool) old('requires_client_signoff', $document->requires_client_signoff ?? false))
                            data-offline-draft-field="requires_client_signoff">
                        <label class="form-check-label fw-semibold" for="requires_client_signoff">Require client sign-off before converting to an invoice</label>
                    </div>
                    <div class="form-text ms-4">Optional and off by default. Useful for B2B approval: the client confirms with their name, and the system records the account (if signed in) and date. This is an approval record, not a certified digital-signature service.</div>
                </div>
            </div>
        @endif
        @if ($project && $type !== 'invoice')
            <div class="card mb-3">
                <div class="card-header fw-semibold">Project scope and terms</div>
                <div class="card-body row g-3">
                    <div class="col-12">
                        <label class="form-label" for="project_proposal">{{ __('billing.project_terms.proposal') }}</label>
                        <textarea class="form-control" id="project_proposal" name="project_proposal" rows="4" maxlength="5000" placeholder="{{ __('billing.project_terms.proposal_placeholder') }}">{{ old('project_proposal', $document->project_proposal ?: $project?->proposed_solution) }}</textarea>
                        <div class="form-text">{{ __('billing.project_terms.proposal_help') }} {{ __('billing.project_terms.proposal_quotation_note') }}</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" id="project_scope_label" for="project_scope_editor">Included scope</label>
                        <div class="border rounded-2" data-project-scope-editor>
                            <div class="d-flex flex-wrap gap-1 border-bottom p-2" role="toolbar" aria-label="Included scope formatting">
                                <button class="btn btn-sm btn-light border" type="button" data-project-scope-command="bold" aria-label="Bold" title="Bold"><span class="bi bi-type-bold" aria-hidden="true"></span></button>
                                <button class="btn btn-sm btn-light border" type="button" data-project-scope-command="italic" aria-label="Italic" title="Italic"><span class="bi bi-type-italic" aria-hidden="true"></span></button>
                                <span class="vr mx-1"></span>
                                <button class="btn btn-sm btn-light border" type="button" data-project-scope-command="insertUnorderedList" aria-label="Bulleted list" title="Bulleted list"><span class="bi bi-list-ul" aria-hidden="true"></span></button>
                                <button class="btn btn-sm btn-light border" type="button" data-project-scope-command="insertOrderedList" aria-label="Numbered list" title="Numbered list"><span class="bi bi-list-ol" aria-hidden="true"></span></button>
                                <button class="btn btn-sm btn-light border ms-auto" type="button" data-project-scope-command="removeFormat" aria-label="Clear formatting" title="Clear formatting"><span class="bi bi-eraser" aria-hidden="true"></span></button>
                            </div>
                            <div class="form-control border-0 rounded-0 p-3" id="project_scope_editor" contenteditable="true" role="textbox" aria-labelledby="project_scope_label" aria-multiline="true" aria-describedby="project-scope-help project-scope-count" data-placeholder="List the agreed pages, features, and deliverables..." data-offline-draft-editor-for="project_scope" style="min-height: 8rem;">{!! $projectScopeHtml !!}</div>
                        </div>
                        <textarea class="d-none" id="project_scope" name="project_scope" maxlength="20000" aria-hidden="true" tabindex="-1" data-offline-draft-field="project_scope">{{ old('project_scope', $document->project_scope) }}</textarea>
                        <div class="d-flex justify-content-between gap-3 mt-1">
                            <div class="form-text" id="project-scope-help">Be specific about included deliverables. Additional requirements can be quoted separately.</div>
                            <div class="form-text text-nowrap" id="project-scope-count" aria-live="polite">0 / 5000</div>
                        </div>
                        <div class="invalid-feedback" data-project-scope-error></div>
                        <div class="form-text">Be specific about included deliverables. Additional requirements can be quoted separately.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="included_revision_rounds">Revision rounds included (maximum 3)</label>
                        <input class="form-control" id="included_revision_rounds" name="included_revision_rounds" type="number" min="0" max="3" step="1" value="{{ old('included_revision_rounds', $document->included_revision_rounds ?? 3) }}" required>
                        <div class="form-text">One round means one consolidated set of feedback.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="project_due_date">Target completion date</label>
                        <input class="form-control" id="project_due_date" name="project_due_date" type="date" value="{{ old('project_due_date', $document->project_due_date?->format('Y-m-d')) }}">
                        <div class="form-text">Starts after agreed initial payment and receipt of required content/access.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="payment_terms">Payment schedule</label>
                        <select class="form-select mb-2" id="payment_schedule_mode" name="payment_schedule_mode" data-offline-draft-field="payment_schedule_mode">
                            <option value="builder" @selected($paymentScheduleMode === 'builder')>Build a milestone schedule</option>
                            <option value="custom" @selected($paymentScheduleMode === 'custom')>Use custom wording</option>
                        </select>
                        <div data-payment-schedule-builder>
                            <div class="form-text mb-2">Add each deposit or milestone. Choose its amount and use the calendar for a fixed due date, or describe the trigger in the milestone name.</div>
                            <div class="d-grid gap-2" id="payment-milestones">
                                @foreach ($paymentMilestones as $index => $milestone)
                                    <div class="border rounded p-2" data-payment-milestone>
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-3">
                                                <label class="form-label">Milestone / due when</label>
                                                <input class="form-control" name="payment_milestones[{{ $index }}][stage]" value="{{ $milestone['stage'] ?? '' }}" placeholder="e.g. Deposit or after design approval" maxlength="100" data-payment-field="stage" data-offline-draft-field="payment_milestones[{{ $index }}][stage]">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Amount</label>
                                                <div class="input-group">
                                                    <input class="form-control" name="payment_milestones[{{ $index }}][amount]" type="number" min="0" step="0.01" value="{{ $milestone['amount'] ?? '' }}" aria-label="Milestone amount" data-payment-field="amount" data-offline-draft-field="payment_milestones[{{ $index }}][amount]">
                                                    <select class="form-select" name="payment_milestones[{{ $index }}][amount_type]" aria-label="Amount type" data-payment-field="amount_type" data-offline-draft-field="payment_milestones[{{ $index }}][amount_type]">
                                                        <option value="percent" @selected(($milestone['amount_type'] ?? 'percent') === 'percent')>%</option>
                                                        <option value="fixed" @selected(($milestone['amount_type'] ?? 'percent') === 'fixed')>RM</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Due date (optional)</label>
                                                <input class="form-control" name="payment_milestones[{{ $index }}][due_date]" type="date" value="{{ $milestone['due_date'] ?? '' }}" data-payment-field="due_date" data-offline-draft-field="payment_milestones[{{ $index }}][due_date]">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Payment method</label>
                                                <select class="form-select" name="payment_milestones[{{ $index }}][payment_method]" data-payment-field="payment_method" data-offline-draft-field="payment_milestones[{{ $index }}][payment_method]">
                                                    <option value="">Choose later</option>
                                                    @foreach (\App\Models\BillingPayment::METHODS as $method)
                                                        <option value="{{ $method }}" @selected(($milestone['payment_method'] ?? '') === $method)>{{ __('billing.pdf.payment_method_'.$method) }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-1">
                                                <button class="btn btn-outline-danger w-100" type="button" data-remove-payment-milestone aria-label="Remove payment milestone"><span class="bi bi-trash" aria-hidden="true"></span></button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <button class="btn btn-sm btn-outline-primary mt-2" type="button" id="add-payment-milestone"><span class="bi bi-plus me-1" aria-hidden="true"></span>Add milestone</button>
                        </div>
                        <textarea class="form-control mt-2" id="payment_terms" name="payment_terms" rows="3" maxlength="5000" data-offline-draft-field="payment_terms">{{ $existingPaymentTerms }}</textarea>
                        <div class="form-text" data-payment-schedule-help>Review the generated schedule here. Choose custom wording to edit it directly.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="project_payment_methods">{{ __('billing.project_terms.payment_methods') }}</label>
                        <select class="form-select" id="project_payment_methods" name="project_payment_methods[]" multiple>
                            @foreach (\App\Models\BillingPayment::METHODS as $method)
                                <option value="{{ $method }}" @selected(in_array($method, old('project_payment_methods', $document->project_payment_methods ?? []), true))>
                                    {{ __('billing.pdf.payment_method_'.$method) }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">{{ __('billing.project_terms.payment_methods_help') }} Methods selected for milestones are added automatically.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="maintenance_plan">{{ __('billing.project_terms.maintenance') }}</label>
                        <select class="form-select" id="maintenance_plan" name="maintenance_plan" data-offline-draft-field="maintenance_plan">
                            <option value="none" @selected($maintenancePlan === 'none')>Not included - quote additional maintenance separately</option>
                            <option value="optional" @selected($maintenancePlan === 'optional')>Optional paid maintenance</option>
                            <option value="included" @selected($maintenancePlan === 'included')>Included in the project fee</option>
                            <option value="custom" @selected($maintenancePlan === 'custom')>Use custom wording</option>
                        </select>
                        <div class="form-text">Choose a plan, then add only the details that apply. The final wording is shown below.</div>
                    </div>
                    <div class="col-md-4 d-none" data-maintenance-fee-fields>
                        <label class="form-label" for="maintenance_fee">Maintenance fee (RM)</label>
                        <input class="form-control" id="maintenance_fee" name="maintenance_fee" type="number" min="0" step="0.01" value="{{ old('maintenance_fee') }}" data-offline-draft-field="maintenance_fee">
                    </div>
                    <div class="col-md-4 d-none" data-maintenance-fee-fields>
                        <label class="form-label" for="maintenance_frequency">Billing frequency</label>
                        <select class="form-select" id="maintenance_frequency" name="maintenance_frequency" data-offline-draft-field="maintenance_frequency">
                            <option value="month" @selected(old('maintenance_frequency', 'month') === 'month')>Per month</option>
                            <option value="year" @selected(old('maintenance_frequency') === 'year')>Per year</option>
                            <option value="one-time" @selected(old('maintenance_frequency') === 'one-time')>One-time fee</option>
                        </select>
                    </div>
                    <div class="col-12 d-none" data-maintenance-detail-fields>
                        <label class="form-label" for="maintenance_scope">Support included</label>
                        <textarea class="form-control" id="maintenance_scope" name="maintenance_scope" rows="2" maxlength="2000" placeholder="e.g. Security updates, backups, and uptime monitoring" data-offline-draft-field="maintenance_scope">{{ old('maintenance_scope') }}</textarea>
                    </div>
                    <div class="col-md-6 d-none" data-maintenance-detail-fields>
                        <label class="form-label" for="maintenance_response">Response time or support hours</label>
                        <input class="form-control" id="maintenance_response" name="maintenance_response" maxlength="500" placeholder="e.g. Response within 1 business day, Monday-Friday" value="{{ old('maintenance_response') }}" data-offline-draft-field="maintenance_response">
                    </div>
                    <div class="col-md-6 d-none" data-maintenance-detail-fields>
                        <label class="form-label" for="maintenance_exclusions">Exclusions</label>
                        <input class="form-control" id="maintenance_exclusions" name="maintenance_exclusions" maxlength="1000" placeholder="e.g. New features, third-party fees, and client-caused outages" value="{{ old('maintenance_exclusions') }}" data-offline-draft-field="maintenance_exclusions">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="project_maintenance_terms">Quotation wording</label>
                        <textarea class="form-control" id="project_maintenance_terms" name="project_maintenance_terms" rows="3" maxlength="5000" data-offline-draft-field="project_maintenance_terms">{{ $existingMaintenanceTerms }}</textarea>
                        <div class="form-text" data-maintenance-preview-help>Generated from your selections. Choose custom wording to edit this text directly.</div>
                    </div>
                    <div class="col-12">
                        <div class="alert alert-info mb-0">
                            {{ __('billing.project_terms.contract_notice') }}
                        </div>
                    </div>
                </div>
            </div>
        @endif
        <div class="card mb-3"><div class="card-header d-flex justify-content-between align-items-center"><span class="fw-semibold">Line items</span><button class="btn btn-sm btn-outline-primary" id="add-line" type="button"><span class="bi bi-plus me-1"></span>Add line</button></div>
            <div class="table-responsive"><table class="table align-middle mb-0 table-bordered"><thead><tr><th style="min-width:260px">Inventory or service</th><th style="min-width:200px">Description</th><th style="width:110px">Quantity</th><th style="width:160px">Unit price (RM)</th><th style="width:160px">Line discount (RM)</th><th style="width:56px"></th></tr></thead><tbody id="lines">
                @php($currentLines = old('items', $lines))
                @foreach ($currentLines as $index => $line)
                    @php($selectedPart = empty($line['inventory_part_id']) ? null : $parts->get($line['inventory_part_id']))
                    @php($selectedProduct = empty($line['inventory_part_id']) ? $products->firstWhere('name', $line['description'] ?? '') : null)
                    @php($selectedCatalogValue = !empty($line['inventory_part_id']) ? 'part:'.$line['inventory_part_id'] : ($selectedProduct ? 'service:'.$selectedProduct['id'] : ''))
                    <tr class="billing-line">
                        <td>
                            <select class="form-select catalog-select"
                                data-offline-draft-field="items[{{ $index }}][catalog]"
                                data-search-url="{{ route('billing.parts.search') }}"
                                aria-label="Choose inventory item or service">
                                <option value="" @selected($selectedCatalogValue === '')>Custom line</option>
                                @if ($selectedPart)
                                    <option value="part:{{ $selectedPart->id }}" data-name="{{ $selectedPart->name }}" data-price="{{ $selectedPart->selling_price }}" selected>
                                        {{ $selectedPart->name }} ({{ $selectedPart->stock_quantity }} available)
                                    </option>
                                @endif
                                <optgroup label="Laptop repair & upgrades">
                                    @foreach ($products->where('category', 'laptop') as $product)
                                        <option value="service:{{ $product['id'] }}" data-name="{{ $product['name'] }}" data-price="{{ $product['billing_price'] }}" @selected($selectedCatalogValue === 'service:'.$product['id'])>{{ $product['name'] }} · from RM{{ number_format($product['billing_price'], 2) }}</option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="Website services">
                                    @foreach ($products->where('category', 'website') as $product)
                                        <option value="service:{{ $product['id'] }}" data-name="{{ $product['name'] }}" data-price="{{ $product['billing_price'] }}" @selected($selectedCatalogValue === 'service:'.$product['id'])>{{ $product['name'] }} · RM{{ number_format($product['billing_price'], 2) }}</option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="Products & services">
                                    @foreach ($products->where('category', '!=', 'website') as $product)
                                        <option value="service:{{ $product['id'] }}" data-name="{{ $product['name'] }}" data-price="{{ $product['billing_price'] }}" @selected($selectedCatalogValue === 'service:'.$product['id'])>{{ $product['name'] }} · from RM{{ number_format($product['billing_price'], 2) }}</option>
                                    @endforeach
                                </optgroup>
                            </select>
                            <div class="form-text">Search inventory by name or SKU, or services by name. Choose Custom line to enter a description and price manually.</div>
                            <input class="line-part-id" name="items[{{ $index }}][inventory_part_id]" value="{{ $line['inventory_part_id'] ?? '' }}" type="hidden">
                            <input class="line-component-id" name="items[{{ $index }}][custom_pc_component_id]" value="{{ $line['custom_pc_component_id'] ?? '' }}" type="hidden">
                            <input class="line-product-id" name="items[{{ $index }}][product_id]" value="{{ $line['product_id'] ?? $selectedProduct['id'] ?? '' }}" type="hidden">
                        </td>
                        <td><input class="form-control line-description" name="items[{{ $index }}][description]" value="{{ $line['description'] ?? '' }}" placeholder="Service or item description"></td>
                        <td><input class="form-control" name="items[{{ $index }}][quantity]" type="number" min="1" value="{{ $line['quantity'] ?? 1 }}" required></td>
                        <td><input class="form-control line-price" name="items[{{ $index }}][unit_price]" type="number" min="0" step="0.01" value="{{ $line['unit_price'] ?? '' }}" placeholder="0.00"></td>
                        <td><input class="form-control" name="items[{{ $index }}][discount_amount]" type="number" min="0" step="0.01" value="{{ $line['discount_amount'] ?? '' }}" placeholder="0.00" aria-label="Line discount in RM"></td>
                        <td><button class="btn btn-outline-secondary remove-line" type="button" aria-label="Remove line"><span class="bi bi-x-lg"></span></button></td>
                    </tr>
                @endforeach
            </tbody></table></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label" for="discount_amount">Overall discount (RM)</label>
                    <input class="form-control" id="discount_amount" name="discount_amount" type="number" min="0" step="0.01"
                        value="{{ old('discount_amount', $document->discount_amount ?? 0) }}">
                    <div class="form-text">Applied in addition to line discounts, before tax.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="tax_rate">Tax rate (%)</label>
                    <input class="form-control" id="tax_rate" name="tax_rate" type="number" min="0" max="100" step="0.01"
                        value="{{ old('tax_rate', $document->tax_rate ?? 0) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="notes">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes', $document->notes) }}</textarea>
                </div>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2"><a class="btn btn-outline-secondary" href="{{ $editing ? route('billing.documents.show', $document) : route('billing.index') }}">Cancel</a><button class="btn btn-primary" type="submit">{{ $editing ? ($document->status === 'rejected' ? 'Save revised quotation as draft' : 'Save draft changes') : ($type === 'invoice' ? 'Create and issue invoice' : 'Save quotation') }}</button></div>
    </form>
<script>
const initializeBillingCreateForm = () => {
(() => {
    const form = document.querySelector('form[data-offline-draft="billing-document"]');
    const mode = document.getElementById('payment_schedule_mode');
    const builder = document.querySelector('[data-payment-schedule-builder]');
    const rows = document.getElementById('payment-milestones');
    const addButton = document.getElementById('add-payment-milestone');
    const terms = document.getElementById('payment_terms');
    const help = document.querySelector('[data-payment-schedule-help]');
    const acceptedMethods = document.getElementById('project_payment_methods');

    if (!form || !mode || !builder || !rows || !addButton || !terms || !help || !acceptedMethods) return;

    const updatePaymentTerms = () => {
        const isCustom = mode.value === 'custom';
        builder.classList.toggle('d-none', isCustom);
        terms.readOnly = !isCustom;
        if (isCustom) {
            help.textContent = 'Custom payment wording is saved as entered.';
            return;
        }

        const milestones = [...rows.querySelectorAll('[data-payment-milestone]')].map((row, index) => {
            const stage = row.querySelector('[data-payment-field="stage"]').value.trim() || `Payment ${index + 1}`;
            const amount = row.querySelector('[data-payment-field="amount"]').value;
            const amountType = row.querySelector('[data-payment-field="amount_type"]').value;
            const dueDate = row.querySelector('[data-payment-field="due_date"]').value;
            const paymentMethod = row.querySelector('[data-payment-field="payment_method"]');
            const details = [];

            if (amount !== '') {
                const numericAmount = Number(amount).toLocaleString(undefined, {
                    minimumFractionDigits: amountType === 'fixed' ? 2 : 0,
                    maximumFractionDigits: 2,
                });
                details.push(amountType === 'fixed' ? `RM ${numericAmount}` : `${numericAmount}%`);
            }
            if (dueDate) {
                const date = new Date(`${dueDate}T00:00:00`).toLocaleDateString(undefined, {
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric',
                });
                details.push(`due ${date}`);
            }
            if (paymentMethod.value) details.push(`via ${paymentMethod.selectedOptions[0].textContent.trim()}`);

            return details.length ? `${stage}: ${details.join(', ')}` : '';
        }).filter(Boolean);

        const selectedMethods = new Set(
            [...rows.querySelectorAll('[data-payment-field="payment_method"]')]
                .map((select) => select.value)
                .filter(Boolean),
        );
        [...acceptedMethods.options].forEach((option) => {
            if (selectedMethods.has(option.value)) option.selected = true;
        });
        terms.value = milestones.length ? `Payment schedule:\n${milestones.join('\n')}` : '';
        help.textContent = 'Review the generated schedule here. Choose custom wording to edit it directly.';
    };

    const renumberRows = () => {
        const milestoneRows = [...rows.querySelectorAll('[data-payment-milestone]')];
        milestoneRows.forEach((row, index) => {
            row.querySelectorAll('[data-payment-field]').forEach((field) => {
                const name = `payment_milestones[${index}][${field.dataset.paymentField}]`;
                field.name = name;
                field.dataset.offlineDraftField = name;
            });
            row.querySelector('[data-remove-payment-milestone]').disabled = milestoneRows.length === 1;
        });
        addButton.disabled = milestoneRows.length >= 10;
    };

    addButton.addEventListener('click', () => {
        if (rows.querySelectorAll('[data-payment-milestone]').length >= 10) return;
        const row = rows.querySelector('[data-payment-milestone]').cloneNode(true);
        row.querySelectorAll('input').forEach((field) => { field.value = ''; });
        row.querySelector('[data-payment-field="stage"]').value = `Milestone ${rows.querySelectorAll('[data-payment-milestone]').length + 1}`;
        row.querySelector('[data-payment-field="amount_type"]').value = 'percent';
        row.querySelector('[data-payment-field="payment_method"]').value = '';
        rows.append(row);
        renumberRows();
        updatePaymentTerms();
    });

    rows.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-payment-milestone]');
        if (!removeButton || rows.querySelectorAll('[data-payment-milestone]').length <= 1) return;
        removeButton.closest('[data-payment-milestone]').remove();
        renumberRows();
        updatePaymentTerms();
    });
    rows.addEventListener('input', updatePaymentTerms);
    rows.addEventListener('change', (event) => {
        if (event.target.matches('[data-payment-field="amount_type"]')) {
            const amount = event.target.closest('[data-payment-milestone]').querySelector('[data-payment-field="amount"]');
            amount.max = event.target.value === 'percent' ? '100' : '9999999999.99';
        }
        updatePaymentTerms();
    });
    mode.addEventListener('change', updatePaymentTerms);
    form.addEventListener('submit', updatePaymentTerms);
    renumberRows();
    rows.querySelectorAll('[data-payment-milestone]').forEach((row) => {
        const amountType = row.querySelector('[data-payment-field="amount_type"]').value;
        row.querySelector('[data-payment-field="amount"]').max = amountType === 'percent' ? '100' : '9999999999.99';
    });
    updatePaymentTerms();
})();

(() => {
    const form = document.querySelector('form[data-offline-draft="billing-document"]');
    const plan = document.getElementById('maintenance_plan');
    const terms = document.getElementById('project_maintenance_terms');
    const fee = document.getElementById('maintenance_fee');
    const frequency = document.getElementById('maintenance_frequency');
    const supportScope = document.getElementById('maintenance_scope');
    const response = document.getElementById('maintenance_response');
    const exclusions = document.getElementById('maintenance_exclusions');
    const previewHelp = document.querySelector('[data-maintenance-preview-help]');

    if (!form || !plan || !terms || !fee || !frequency || !supportScope || !response || !exclusions || !previewHelp) return;

    const feeFields = form.querySelectorAll('[data-maintenance-fee-fields]');
    const detailFields = form.querySelectorAll('[data-maintenance-detail-fields]');
    const updateMaintenanceTerms = () => {
        const mode = plan.value;
        const isCustom = mode === 'custom';
        const hasMaintenance = mode === 'optional' || mode === 'included';
        feeFields.forEach((field) => field.classList.toggle('d-none', mode !== 'optional'));
        detailFields.forEach((field) => field.classList.toggle('d-none', !hasMaintenance));
        fee.required = mode === 'optional';
        terms.readOnly = !isCustom;
        if (isCustom) {
            previewHelp.textContent = 'Custom wording is saved as entered and included in the quotation.';
            return;
        }

        const lines = [];
        if (mode === 'none') {
            lines.push('Ongoing maintenance and support are not included. Additional maintenance can be quoted separately.');
        } else if (mode === 'optional') {
            const amount = fee.value === '' ? '' : `RM${Number(fee.value).toFixed(2)}`;
            const period = frequency.value === 'one-time' ? 'as a one-time fee' : `per ${frequency.value}`;
            lines.push(amount ? `Optional maintenance is available for ${amount} ${period}.` : 'Optional paid maintenance is available; confirm the fee before accepting this quotation.');
        } else {
            lines.push('Maintenance and support are included in the project fee.');
        }
        if (hasMaintenance && supportScope.value.trim()) lines.push(`Support includes: ${supportScope.value.trim()}`);
        if (hasMaintenance && response.value.trim()) lines.push(`Response time/support hours: ${response.value.trim()}`);
        if (hasMaintenance && exclusions.value.trim()) lines.push(`Exclusions: ${exclusions.value.trim()}`);

        terms.value = lines.join('\n');
        previewHelp.textContent = 'Generated from your selections. Choose custom wording to edit this text directly.';
    };

    plan.addEventListener('change', updateMaintenanceTerms);
    [fee, frequency, supportScope, response, exclusions].forEach((field) => {
        field.addEventListener('input', updateMaintenanceTerms);
        field.addEventListener('change', updateMaintenanceTerms);
    });
    form.addEventListener('submit', (event) => {
        updateMaintenanceTerms();
        if (plan.value === 'optional' && !fee.value) {
            event.preventDefault();
            fee.focus();
            fee.reportValidity();
        }
    });
    updateMaintenanceTerms();
})();

(() => {
    const form = document.querySelector('form[data-offline-draft="billing-document"]');
    const textarea = document.getElementById('project_scope');
    const editor = document.querySelector('[data-project-scope-editor]');
    const editable = document.getElementById('project_scope_editor');
    const counter = document.getElementById('project-scope-count');
    const errorMessage = document.querySelector('[data-project-scope-error]');

    if (!form || !textarea || !editor || !editable || !counter || !errorMessage) return;

    const characterCount = () => [...editable.innerText].length;
    const syncScope = () => {
        textarea.value = editable.innerHTML;
        const count = characterCount();
        counter.textContent = `${count} / 5000`;
        counter.classList.toggle('text-danger', count > 5000);
        errorMessage.textContent = count > 5000
            ? 'Included scope may not be greater than 5000 characters.'
            : '';
        errorMessage.classList.toggle('d-block', count > 5000);
        editable.setAttribute('aria-invalid', count > 5000 ? 'true' : 'false');
    };

    editable.addEventListener('input', syncScope);
    editable.addEventListener('paste', (event) => {
        event.preventDefault();
        document.execCommand('insertText', false, event.clipboardData?.getData('text/plain') || '');
    });
    editor.querySelectorAll('[data-project-scope-command]').forEach((button) => {
        button.addEventListener('mousedown', (event) => event.preventDefault());
        button.addEventListener('click', () => {
            editable.focus();
            document.execCommand(button.dataset.projectScopeCommand, false);
            syncScope();
        });
    });
    form.addEventListener('submit', (event) => {
        syncScope();
        if (characterCount() > 5000) {
            event.preventDefault();
            editable.focus();
        }
    });
    syncScope();
})();

const setCustomerPhone = (value) => {
    const phoneInput = document.getElementById('customer_phone');
    if (window.setPhoneInputValue) {
        window.setPhoneInputValue(phoneInput, value || '');
    } else if (phoneInput) {
        phoneInput.value = value || '';
    }
};

(() => {
    const customerRecipientSelect = document.getElementById('customer-recipient');
    if (!customerRecipientSelect) return;

    customerRecipientSelect.addEventListener('change', () => {
        const option = customerRecipientSelect.selectedOptions[0];
        document.getElementById('customer_name').value = option.dataset.name || '';
        document.getElementById('customer_email').value = option.dataset.email || '';
        setCustomerPhone(option.dataset.phone || '');
        document.getElementById('customer_address').value = option.dataset.address || '';
    });
})();

(() => {
    const recipientSelect = document.getElementById('project-recipient');
    if (!recipientSelect) return;

    recipientSelect.addEventListener('change', () => {
        const option = recipientSelect.selectedOptions[0];
        document.getElementById('customer_name').value = option.dataset.name || '';
        document.getElementById('customer_email').value = option.dataset.email || '';
        setCustomerPhone(option.dataset.phone || '');
        document.getElementById('customer_address').value = option.dataset.address || '';
    });
})();

(() => {
    const lines = document.getElementById('lines');
    const initializeCatalogSelect = (select) => {
        if (!window.jQuery || !window.jQuery.fn.select2) return;
        const $select = window.jQuery(select);
        const modal = $select.closest('.modal');
        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'Search inventory or services by name',
            minimumInputLength: 2,
            dropdownParent: modal.length ? modal : window.jQuery(document.body),
            ajax: {
                url: select.dataset.searchUrl,
                dataType: 'json',
                delay: 250,
                data: (params) => ({ q: params.term }),
                processResults: (payload) => payload,
            },
        });
        $select.on('select2:select', (event) => {
            const data = event.params.data;
            const row = select.closest('.billing-line');
            row.querySelector('.line-part-id').value = data.id.startsWith('part:') ? data.id.slice(5) : '';
            row.querySelector('.line-component-id').value = '';
            row.querySelector('.line-product-id').value = data.id.startsWith('service:') ? data.id.slice(8) : '';
            row.querySelector('.line-description').value = data.name || '';
            row.querySelector('.line-price').value = data.price || '';
        });
    };
    lines.querySelectorAll('.catalog-select').forEach(initializeCatalogSelect);
    const renumber = () => lines.querySelectorAll('.billing-line').forEach((row, index) => {
        row.querySelectorAll('[name]').forEach((field) => field.name = field.name.replace(/items\[\d+\]/, `items[${index}]`));
        row.querySelectorAll('[data-offline-draft-field]').forEach((field) => {
            field.dataset.offlineDraftField = field.dataset.offlineDraftField.replace(/items\[\d+\]/, `items[${index}]`);
        });
    });
    document.getElementById('add-line').addEventListener('click', () => {
        const row = lines.querySelector('.billing-line').cloneNode(true);
        row.querySelector('.select2-container')?.remove();
        const select = row.querySelector('.catalog-select');
        select.classList.remove('select2-hidden-accessible');
        select.removeAttribute('data-select2-id');
        select.removeAttribute('aria-hidden');
        select.removeAttribute('tabindex');
        select.querySelectorAll('option').forEach((option) => option.removeAttribute('data-select2-id'));
        row.querySelectorAll('input').forEach((field) => field.value = field.type === 'number' && field.name.includes('[quantity]') ? '1' : '');
        select.value = '';
        lines.append(row);
        initializeCatalogSelect(select);
        renumber();
    });
    lines.addEventListener('change', (event) => {
        if (!event.target.matches('.catalog-select')) return;
        const option = event.target.selectedOptions[0];
        const row = event.target.closest('.billing-line');
        const [kind, id] = event.target.value.split(':');
        row.querySelector('.line-part-id').value = kind === 'part' ? id : '';
        row.querySelector('.line-component-id').value = '';
        row.querySelector('.line-product-id').value = kind === 'service' ? id : '';
        row.querySelector('.line-description').value = option.dataset.name || '';
        row.querySelector('.line-price').value = option.dataset.price || '';
    });
    lines.addEventListener('click', (event) => {
        const button = event.target.closest('.remove-line');
        if (!button) return;
        if (lines.querySelectorAll('.billing-line').length > 1) button.closest('.billing-line').remove();
        renumber();
    });
})();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeBillingCreateForm, { once: true });
} else {
    initializeBillingCreateForm();
}
</script>
</div>
@endsection