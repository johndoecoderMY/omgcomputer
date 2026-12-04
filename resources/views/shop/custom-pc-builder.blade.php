@extends('layouts.app')

@section('title', 'Custom PC & laptop builder')

@push('styles')
    <style>
        .performance-estimate {
            color: #183153;
            background-color: #eaf3ff;
            border-color: #bfd7ff !important;
        }

        .performance-estimate h4,
        .performance-estimate .text-body-secondary {
            color: #435f80 !important;
        }
    </style>
@endpush

@section('content')
<div class="container-fluid py-3">
    <x-page-header eyebrow="Shop" title="Custom PC & laptop builder"
        description="Choose a desktop PC or laptop, browse the catalogue, add RM quote prices, and share a build with your customer."
        :back-url="route('shop.products.index')" :back-label="'Back to shop products'" />
    <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
        <a class="btn btn-outline-primary" href="{{ route('shop.custom-pc-builder.drafts.index') }}">
            <i class="bi bi-folder2-open me-1" aria-hidden="true"></i>Saved build drafts
        </a>
    </div>
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ route('billing.store') }}" id="custom-pc-form">
        @csrf
        <input type="hidden" name="custom_pc_build" value="1">
        <input type="hidden" name="type" value="quotation">
        <input type="hidden" name="tax_rate" value="{{ old('tax_rate', $draft?->form_data['tax_rate'] ?? $taxRate) }}">
        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card mb-3">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h2 class="h5 mb-1">Build components</h2>
                            <p class="small text-body-secondary mb-0">Build multiple PCs, laptops, or a combination. Copy a customer-ready WhatsApp message or create a quotation. Search all parts, including catalog items with no stock, and enter a manual RM quote price when needed. Starter profiles suggest targets only; they never select parts or set prices.</p>
                        </div>
                        <button class="btn btn-sm btn-outline-primary" type="button" id="add-pc-build">
                            <i class="bi bi-plus me-1" aria-hidden="true"></i>Add another device
                        </button>
                    </div>
                    @php($previousBuilds = collect(old('items', $draft?->form_data['items'] ?? []))->groupBy(fn ($line) => $line['build_group'] ?? '1'))
                    @if ($previousBuilds->isEmpty())
                        @php($previousBuilds = collect(['1' => collect()]))
                    @endif
                    <div id="component-builds" class="card-body">
                        @foreach ($previousBuilds as $buildIndex => $buildLines)
                            @php($previousComponents = $buildLines->groupBy('component_type'))
                            @php($buildDeviceType = old('device_types.'.$loop->index, $draft?->form_data['device_types'][$loop->index] ?? ($buildLines->contains(fn ($line) => ($line['component_type'] ?? null) === 'laptop') ? 'laptop' : 'pc')))
                            @php($deviceDetails = old('device_details.'.$loop->index, $draft?->form_data['device_details'][$loop->index] ?? []))
                            <section class="pc-build border rounded p-2 mb-3" data-build-index="{{ $loop->iteration }}">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <h3 class="h6 mb-0 build-title">{{ $buildDeviceType === 'laptop' ? 'Laptop' : 'PC' }} {{ $loop->iteration }}</h3>
                                        <select class="form-select form-select-sm build-device-type" aria-label="Device type for build {{ $loop->iteration }}" style="width: 8.5rem">
                                            <option value="pc" @selected($buildDeviceType === 'pc')>Desktop PC</option>
                                            <option value="laptop" @selected($buildDeviceType === 'laptop')>Laptop</option>
                                        </select>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <label class="small text-body-secondary d-flex align-items-center gap-2 mb-0">
                                            <span>Starter profile</span>
                                            <select class="form-select form-select-sm w-auto build-template-select" aria-label="Starter profile for PC {{ $loop->iteration }}">
                                                <option value="">Choose a guide</option>
                                                <option value="basic">Basic / low-end</option>
                                                <option value="mid">Mid-range</option>
                                                <option value="high">High-end</option>
                                            </select>
                                        </label>
                                        <button class="btn btn-sm btn-outline-secondary add-component" type="button">{{ $buildDeviceType === 'laptop' ? 'Add peripheral' : 'Add component' }}</button>
                                        <button class="btn btn-sm btn-outline-danger remove-build" type="button" @disabled($loop->first)>Remove device</button>
                                    </div>
                                </div>
                                <div class="laptop-details row g-2 mb-3 {{ $buildDeviceType === 'laptop' ? '' : 'd-none' }}">
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Brand</label>
                                        <input class="form-control form-control-sm laptop-brand" type="text" maxlength="100" value="{{ $deviceDetails['brand'] ?? '' }}" placeholder="e.g. Lenovo">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Model</label>
                                        <input class="form-control form-control-sm laptop-model" type="text" maxlength="150" value="{{ $deviceDetails['model'] ?? '' }}" placeholder="e.g. ThinkPad E14">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Specifications / notes</label>
                                        <input class="form-control form-control-sm laptop-specifications" type="text" maxlength="1000" value="{{ $deviceDetails['specifications'] ?? '' }}" placeholder="e.g. 16 GB RAM, 512 GB SSD">
                                    </div>
                                </div>
                                <div class="build-template-guidance small text-body-secondary mt-2" role="status" aria-live="polite">Choose a profile to see suggested specs. This guide will not add parts or prices.</div>
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead><tr><th style="width:150px">Section</th><th>Component</th><th style="width:105px">Quantity</th><th style="width:150px">Our unit cost (RM)</th><th style="width:160px">Customer unit price (RM)</th><th style="width:56px"></th></tr></thead>
                                        <tbody class="component-lines">
                                @foreach ($componentTypes as $type => $label)
                                    @php($sectionLines = $previousComponents->get($type, collect())->values())
                                    @if ($sectionLines->isEmpty())
                                        @php($sectionLines = collect([['custom_pc_component_id' => '', 'quantity' => 1, 'unit_price' => '']]))
                                    @endif
                                    @foreach ($sectionLines as $line)
                                        <tr class="component-line" data-device-component="{{ $type === 'peripheral' ? 'shared' : ($type === 'laptop' ? 'laptop' : 'pc') }}">
                                            <td>
                                                <span class="component-category fw-semibold">{{ $label }}</span>
                                                <div class="component-status small text-body-secondary">Not selected</div>
                                                <input class="component-type" type="hidden" value="{{ $type }}">
                                                <input class="component-build-group" type="hidden" value="{{ $buildIndex }}">
                                            </td>
                                            <td>
                                                @php($selectedComponent = $components->get($type, collect())->firstWhere('id', (int) ($line['custom_pc_component_id'] ?? 0)))
                                                @php($selectedComponentSupplier = $selectedComponent ? $selectedComponent->suppliers->pluck('name')->unique()->implode(', ') : '')
                                                <select class="form-select component-select d-none" aria-label="Choose {{ $label }}">
                                                    <option value="">Choose {{ strtolower($label) }}</option>
                                                    @if ($selectedComponent)
                                                            <option value="{{ $selectedComponent->id }}" data-price="{{ $selectedComponent->selling_price }}" data-cost="{{ $selectedComponent->cost_price }}" data-type="{{ $selectedComponent->type }}" data-socket="{{ $selectedComponent->specification('Socket') }}" data-supplier="{{ $selectedComponentSupplier }}" data-specifications="{{ json_encode($selectedComponent->specifications(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" selected>
                                                            {{ $selectedComponent->name }}
                                                        </option>
                                                    @endif
                                                </select>
                                                <button class="btn btn-outline-primary btn-sm choose-component" type="button">Browse parts</button>
                                                <div class="component-selection mt-2" aria-live="polite">
                                                    @if ($selectedComponent)
                                                        <strong class="component-selected-name d-block text-body-emphasis">{{ $selectedComponent->name }}</strong>
                                                        <span class="small text-body-secondary">Builder catalogue · {{ (float) $selectedComponent->selling_price > 0 ? 'RM '.number_format((float) $selectedComponent->selling_price, 2) : 'No customer price set' }} · {{ $selectedComponentSupplier ?: 'No supplier linked' }}</span>
                                                    @else
                                                        <span class="small text-body-secondary">No component selected</span>
                                                    @endif
                                                </div>
                                                <div class="component-specifications d-flex flex-wrap gap-1 mt-2" aria-live="polite"></div>
                                            </td>
                                            <td><input class="form-control component-quantity" type="number" min="1" max="100000" value="{{ $line['quantity'] ?? 1 }}" aria-label="{{ $label }} quantity"></td>
                                            <td><input class="form-control component-cost" type="number" min="0" max="99999999" step="0.01" value="{{ $line['unit_cost'] ?? '' }}" placeholder="Enter our cost" aria-label="{{ $label }} our unit cost" required></td>
                                            <td><input class="form-control component-price" type="number" min="0" max="99999999" step="0.01" value="{{ $line['unit_price'] ?? '' }}" placeholder="Use RM selling price" aria-label="{{ $label }} customer unit price"></td>
                                            <td><button class="btn btn-outline-secondary remove-component" type="button" aria-label="Remove {{ strtolower($label) }} section" title="Remove component"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="m4 4 8 8M12 4 4 12"></path></svg></button></td>
                                        </tr>
                                    @endforeach
                                @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="small text-body-secondary compatibility-message mt-2" aria-live="polite">Select a motherboard to filter processors by socket. Add a “Socket: …” line to component descriptions to enable compatibility matching.</div>
                                <div class="performance-estimate alert alert-light border mt-3 mb-0">
                                    <h4 class="h6 mb-2">Approximate performance</h4>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <div class="small fw-semibold">Gaming</div>
                                            <div class="small" data-performance-gaming role="status" aria-live="polite">Select a graphics card to estimate gaming performance.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="small fw-semibold">Work and multitasking</div>
                                            <div class="small" data-performance-work role="status" aria-live="polite">Select a CPU and RAM with specifications to estimate work performance.</div>
                                        </div>
                                    </div>
                                    <p class="small text-body-secondary mt-2 mb-0">Rough guidance, not a benchmark or guaranteed FPS. Gaming uses recognized GPU model families; work uses CPU core count and RAM capacity. Actual results vary by exact model, cooling, software, resolution, and settings.</p>
                                </div>
                            </section>
                        @endforeach
                    </div>
                    <div class="card-body pt-0">
                        <div class="small text-body-secondary mt-2">Software and Windows items marked as demo estimates are examples only. Verify genuine license or subscription availability, region, term, and authorized distributor pricing before quoting.</div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header fw-semibold">Build details</div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="build_name">Build name</label>
                            <input class="form-control" id="build_name" name="build_name" value="{{ old('build_name', $draft?->build_name) }}" maxlength="255" placeholder="e.g. Studio editing PC">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="intended_use">What is this PC for?</label>
                            <input class="form-control" id="intended_use" name="intended_use" value="{{ old('intended_use', $draft?->intended_use) }}" maxlength="1000" placeholder="e.g. gaming, work, editing">
                        </div>
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-header fw-semibold">Customer details</div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="customer_name">Customer name</label>
                            <input class="form-control" id="customer_name" name="customer_name" value="{{ old('customer_name', $draft?->form_data['customer_name'] ?? '') }}" maxlength="255" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="customer_email">Email</label>
                            <input class="form-control" id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', $draft?->form_data['customer_email'] ?? '') }}" maxlength="255">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="customer_phone">Phone</label>
                            <x-phone-input id="customer_phone" name="customer_phone" :value="old('customer_phone', $draft?->form_data['customer_phone'] ?? '')" maxlength="64" />
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="customer_address">Billing address</label>
                            <textarea class="form-control" id="customer_address" name="customer_address" rows="2" maxlength="2000">{{ old('customer_address', $draft?->form_data['customer_address'] ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-header fw-semibold">Quotation details</div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="due_date">Quotation valid until</label>
                            <input class="form-control" id="due_date" name="due_date" type="date" value="{{ old('due_date', $draft?->form_data['due_date'] ?? '') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="notes">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="2" maxlength="5000">{{ old('notes', $draft?->form_data['notes'] ?? 'Custom PC / laptop quote') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header fw-semibold">Build estimate</div>
                    <div class="card-body">
                        <label class="form-label fw-semibold" for="whatsapp-build-message">WhatsApp message</label>
                        <textarea class="form-control font-monospace small mb-2" id="whatsapp-build-message" rows="12" readonly placeholder="Select components to prepare a customer-ready message."></textarea>
                        <div id="whatsapp-copy-status" class="small text-body-secondary mb-3" role="status" aria-live="polite"></div>
                        <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><span id="build-subtotal">RM 0.00</span></div>
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            <label class="form-label mb-0" for="discount_amount">Discount (RM)</label>
                            <input class="form-control form-control-sm text-end" id="discount_amount" name="discount_amount" type="number" min="0" step="0.01"
                                value="{{ old('discount_amount', $draft?->form_data['discount_amount'] ?? 0) }}" style="max-width: 10rem">
                        </div>
                        <div class="d-flex justify-content-between mb-2 text-success"><span>Discount applied</span><span id="build-discount">RM 0.00</span></div>
                        <div class="d-flex justify-content-between mb-2"><span>Our total cost</span><span id="build-cost-total">RM 0.00</span></div>
                        <div class="d-flex justify-content-between mb-2"><span>Estimated gross profit</span><span id="build-gross-profit">RM 0.00</span></div>
                        <div class="d-flex justify-content-between mb-2"><span>Tax ({{ number_format((float) old('tax_rate', $draft?->form_data['tax_rate'] ?? $taxRate), 2) }}%)</span><span id="build-tax">RM 0.00</span></div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold"><span>Total</span><span id="build-total">RM 0.00</span></div>
                        <p class="small text-body-secondary mt-3 mb-0">Copy the WhatsApp message for a quick customer update, save a build draft to continue planning later, or create a quotation to review in Billing. Saved drafts can be listed in the shop.</p>
                    </div>
                    <div class="card-footer d-grid gap-2">
                        <button class="btn btn-success" type="button" id="copy-whatsapp-message" disabled>
                            <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Copy WhatsApp message
                        </button>
                        <button class="btn btn-outline-primary" type="submit" formnovalidate
                            data-save-build-draft
                            formaction="{{ $draft ? route('shop.custom-pc-builder.drafts.update', $draft) : route('shop.custom-pc-builder.drafts.store') }}">
                            <i class="bi bi-save me-1" aria-hidden="true"></i>{{ $draft ? 'Update saved build draft' : 'Save build draft' }}
                        </button>
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Create draft quotation
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <div class="card mt-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h2 class="h5 mb-1">Builder parts catalogue</h2>
                <p class="small text-body-secondary mb-0">Manage catalogue parts separately from tracked inventory.</p>
            </div>
            <a class="btn btn-outline-primary" href="{{ route('shop.custom-pc-builder.parts') }}">Manage builder parts</a>
        </div>
    </div>
</div>

<div class="modal fade" id="component-picker" tabindex="-1" aria-labelledby="component-picker-title" aria-hidden="true"
    data-search-url="{{ $componentSearchUrl }}"
    data-component-store-url="{{ $componentStoreUrl }}"
    data-marketplace-link-url="{{ route('shop.custom-pc-builder.components.marketplace-link', ['part' => '__PART__']) }}">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="component-picker-title">Choose a component</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="component-search-form" class="row g-2 mb-3">
                    <div class="col-md-4">
                        <label class="form-label" for="catalog-search">Name or SKU</label>
                        <input class="form-control" id="catalog-search" name="search" maxlength="100">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="catalog-category">Category</label>
                        <select class="form-select" id="catalog-category" name="category">
                            <option value="">All categories</option>
                            @foreach (array_merge($componentTypes, $additionalComponentTypes) as $type => $label)
                                <option value="{{ $type }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="catalog-price-min">Min selling price (RM)</label>
                        <input class="form-control" id="catalog-price-min" name="price_min" type="number" min="0" step="0.01">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="catalog-price-max">Max selling price (RM)</label>
                        <input class="form-control" id="catalog-price-max" name="price_max" type="number" min="0" step="0.01">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="catalog-supplier">Supplier source</label>
                        <select class="form-select" id="catalog-supplier" name="supplier">
                            <option value="all">All parts</option>
                            <option value="assigned">Has supplier</option>
                            <option value="unassigned">No supplier</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 row g-2 mx-0 px-0" id="component-spec-filters" aria-live="polite">
                        <div class="col-md-4 d-none" data-component-spec-filter="ram">
                            <label class="form-label" for="catalog-ram-speed">RAM speed</label>
                            <input class="form-control" id="catalog-ram-speed" name="ram_speed" maxlength="80" placeholder="e.g. 6000 MT/s" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="ram">
                            <label class="form-label" for="catalog-ram-capacity">RAM capacity</label>
                            <input class="form-control" id="catalog-ram-capacity" name="ram_capacity" maxlength="80" placeholder="e.g. 32 GB" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="gpu">
                            <label class="form-label" for="catalog-gpu-memory">GPU memory</label>
                            <input class="form-control" id="catalog-gpu-memory" name="gpu_memory" maxlength="80" placeholder="e.g. 12 GB" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="cpu">
                            <label class="form-label" for="catalog-cpu-socket">CPU socket</label>
                            <input class="form-control" id="catalog-cpu-socket" name="cpu_socket" maxlength="80" placeholder="e.g. AM5" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="cpu">
                            <label class="form-label" for="catalog-cpu-cores">CPU cores</label>
                            <input class="form-control" id="catalog-cpu-cores" name="cpu_cores" maxlength="80" placeholder="e.g. 8" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="motherboard">
                            <label class="form-label" for="catalog-motherboard-socket">Motherboard socket</label>
                            <input class="form-control" id="catalog-motherboard-socket" name="motherboard_socket" maxlength="80" placeholder="e.g. AM5" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="motherboard">
                            <label class="form-label" for="catalog-motherboard-memory">Memory type</label>
                            <input class="form-control" id="catalog-motherboard-memory" name="motherboard_memory" maxlength="80" placeholder="e.g. DDR5" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="storage">
                            <label class="form-label" for="catalog-storage-capacity">Storage capacity</label>
                            <input class="form-control" id="catalog-storage-capacity" name="storage_capacity" maxlength="80" placeholder="e.g. 1 TB" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="storage">
                            <label class="form-label" for="catalog-storage-interface">Storage interface</label>
                            <input class="form-control" id="catalog-storage-interface" name="storage_interface" maxlength="80" placeholder="e.g. NVMe" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="power_supply">
                            <label class="form-label" for="catalog-power-wattage">Power output</label>
                            <input class="form-control" id="catalog-power-wattage" name="power_wattage" maxlength="80" placeholder="e.g. 750 W" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="power_supply">
                            <label class="form-label" for="catalog-power-form-factor">PSU form factor</label>
                            <input class="form-control" id="catalog-power-form-factor" name="power_form_factor" maxlength="80" placeholder="e.g. ATX" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="case">
                            <label class="form-label" for="catalog-case-form-factor">Case form factor</label>
                            <input class="form-control" id="catalog-case-form-factor" name="case_form_factor" maxlength="80" placeholder="e.g. Mid-tower" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="cooling">
                            <label class="form-label" for="catalog-cooling-socket">Cooler socket support</label>
                            <input class="form-control" id="catalog-cooling-socket" name="cooling_socket" maxlength="80" placeholder="e.g. AM5" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="cooling">
                            <label class="form-label" for="catalog-cooling-type">Cooling type</label>
                            <input class="form-control" id="catalog-cooling-type" name="cooling_type" maxlength="80" placeholder="e.g. Air cooler" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="operating_system">
                            <label class="form-label" for="catalog-operating-system-license">License</label>
                            <input class="form-control" id="catalog-operating-system-license" name="operating_system_license" maxlength="80" placeholder="e.g. Retail" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="software">
                            <label class="form-label" for="catalog-software-license">License or term</label>
                            <input class="form-control" id="catalog-software-license" name="software_license" maxlength="80" placeholder="e.g. 12-month subscription" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="peripheral">
                            <label class="form-label" for="catalog-peripheral-connector">Connector</label>
                            <input class="form-control" id="catalog-peripheral-connector" name="peripheral_connector" maxlength="80" placeholder="e.g. USB-C" disabled>
                        </div>
                        <div class="col-md-4 d-none" data-component-spec-filter="other">
                            <label class="form-label" for="catalog-other-specification">Specification</label>
                            <input class="form-control" id="catalog-other-specification" name="other_specification" maxlength="80" placeholder="Search any part specification" disabled>
                        </div>
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button class="btn btn-primary" type="submit">Search parts</button>
                    </div>
                </form>
                <div id="component-profile-guidance" class="alert alert-info py-2 px-3 mb-3 d-none" role="status" aria-live="polite"></div>
                <div id="component-search-status" class="small text-body-secondary mb-2" role="status" aria-live="polite"></div>
                <div id="component-search-results" class="list-group"></div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <button class="btn btn-sm btn-outline-secondary" id="component-search-previous" type="button">Previous</button>
                    <span class="small text-body-secondary" id="component-search-page"></span>
                    <button class="btn btn-sm btn-outline-secondary" id="component-search-next" type="button">Next</button>
                </div>
                <details class="border rounded p-3 mt-4">
                    <summary class="fw-semibold">Add a part to the builder catalogue</summary>
                    <form id="component-create-form" class="row g-3 mt-1">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label" for="new-component-name">Part name</label>
                            <input class="form-control" id="new-component-name" name="name" maxlength="255" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="new-component-sku">SKU (optional)</label>
                            <input class="form-control" id="new-component-sku" name="sku" maxlength="100">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="new-component-type">Category</label>
                            <select class="form-select" id="new-component-type" name="type" required>
                                @foreach (array_merge($componentTypes, $additionalComponentTypes) as $type => $label)
                                    <option value="{{ $type }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <h3 class="h6 mb-1">Common specifications <span class="text-body-secondary fw-normal">(optional)</span></h3>
                            <p class="small text-body-secondary mb-2">Fields change by category. These details are saved as searchable specifications.</p>
                            <div class="row g-2" id="new-component-spec-fields"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="new-component-description">Additional specifications / notes</label>
                            <textarea class="form-control" id="new-component-description" name="description" rows="2" maxlength="3000" placeholder="Add any other details, compatibility notes, or source information"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="new-component-cost">Our estimated cost (RM, optional)</label>
                            <input class="form-control" id="new-component-cost" name="cost_price" type="number" min="0" max="99999999" step="0.01" placeholder="Add later">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="new-component-price">Customer price (RM, optional)</label>
                            <input class="form-control" id="new-component-price" name="selling_price" type="number" min="0" max="99999999" step="0.01" placeholder="Add later">
                        </div>
                        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div id="component-create-status" class="small" role="status" aria-live="polite"></div>
                            <button class="btn btn-primary" type="submit">Add to builder catalogue</button>
                        </div>
                    </form>
                    <p class="small text-body-secondary mt-2 mb-0">This catalogue is separate from tracked inventory. Prices are optional here and can be added later; enter a customer price and our cost before creating a quotation.</p>
                </details>
                <section id="component-marketplace-link-panel" class="border rounded p-3 mt-4 d-none" aria-labelledby="component-marketplace-link-title">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h6 mb-0" id="component-marketplace-link-title">Add marketplace link for <span id="component-marketplace-link-part-name"></span></h3>
                        <button class="btn btn-sm btn-outline-secondary" id="component-marketplace-link-cancel" type="button">Back to parts</button>
                    </div>
                    <form id="component-marketplace-link-form" class="row g-3">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label" for="new-marketplace">Marketplace</label>
                            <select class="form-select" id="new-marketplace" name="marketplace" required>
                                <option value="shopee">Shopee</option>
                                <option value="lazada">Lazada</option>
                                <option value="tiktok_shop">TikTok Shop</option>
                                <option value="other">Other marketplace</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="new-marketplace-category">Category (optional)</label>
                            <select class="form-select" id="new-marketplace-category" name="category">
                                <option value="">No category</option>
                                @foreach (array_merge($componentTypes, $additionalComponentTypes) as $type => $label)
                                    <option value="{{ $type }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="new-marketplace-url">Product link</label>
                            <input class="form-control" id="new-marketplace-url" name="url" type="url" maxlength="2048" placeholder="https://..." required>
                        </div>
                        <div class="col-12 d-flex justify-content-end">
                            <button class="btn btn-primary" type="submit">Add marketplace link</button>
                        </div>
                        <div class="col-12">
                            <div id="component-marketplace-link-status" class="small" role="status" aria-live="polite"></div>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
</div>

<template id="component-line-template">
    <tr class="component-line" data-device-component="pc">
        <td>
            <span class="component-category fw-semibold">Additional component</span>
            <div class="component-status small text-body-secondary">Not selected</div>
            <input class="component-type" type="hidden" value="">
            <input class="component-build-group" type="hidden" value="">
        </td>
        <td>
            <select class="form-select component-select d-none" aria-label="Choose an additional PC component">
                <option value="">Choose a component</option>
            </select>
            <button class="btn btn-outline-primary btn-sm choose-component" type="button">Browse parts</button>
            <div class="component-selection mt-2" aria-live="polite"><span class="small text-body-secondary">No component selected</span></div>
            <div class="component-specifications d-flex flex-wrap gap-1 mt-2" aria-live="polite"></div>
        </td>
        <td><input class="form-control component-quantity" type="number" min="1" max="100000" value="1" aria-label="Component quantity"></td>
        <td><input class="form-control component-cost" type="number" min="0" max="99999999" step="0.01" placeholder="Enter our cost" aria-label="Component our unit cost" required></td>
        <td><input class="form-control component-price" type="number" min="0" max="99999999" step="0.01" placeholder="Use RM selling price" aria-label="Component customer unit price"></td>
        <td><button class="btn btn-outline-secondary remove-component" type="button" aria-label="Remove component" title="Remove component"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="m4 4 8 8M12 4 4 12"></path></svg></button></td>
    </tr>
</template>

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('custom-pc-form');
        const builds = document.getElementById('component-builds');
        const template = document.getElementById('component-line-template');
        const taxRate = Number(form.querySelector('[name="tax_rate"]').value);
        const picker = document.getElementById('component-picker');
        const pickerModal = bootstrap.Modal.getOrCreateInstance(picker);
        const searchForm = document.getElementById('component-search-form');
        const searchResults = document.getElementById('component-search-results');
        const searchStatus = document.getElementById('component-search-status');
        const pageStatus = document.getElementById('component-search-page');
        const categoryFilter = document.getElementById('catalog-category');
        const componentCreateForm = document.getElementById('component-create-form');
        const componentCreateType = document.getElementById('new-component-type');
        const componentSpecFields = document.getElementById('new-component-spec-fields');
        const marketplaceLinkPanel = document.getElementById('component-marketplace-link-panel');
        const marketplaceLinkForm = document.getElementById('component-marketplace-link-form');
        const marketplaceLinkStatus = document.getElementById('component-marketplace-link-status');
        let activeRow = null;
        let marketplaceLinkPart = null;
        let currentPage = 1;
        let lastPage = 1;
        let searchRequest = 0;
        const updateComponentSpecFilters = () => {
            document.querySelectorAll('[data-component-spec-filter]').forEach((group) => {
                const active = group.dataset.componentSpecFilter === categoryFilter.value;
                group.classList.toggle('d-none', !active);
                group.querySelectorAll('input').forEach((input) => {
                    input.disabled = !active;
                    if (!active) input.value = '';
                });
            });
        };
        categoryFilter.addEventListener('change', () => {
            updateComponentSpecFilters();
            searchParts();
        });
        updateComponentSpecFilters();
        const allRows = () => [...builds.querySelectorAll('.component-line')];
        const rowsForBuild = (build) => [...build.querySelectorAll('.component-line')];

        const setBuildLabels = () => [...builds.querySelectorAll('.pc-build')].forEach((build, index) => {
            build.dataset.buildIndex = String(index + 1);
            const deviceName = build.querySelector('.build-device-type').value === 'laptop' ? 'Laptop' : 'PC';
            build.querySelector('.build-title').textContent = `${deviceName} ${index + 1}`;
            build.querySelector('.remove-build').textContent = 'Remove device';
            build.querySelector('.remove-build').disabled = builds.querySelectorAll('.pc-build').length === 1;
        });

        const setDeviceMode = (build) => {
            const isLaptop = build.querySelector('.build-device-type').value === 'laptop';
            rowsForBuild(build).forEach((row) => {
                row.hidden = row.dataset.deviceComponent !== 'shared'
                    && row.dataset.deviceComponent !== (isLaptop ? 'laptop' : 'pc');
            });
            build.querySelector('.build-template-select').closest('label').classList.toggle('d-none', isLaptop);
            build.querySelector('.laptop-details').classList.toggle('d-none', !isLaptop);
            build.querySelector('.add-component').textContent = isLaptop ? 'Add peripheral' : 'Add component';
            build.querySelector('.compatibility-message').classList.toggle('d-none', isLaptop);
            build.querySelector('.performance-estimate').classList.toggle('d-none', isLaptop);
            setBuildLabels();
        };

        const categoryLabels = {
            cpu: 'CPU',
            gpu: 'GPU',
            ram: 'RAM',
            motherboard: 'Motherboard',
            storage: 'Storage',
            power_supply: 'Power supply',
            case: 'Case',
            cooling: 'Cooling',
            operating_system: 'Operating system',
            software: 'Software / Microsoft',
            peripheral: 'Peripheral',
            laptop: 'Laptop',
            other: 'Other',
        };

        const marketplaceLabels = {
            shopee: 'Shopee',
            lazada: 'Lazada',
            tiktok_shop: 'TikTok Shop',
            other: 'Other marketplace',
        };

        const componentSpecificationFields = {
            cpu: [
                ['Brand', 'e.g. AMD'],
                ['Socket', 'e.g. AM5'],
                ['Cores', 'e.g. 8'],
                ['Threads', 'e.g. 16'],
                ['Base clock', 'e.g. 3.8 GHz'],
                ['Max boost clock', 'e.g. Up to 5.2 GHz'],
                ['Default TDP', 'e.g. 65 W'],
                ['Memory support', 'e.g. DDR5'],
            ],
            gpu: [
                ['Brand', 'e.g. MSI'],
                ['VRAM', 'e.g. 12 GB GDDR6'],
                ['Memory bus', 'e.g. 192-bit'],
                ['Interface', 'e.g. PCIe 4.0 x16'],
                ['Length', 'e.g. 280 mm'],
                ['Recommended power supply', 'e.g. 750 W'],
            ],
            ram: [
                ['Brand', 'e.g. Kingston'],
                ['Capacity', 'e.g. 32 GB (2 x 16 GB)'],
                ['Memory type', 'e.g. DDR5 UDIMM'],
                ['Rated speed', 'e.g. 6000 MT/s'],
                ['CAS latency', 'e.g. CL36'],
                ['Voltage', 'e.g. 1.35 V'],
                ['Profile', 'e.g. AMD EXPO / Intel XMP'],
            ],
            motherboard: [
                ['Brand', 'e.g. MSI'],
                ['Socket', 'e.g. AM5'],
                ['Chipset', 'e.g. AMD B650'],
                ['Form factor', 'e.g. Micro-ATX'],
                ['Memory support', 'e.g. DDR5'],
                ['Memory slots', 'e.g. 4'],
                ['Max memory', 'e.g. 96 GB'],
                ['Storage', 'e.g. 2 x M.2 NVMe'],
                ['Networking', 'e.g. 2.5 Gb Ethernet'],
            ],
            storage: [
                ['Brand', 'e.g. Samsung'],
                ['Capacity', 'e.g. 1 TB'],
                ['Form factor', 'e.g. M.2 2280'],
                ['Interface', 'e.g. PCIe 4.0 x4 NVMe'],
                ['Sequential read', 'e.g. Up to 5,000 MB/s'],
                ['Sequential write', 'e.g. Up to 4,000 MB/s'],
            ],
            power_supply: [
                ['Brand', 'e.g. Seasonic'],
                ['Continuous output', 'e.g. 750 W'],
                ['Form factor', 'e.g. ATX'],
                ['Efficiency', 'e.g. 80 PLUS Gold'],
                ['PCIe power', 'e.g. 2 x 8-pin'],
                ['Connectors', 'e.g. 24-pin ATX, 2 x EPS'],
            ],
            case: [
                ['Brand', 'e.g. Fractal Design'],
                ['Form factor', 'e.g. Mid-tower'],
                ['Motherboard support', 'e.g. ATX, Micro-ATX'],
                ['GPU clearance', 'e.g. 340 mm'],
                ['CPU cooler clearance', 'e.g. 170 mm'],
                ['Cooling', 'e.g. 3 x 120 mm fans included'],
            ],
            cooling: [
                ['Brand', 'e.g. DeepCool'],
                ['Type', 'e.g. Single-tower air cooler'],
                ['Socket support', 'e.g. AM5, LGA1700'],
                ['Fan size', 'e.g. 120 mm'],
                ['Speed range', 'e.g. 600–1,800 RPM'],
                ['Height', 'e.g. 155 mm'],
            ],
            operating_system: [
                ['Product', 'e.g. Windows 11 Home'],
                ['Edition', 'e.g. 64-bit'],
                ['License', 'e.g. Retail'],
                ['Device limit', 'e.g. 1 PC'],
            ],
            software: [
                ['Product', 'e.g. Microsoft 365 Personal'],
                ['License', 'e.g. 12-month subscription'],
                ['Subscription term', 'e.g. 1 year'],
                ['Device limit', 'e.g. 5 devices'],
            ],
            peripheral: [
                ['Brand', 'e.g. Logitech'],
                ['Connector', 'e.g. USB-A'],
                ['Standard', 'e.g. USB 3.0'],
                ['Length', 'e.g. 2 m'],
                ['Compatibility', 'e.g. Windows and macOS'],
            ],
            other: [
                ['Brand', 'e.g. Manufacturer'],
                ['Key specification', 'e.g. Model, size, or capacity'],
                ['Compatibility', 'e.g. Supported systems or parts'],
            ],
        };
        const componentSpecValues = {};
        let activeComponentSpecType = null;
        const renderComponentSpecFields = () => {
            if (activeComponentSpecType) {
                componentSpecValues[activeComponentSpecType] = Object.fromEntries(
                    [...componentSpecFields.querySelectorAll('[data-specification-value]')]
                        .map((input) => [input.dataset.specificationLabel, input.value]),
                );
            }

            const type = componentCreateType.value;
            componentSpecFields.replaceChildren();
            (componentSpecificationFields[type] || []).forEach(([label, placeholder], index) => {
                const field = document.createElement('div');
                field.className = 'col-12 col-md-6 col-lg-4';
                const inputId = `new-component-spec-${type}-${index}`;
                const fieldLabel = document.createElement('label');
                fieldLabel.className = 'form-label small';
                fieldLabel.htmlFor = inputId;
                fieldLabel.textContent = label;
                const input = document.createElement('input');
                input.className = 'form-control';
                input.id = inputId;
                input.maxLength = 120;
                input.placeholder = placeholder;
                input.dataset.specificationLabel = label;
                input.dataset.specificationValue = '';
                input.value = componentSpecValues[type]?.[label] || '';
                field.append(fieldLabel, input);
                componentSpecFields.append(field);
            });
            activeComponentSpecType = type;
        };
        componentCreateType.addEventListener('change', renderComponentSpecFields);
        renderComponentSpecFields();

        const buildTemplates = {
            basic: {
                name: 'Basic / low-end',
                use: 'For office, study, browsing, and light or esports gaming.',
                targets: [
                    'CPU: modern 4–6 cores; match the motherboard socket.',
                    'Graphics: integrated for office use, or an entry-level GPU for 1080p esports and lighter games.',
                    'Memory: 16 GB dual-channel, compatible with the motherboard.',
                    'Storage: 500 GB NVMe SSD.',
                    'Power, case, and cooling: quality 500–650 W PSU sized to the exact GPU, airflow case, and compatible cooler.',
                ],
                browseTargets: {
                    cpu: { text: 'Look for a modern 4–6-core CPU; confirm motherboard socket and BIOS support.', metric: 'cores', min: 4, max: 6 },
                    gpu: { text: 'For office use, integrated graphics may be enough; for games, look for an entry-level GPU and check the exact model.' },
                    ram: { text: 'Target 16 GB of compatible dual-channel memory.', metric: 'capacityGb', min: 16, max: 16 },
                    motherboard: { text: 'Match the selected CPU socket, memory generation, and case form factor.' },
                    storage: { text: 'Target a 500 GB NVMe SSD.', metric: 'capacityGb', min: 450, max: 750, requiresNvme: true },
                    power_supply: { text: 'Target a quality 500–650 W PSU; verify the exact GPU power recommendation and connectors.', metric: 'wattage', min: 500, max: 650 },
                    case: { text: 'Check motherboard form factor, GPU length, and cooler clearance.' },
                    cooling: { text: 'Check CPU socket support and case clearance; the stock cooler may be enough for some CPUs.' },
                },
            },
            mid: {
                name: 'Mid-range',
                use: 'For 1080p gaming, everyday productivity, and mainstream editing.',
                targets: [
                    'CPU: modern 6–8 cores; verify socket and BIOS support.',
                    'Graphics: mainstream GPU; 1080p high or tuned 1440p settings are reasonable starting targets.',
                    'Memory: 32 GB dual-channel, compatible with the motherboard.',
                    'Storage: 1 TB NVMe SSD.',
                    'Power, case, and cooling: quality 650–750 W PSU sized to the exact GPU, with suitable airflow and cooler clearance.',
                ],
                browseTargets: {
                    cpu: { text: 'Look for a modern 6–8-core CPU; confirm motherboard socket and BIOS support.', metric: 'cores', min: 6, max: 8 },
                    gpu: { text: 'Look for a mainstream GPU suited to 1080p high or tuned 1440p; check the exact model and games.' },
                    ram: { text: 'Target 32 GB of compatible dual-channel memory.', metric: 'capacityGb', min: 32, max: 32 },
                    motherboard: { text: 'Match the selected CPU socket, memory generation, and case form factor.' },
                    storage: { text: 'Target a 1 TB NVMe SSD.', metric: 'capacityGb', min: 900, max: 1200, requiresNvme: true },
                    power_supply: { text: 'Target a quality 650–750 W PSU; verify the exact GPU power recommendation and connectors.', metric: 'wattage', min: 650, max: 750 },
                    case: { text: 'Check motherboard form factor, GPU length, and cooler clearance.' },
                    cooling: { text: 'Check CPU socket support, cooling needs, and case clearance.' },
                },
            },
            high: {
                name: 'High-end',
                use: 'For demanding 1440p gaming, heavier editing or 3D work, and multitasking.',
                targets: [
                    'CPU: modern 8–12+ cores, chosen for the target applications.',
                    'Graphics: high-end GPU; 12 GB+ VRAM is a useful target for higher resolutions and larger creative workloads.',
                    'Memory: 32–64 GB, based on the applications and project sizes.',
                    'Storage: 2 TB NVMe SSD, with additional drives if large media storage is needed.',
                    'Power, case, and cooling: quality PSU sized to the GPU manufacturer recommendation, plus verified GPU, cooler, and case clearances.',
                ],
                browseTargets: {
                    cpu: { text: 'Look for a modern 8-core or higher CPU suited to the target applications.', metric: 'cores', min: 8 },
                    gpu: { text: 'Look for a high-end GPU; 12 GB or more of VRAM is a useful starting target, but check the exact model.', metric: 'vramGb', min: 12 },
                    ram: { text: 'Target 32–64 GB of compatible memory, based on the applications and project sizes.', metric: 'capacityGb', min: 32, max: 64 },
                    motherboard: { text: 'Match the selected CPU socket and memory generation; check expansion and storage needs.' },
                    storage: { text: 'Target a 2 TB or larger NVMe SSD.', metric: 'capacityGb', min: 1800, requiresNvme: true },
                    power_supply: { text: 'Use the GPU manufacturer’s PSU recommendation; 850 W or higher is a starting point for many high-end builds.', metric: 'wattage', min: 850 },
                    case: { text: 'Verify motherboard form factor, high-end GPU length, and radiator/cooler clearance.' },
                    cooling: { text: 'Match cooler capacity and socket support to the CPU, and verify radiator and case clearance.' },
                },
            },
        };

        const getPartSpecification = (part, labels) => {
            const expectedLabels = new Set(labels.map((label) => label.toLowerCase().replace(/[^a-z0-9]/g, '')));
            const entry = Object.entries(part.specifications || {}).find(([label]) =>
                expectedLabels.has(label.toLowerCase().replace(/[^a-z0-9]/g, '')),
            );
            return entry ? String(entry[1]) : null;
        };

        const getComponentBrand = (part) => {
            const specifiedBrand = getPartSpecification(part, ['Brand', 'Manufacturer']);
            if (specifiedBrand) return specifiedBrand;

            const brands = [
                'ASRock', 'ASUS', 'ADATA', 'AMD', 'Antec', 'Arctic', 'be quiet!', 'Cooler Master',
                'Corsair', 'Crucial', 'DeepCool', 'EVGA', 'Fractal Design', 'G.Skill', 'GALAX',
                'Gigabyte', 'Kingston', 'Lian Li', 'MSI', 'NVIDIA', 'Noctua', 'NZXT', 'Palit',
                'Patriot', 'PNY', 'PowerColor', 'Samsung', 'Sapphire', 'Seagate', 'Seasonic',
                'SilverStone', 'Super Flower', 'TeamGroup', 'Thermaltake', 'Western Digital', 'XFX', 'Zotac',
            ];
            const name = String(part.name || '').toLowerCase();

            return brands.find((brand) => name.startsWith(`${brand.toLowerCase()} `)) || '';
        };

        const getNumericPartSpecification = (part, labels) => {
            const value = getPartSpecification(part, labels);
            const match = value?.match(/^\s*(\d+(?:\.\d+)?)/);
            return match ? Number(match[1]) : null;
        };

        const getCapacityInGb = (value) => {
            const match = value?.match(/^\s*(\d+(?:\.\d+)?)\s*(TB|GB|MB)\b/i);
            if (!match) return null;
            const amount = Number(match[1]);
            const unit = match[2].toUpperCase();
            return unit === 'TB' ? amount * 1000 : unit === 'MB' ? amount / 1000 : amount;
        };

        const matchesProfileTarget = (part, target) => {
            if (!target?.metric) return false;

            let value = null;
            if (target.metric === 'cores') {
                value = getNumericPartSpecification(part, ['Cores', 'Core count']);
            } else if (target.metric === 'capacityGb') {
                value = getCapacityInGb(getPartSpecification(part, ['Capacity']));
            } else if (target.metric === 'wattage') {
                value = getNumericPartSpecification(part, ['Wattage', 'Watts', 'Power output']);
            } else if (target.metric === 'vramGb') {
                value = getCapacityInGb(getPartSpecification(part, ['VRAM']));
            }

            if (value === null || value < target.min || (target.max !== undefined && value > target.max)) {
                return false;
            }

            if (target.requiresNvme) {
                const specifications = Object.entries(part.specifications || {}).map(([label, spec]) => `${label} ${spec}`).join(' ');
                if (!/\bnvme\b/i.test(`${specifications} ${part.description || ''}`)) return false;
            }

            return true;
        };

        const updateComponentProfileGuidance = () => {
            const target = document.getElementById('component-profile-guidance');
            const build = activeRow?.closest('.pc-build');
            const profileKey = build?.querySelector('.build-template-select')?.value;
            const profile = buildTemplates[profileKey];
            const category = document.getElementById('catalog-category').value;
            const recommendation = profile?.browseTargets[category];
            target.replaceChildren();

            if (!profile || !recommendation) {
                target.classList.add('d-none');
                return null;
            }

            const heading = document.createElement('strong');
            heading.textContent = `${profile.name} guide · ${categoryLabels[category] || category}: `;
            const description = document.createElement('span');
            description.textContent = recommendation.text;
            const note = document.createElement('div');
            note.className = 'small mt-1';
            note.textContent = 'A “Matches profile spec” badge checks only the listed measurable target. Verify compatibility, exact model, price, and availability before choosing.';
            target.append(heading, description, note);
            target.classList.remove('d-none');
            return { profile, recommendation };
        };

        const updateBuildTemplateGuidance = (build) => {
            const target = build.querySelector('.build-template-guidance');
            const profile = buildTemplates[build.querySelector('.build-template-select').value];
            target.replaceChildren();

            if (!profile) {
                target.className = 'build-template-guidance small text-body-secondary mt-2';
                target.textContent = 'Choose a profile to see suggested specs. This guide will not add parts or prices.';
                return;
            }

            target.className = 'build-template-guidance alert alert-info py-2 px-3 mt-2 mb-0';
            const heading = document.createElement('strong');
            heading.className = 'd-block mb-1';
            heading.textContent = `${profile.name}: ${profile.use}`;
            const note = document.createElement('p');
            note.className = 'small mb-2';
            note.textContent = 'To use this guide, select exact catalogue items with Browse parts and set their prices yourself. No parts or prices are added automatically.';
            const list = document.createElement('ul');
            list.className = 'small mb-0 ps-3';
            profile.targets.forEach((item) => {
                const listItem = document.createElement('li');
                listItem.textContent = item;
                list.appendChild(listItem);
            });

            target.append(heading, note, list);
        };

        const updateComponentSpecifications = (row) => {
            const select = row.querySelector('.component-select');
            const option = select.selectedOptions[0];
            const target = row.querySelector('.component-specifications');
            const status = row.querySelector('.component-status');
            row.querySelector('.component-quantity').required = Boolean(select.value);
            row.querySelector('.component-cost').required = Boolean(select.value);
            if (!option?.value) {
                target.replaceChildren();
                const selection = row.querySelector('.component-selection');
                selection.replaceChildren();
                const emptySelection = document.createElement('span');
                emptySelection.className = 'small text-body-secondary';
                emptySelection.textContent = 'No component selected';
                selection.append(emptySelection);
                row.querySelector('.component-price').placeholder = 'Choose a part first';
                status.textContent = 'Not selected';
                status.classList.remove('text-success');
                status.classList.add('text-body-secondary');
                return;
            }

            const specifications = JSON.parse(option.dataset.specifications || '{}');
            const selection = row.querySelector('.component-selection');
            selection.replaceChildren();
            const identity = document.createElement('div');
            identity.className = 'd-flex flex-wrap align-items-center gap-2';
            const name = document.createElement('strong');
            name.className = 'component-selected-name text-break text-body-emphasis';
            name.textContent = option.textContent.trim();
            identity.append(name);
            const brand = getComponentBrand({ name: name.textContent, specifications });
            if (brand) {
                const brandBadge = document.createElement('span');
                brandBadge.className = 'badge rounded-pill text-bg-primary';
                brandBadge.textContent = brand;
                identity.append(brandBadge);
            }
            const selectionDetails = document.createElement('div');
            selectionDetails.className = 'small text-body-secondary mt-1';
            const sellingPrice = Number(option.dataset.price || 0);
            selectionDetails.textContent = `Builder catalogue · ${sellingPrice > 0 ? `RM ${sellingPrice.toFixed(2)}` : 'No customer price set'} · ${option.dataset.supplier || 'No supplier linked'}`;
            selection.append(identity, selectionDetails);

            target.replaceChildren();
            Object.entries(specifications)
                .filter(([label]) => !['name', 'source', 'brand', 'manufacturer'].includes(label.toLowerCase().replace(/[^a-z0-9]/g, '')))
                .slice(0, 6)
                .forEach(([label, value]) => {
                    const specification = document.createElement('span');
                    specification.className = 'badge rounded-pill text-bg-light border text-dark fw-normal';
                    specification.textContent = `${label}: ${value}`;
                    target.append(specification);
                });
            row.querySelector('.component-price').placeholder = Number(option.dataset.price) > 0
                ? 'Use RM selling price'
                : 'Enter RM quote price';
            status.textContent = 'Selected';
            status.classList.remove('text-body-secondary');
            status.classList.add('text-success');
        };

        const updateCompatibility = () => {
            builds.querySelectorAll('.pc-build').forEach((build) => {
                const rows = rowsForBuild(build);
                const motherboardOption = rows
                    .map((row) => row.querySelector('.component-select').selectedOptions[0])
                    .find((option) => option?.dataset.type === 'motherboard');
                const motherboardSocket = motherboardOption?.dataset.socket?.trim().toLowerCase();

                rows.forEach((row) => {
                    const select = row.querySelector('.component-select');
                    [...select.options].forEach((option) => {
                        if (option.dataset.type !== 'cpu') return;
                        const cpuSocket = option.dataset.socket?.trim().toLowerCase();
                        option.disabled = Boolean(motherboardSocket && cpuSocket && cpuSocket !== motherboardSocket && !option.selected);
                    });
                    updateComponentSpecifications(row);
                });

                const compatibilityMessage = build.querySelector('.compatibility-message');
                if (!motherboardOption) {
                    compatibilityMessage.textContent = 'Select a motherboard to filter processors by socket. Add a “Socket: …” line to component descriptions to enable compatibility matching.';
                } else if (!motherboardSocket) {
                    compatibilityMessage.textContent = 'This motherboard has no socket specification. CPUs remain selectable, but compatibility cannot be checked until you add “Socket: …” to the motherboard specs.';
                } else {
                    const selectedCpu = rows
                        .map((row) => row.querySelector('.component-select').selectedOptions[0])
                        .find((option) => option?.dataset.type === 'cpu');
                    const selectedCpuSocket = selectedCpu?.dataset.socket?.trim();
                    if (selectedCpu && !selectedCpuSocket) {
                        compatibilityMessage.textContent = `The selected CPU has no socket specification. Add “Socket: …” to its specs to verify compatibility with ${motherboardOption.dataset.socket}.`;
                    } else if (selectedCpuSocket && selectedCpuSocket.toLowerCase() !== motherboardSocket) {
                        compatibilityMessage.textContent = `The selected ${selectedCpuSocket} CPU does not match the ${motherboardOption.dataset.socket} motherboard. Select a compatible processor before creating a quotation.`;
                    } else {
                        compatibilityMessage.textContent = `CPU choices with a different known socket are disabled. Check the motherboard manufacturer’s CPU support list and BIOS requirements before purchase.`;
                    }
                }
            });

        };

        const getSelectedParts = (build) => rowsForBuild(build).flatMap((row) => {
            const option = row.querySelector('.component-select').selectedOptions[0];
            if (!option?.value) return [];

            return [{
                type: option.dataset.type || row.querySelector('.component-type').value,
                name: option.textContent.trim(),
                specifications: JSON.parse(option.dataset.specifications || '{}'),
                quantity: Number(row.querySelector('.component-quantity').value),
            }];
        });

        const getSpecification = (part, ...labels) => {
            const entry = Object.entries(part.specifications).find(([label]) => (
                labels.includes(label.toLowerCase())
            ));
            return entry?.[1] || '';
        };

        const parseNumber = (value) => {
            const match = String(value ?? '').match(/[\d,.]+/);
            return match ? Number(match[0].replace(/,/g, '')) : null;
        };

        const parseMemoryCapacity = (value) => {
            const text = String(value || '');
            const kit = text.match(/(\d+(?:\.\d+)?)\s*[x×]\s*(\d+(?:\.\d+)?)\s*(TB|GB)\b/i);
            if (kit) {
                return Number(kit[1]) * Number(kit[2]) * (kit[3].toUpperCase() === 'TB' ? 1024 : 1);
            }

            const capacity = text.match(/(\d+(?:\.\d+)?)\s*(TB|GB)\b/i);
            if (!capacity) return null;

            return Number(capacity[1]) * (capacity[2].toUpperCase() === 'TB' ? 1024 : 1);
        };

        const classifyGpu = (gpu) => {
            const details = `${gpu.name} ${Object.values(gpu.specifications).join(' ')}`;
            let match = details.match(/\bRTX\s*(\d{4})\s*(TI|SUPER)?\b/i);

            if (match) {
                const model = Number(match[1]);
                const generation = Math.floor(model / 100);
                const classNumber = model % 100;
                if (generation >= 40) {
                    if (classNumber >= 70) return 'high';
                    if (classNumber >= 60) return 'mainstream';
                    return 'entry';
                }
                if (generation >= 20) {
                    if (classNumber >= 80) return 'high';
                    if (classNumber >= 60) return 'mainstream';
                    return 'entry';
                }
            }

            match = details.match(/\bGTX\s*(\d{4})\b/i);
            if (match) {
                const model = Number(match[1]);
                const generation = Math.floor(model / 100);
                const classNumber = model % 100;
                return (generation >= 16 && classNumber >= 60) || (generation >= 10 && classNumber >= 70)
                    ? 'mainstream'
                    : 'entry';
            }

            match = details.match(/\bRX\s*(\d{4})\s*(XTX|XT)?\b/i);
            if (match) {
                const model = Number(match[1]);
                if (model >= 9000) {
                    if (model >= 9070) return 'high';
                    if (model >= 9060) return 'mainstream';
                    return 'entry';
                }
                if (model >= 7000) {
                    if (model >= 7800) return 'high';
                    if (model >= 7600) return 'mainstream';
                    return 'entry';
                }
                if (model >= 6000) {
                    if (model >= 6800) return 'high';
                    if (model >= 6600) return 'mainstream';
                    return 'entry';
                }
                if (model >= 5000) return model >= 5700 ? 'mainstream' : 'entry';
            }

            match = details.match(/\bARC\s+([AB])\s*(\d{3})\b/i);
            if (match) {
                const series = match[1].toUpperCase();
                const model = Number(match[2]);
                if (series === 'B') return model >= 580 ? 'mainstream' : 'entry';
                return model >= 750 ? 'mainstream' : 'entry';
            }

            return null;
        };

        const gamingTierDescriptions = {
            entry: 'Entry GPU class; esports and lighter games at 1080p low-to-medium settings are safer expectations.',
            mainstream: 'Mainstream GPU class; 1080p high or tuned 1440p settings are reasonable starting points.',
            high: 'Higher-end GPU class; 1440p is a reasonable target and 4K depends heavily on the game and settings.',
        };

        const updatePerformanceEstimate = (build) => {
            const parts = getSelectedParts(build);
            const cpu = parts.find((part) => part.type === 'cpu');
            const gpu = parts.find((part) => part.type === 'gpu');
            const ramParts = parts.filter((part) => part.type === 'ram');
            const coreCount = cpu
                ? parseNumber(getSpecification(cpu, 'cores', 'core count'))
                : null;
            const ramCapacities = ramParts.map((part) => {
                const capacity = getSpecification(part, 'capacity', 'memory capacity', 'size') || part.name;
                return parseMemoryCapacity(capacity);
            });
            const ramCapacity = ramCapacities.length && ramCapacities.every((capacity) => capacity !== null)
                ? ramParts.reduce((total, part, index) => {
                    const quantity = Number.isFinite(part.quantity) && part.quantity > 0 ? part.quantity : 1;
                    return total + ramCapacities[index] * quantity;
                }, 0)
                : null;
            const gamingTarget = build.querySelector('[data-performance-gaming]');
            const workTarget = build.querySelector('[data-performance-work]');

            if (!gpu) {
                gamingTarget.textContent = 'Select a graphics card with an exact model name. VRAM capacity alone is not enough to estimate gaming performance.';
            } else {
                const performanceClass = classifyGpu(gpu);
                if (performanceClass === null) {
                    gamingTarget.textContent = 'This GPU model is not recognized. Add its exact model name to the part details for a rough gaming tier.';
                } else {
                    const notes = [];
                    if (!cpu) notes.push('Select a CPU to check for possible CPU limits.');
                    else if (coreCount !== null && coreCount < 6) notes.push('The selected CPU may limit some games.');
                    if (ramCapacity === null) notes.push('Add RAM capacity specs to check memory limits.');
                    else if (ramCapacity < 16) notes.push('Less than 16 GB system RAM may limit newer games.');
                    gamingTarget.textContent = `${gamingTierDescriptions[performanceClass]} ${notes.join(' ')}`;
                }
            }

            if (!cpu) {
                workTarget.textContent = 'Select a CPU to estimate work and multitasking performance.';
                return;
            }
            if (coreCount === null) {
                workTarget.textContent = 'Add a “Cores: 6” specification to the CPU part for a work estimate.';
                return;
            }
            if (ramCapacity === null) {
                workTarget.textContent = 'Select RAM and add its “Capacity: 16 GB” specification for a work estimate.';
                return;
            }

            let workEstimate;
            if (coreCount >= 12 && ramCapacity >= 32) {
                workEstimate = 'Strong for heavy multitasking, compiling, and larger creative workloads.';
            } else if (coreCount >= 8 && ramCapacity >= 16) {
                workEstimate = 'Good for multitasking, development, and mainstream creative work.';
            } else if (coreCount >= 6 && ramCapacity >= 16) {
                workEstimate = 'Balanced for office work, coding, and light-to-moderate editing.';
            } else if (coreCount >= 4 && ramCapacity >= 16) {
                workEstimate = 'Comfortable for everyday office and study; demanding editing or virtual machines may feel limited.';
            } else {
                workEstimate = 'Best for basic office, browsing, and study; heavier multitasking and creative work may be limited.';
            }

            const storageParts = parts.filter((part) => part.type === 'storage');
            const hasSolidStateDrive = storageParts.some((part) => (
                /SSD|NVMe|solid.?state/i.test(`${part.name} ${Object.values(part.specifications).join(' ')}`)
            ));
            if (hasSolidStateDrive) {
                workEstimate += ' An SSD/NVMe is selected for faster boot and app loading.';
            } else if (storageParts.length) {
                workEstimate += ' No SSD/NVMe is identified; storage may slow boot and app loading.';
            } else {
                workEstimate += ' Select storage to assess boot and app loading.';
            }

            workTarget.textContent = workEstimate;
        };

        const updateWhatsAppMessage = (subtotal, discount, tax, total) => {
            const messageField = document.getElementById('whatsapp-build-message');
            const copyButton = document.getElementById('copy-whatsapp-message');
            const copyStatus = document.getElementById('whatsapp-copy-status');
            const messageLines = [];
            let selectedCount = 0;
            let unpricedCount = 0;
            const quotedDeviceTypes = new Set();

            builds.querySelectorAll('.pc-build').forEach((build, index) => {
                const selectedRows = rowsForBuild(build).filter((row) =>
                    !row.hidden && row.querySelector('.component-select').value
                );
                if (selectedRows.length === 0) return;

                selectedCount += selectedRows.length;
                const deviceName = build.querySelector('.build-device-type').value === 'laptop' ? 'Laptop' : 'PC';
                quotedDeviceTypes.add(deviceName);
                messageLines.push(`\n*${deviceName} ${index + 1}*`);
                if (deviceName === 'Laptop') {
                    const brand = build.querySelector('.laptop-brand').value.trim();
                    const model = build.querySelector('.laptop-model').value.trim();
                    const specifications = build.querySelector('.laptop-specifications').value.trim();
                    if (brand) messageLines.push(`- Brand: ${brand}`);
                    if (model) messageLines.push(`- Model: ${model}`);
                    if (specifications) messageLines.push(`- Specifications: ${specifications}`);
                }
                selectedRows.forEach((row) => {
                    const option = row.querySelector('.component-select').selectedOptions[0];
                    const quantity = Number(row.querySelector('.component-quantity').value) || 1;
                    const priceInput = row.querySelector('.component-price');
                    const unitPrice = priceInput.value === '' ? Number(option?.dataset.price || 0) : Number(priceInput.value);
                    const category = row.querySelector('.component-category').textContent.trim();
                    const price = unitPrice > 0
                        ? `RM ${(unitPrice * quantity).toFixed(2)}`
                        : 'Price to be confirmed';

                    if (unitPrice <= 0) unpricedCount += 1;
                    messageLines.push(`- ${category}: ${option.textContent.trim()} × ${quantity} — ${price}`);
                });
            });

            copyButton.disabled = selectedCount === 0;
            copyStatus.textContent = '';
            copyStatus.className = 'small text-body-secondary mb-3';
            if (selectedCount === 0) {
                messageField.value = '';
                return;
            }

            const customerName = form.querySelector('[name="customer_name"]').value.trim() || 'there';
            const buildName = form.querySelector('[name="build_name"]').value.trim();
            const intendedUse = form.querySelector('[name="intended_use"]').value.trim();
            const subtotalLabel = unpricedCount > 0 ? 'Subtotal for priced items' : 'Subtotal';
            const totalLabel = unpricedCount > 0
                ? `Estimated total for priced items only (${unpricedCount} item${unpricedCount === 1 ? '' : 's'} still need pricing)`
                : `Estimated total including ${taxRate.toFixed(2)}% tax`;
            const pricingLines = [`${subtotalLabel}: RM ${subtotal.toFixed(2)}`];
            if (discount > 0) pricingLines.push(`Discount: RM ${discount.toFixed(2)}`);
            pricingLines.push(
                `Tax (${taxRate.toFixed(2)}%): RM ${tax.toFixed(2)}`,
                `*${totalLabel}: RM ${total.toFixed(2)}*`,
            );

            const deviceDescription = quotedDeviceTypes.size > 1
                ? 'custom PC and laptop quote'
                : (quotedDeviceTypes.has('Laptop') ? 'custom laptop quote' : 'custom PC build');
            const message = [`Hi ${customerName}, here's the proposed ${buildName || deviceDescription}:`];
            if (intendedUse) message.push(`For: ${intendedUse}`);
            message.push(
                ...messageLines,
                '',
                ...pricingLines,
                '',
                'Let me know if you would like any changes.',
            );
            messageField.value = message.join('\n');
        };

        const updateEstimate = () => {
            let subtotal = 0;
            let costTotal = 0;
            allRows().forEach((row) => {
                if (row.hidden) return;
                const select = row.querySelector('.component-select');
                const quantity = Number(row.querySelector('.component-quantity').value) || 0;
                const priceInput = row.querySelector('.component-price');
                const costInput = row.querySelector('.component-cost');
                const selectedOption = select.selectedOptions[0];
                const price = priceInput.value === '' ? Number(selectedOption?.dataset.price || 0) : Number(priceInput.value);
                const cost = Number(costInput.value) || 0;
                subtotal += quantity * price;
                costTotal += quantity * cost;
            });
            const discountInput = form.querySelector('[name="discount_amount"]');
            const requestedDiscount = Number(discountInput.value) || 0;
            const discount = Math.min(requestedDiscount, subtotal);
            const taxableSubtotal = subtotal - discount;
            discountInput.setCustomValidity(requestedDiscount > subtotal
                ? 'Discount cannot exceed the subtotal.'
                : '');
            const tax = Math.round(taxableSubtotal * taxRate) / 100;
            document.getElementById('build-subtotal').textContent = `RM ${subtotal.toFixed(2)}`;
            document.getElementById('build-discount').textContent = `- RM ${discount.toFixed(2)}`;
            document.getElementById('build-cost-total').textContent = `RM ${costTotal.toFixed(2)}`;
            document.getElementById('build-gross-profit').textContent = `RM ${(taxableSubtotal - costTotal).toFixed(2)}`;
            document.getElementById('build-tax').textContent = `RM ${tax.toFixed(2)}`;
            document.getElementById('build-total').textContent = `RM ${(taxableSubtotal + tax).toFixed(2)}`;
            updateWhatsAppMessage(subtotal, discount, tax, taxableSubtotal + tax);
            builds.querySelectorAll('.pc-build').forEach(updatePerformanceEstimate);
        };

        const setNames = () => {
            setBuildLabels();
            builds.querySelectorAll('.pc-build').forEach((build, index) => {
                build.querySelector('.build-device-type').name = `device_types[${index}]`;
                build.querySelector('.laptop-brand').name = `device_details[${index}][brand]`;
                build.querySelector('.laptop-model').name = `device_details[${index}][model]`;
                build.querySelector('.laptop-specifications').name = `device_details[${index}][specifications]`;
            });
            allRows().forEach((row, index) => {
                row.querySelector('.component-select').name = `items[${index}][custom_pc_component_id]`;
                row.querySelector('.component-quantity').name = `items[${index}][quantity]`;
                row.querySelector('.component-cost').name = `items[${index}][unit_cost]`;
                row.querySelector('.component-price').name = `items[${index}][unit_price]`;
                row.querySelector('.component-type').name = `items[${index}][component_type]`;
                row.querySelector('.component-build-group').name = `items[${index}][build_group]`;
                row.querySelector('.component-build-group').value = row.closest('.pc-build').dataset.buildIndex;
            });
        };

        const syncComponentSections = () => allRows().forEach((row) => {
            const option = row.querySelector('.component-select').selectedOptions[0];
            const type = option?.dataset.type || row.querySelector('.component-type').value;
            const label = categoryLabels[type];
            if (label) {
                row.querySelector('.component-category').textContent = label;
                row.querySelector('.component-type').value = type;
                row.dataset.deviceComponent = type === 'laptop'
                    ? 'laptop'
                    : (type === 'peripheral' ? 'shared' : 'pc');
            }
        });

        const searchParts = async (page = 1) => {
            const requestNumber = ++searchRequest;
            currentPage = page;
            const params = new URLSearchParams(new FormData(searchForm));
            params.set('page', String(page));
            searchStatus.textContent = 'Searching parts…';
            searchResults.replaceChildren();
            const profileGuidance = updateComponentProfileGuidance();

            try {
                const response = await fetch(`${picker.dataset.searchUrl}?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                });
                const result = await response.json();
                if (!response.ok) {
                    throw new Error(result.message || 'The parts search failed. Check the filters and try again.');
                }
                if (requestNumber !== searchRequest) return;

                searchStatus.textContent = `${result.meta.total.toLocaleString()} catalogue parts found. Customer prices and filters are in RM; source-currency prices are reference only.`;
                lastPage = result.meta.last_page;
                pageStatus.textContent = `Page ${result.meta.current_page} of ${lastPage}`;
                document.getElementById('component-search-previous').disabled = result.meta.current_page <= 1;
                document.getElementById('component-search-next').disabled = result.meta.current_page >= lastPage;

                if (result.data.length === 0) {
                    searchResults.textContent = 'No parts match these filters.';
                    return;
                }

                result.data.forEach((part) => {
                    const item = document.createElement('div');
                    item.className = 'list-group-item p-3';
                    const row = document.createElement('div');
                    row.className = 'row g-3 align-items-center';
                    const details = document.createElement('div');
                    details.className = 'col-12 col-lg-7';
                    const heading = document.createElement('div');
                    heading.className = 'd-flex flex-wrap align-items-center gap-2';
                    const name = document.createElement('div');
                    name.className = 'fw-semibold fs-6';
                    name.textContent = part.name;
                    heading.append(name);
                    if (profileGuidance && matchesProfileTarget(part, profileGuidance.recommendation)) {
                        const recommendationBadge = document.createElement('span');
                        recommendationBadge.className = 'badge text-bg-success ms-2';
                        recommendationBadge.textContent = 'Matches profile spec';
                        name.append(recommendationBadge);
                    }
                    const metadata = document.createElement('div');
                    metadata.className = 'd-flex flex-wrap align-items-center gap-2 mt-1';
                    const category = document.createElement('span');
                    category.className = 'badge text-bg-light border text-dark';
                    category.textContent = categoryLabels[part.type] || part.type;
                    const sku = document.createElement('span');
                    sku.className = 'small text-body-secondary';
                    sku.textContent = part.sku ? `SKU: ${part.sku}` : 'No SKU';
                    const catalogue = document.createElement('span');
                    catalogue.className = 'badge text-bg-secondary';
                    catalogue.textContent = 'Builder catalogue · no inventory stock';
                    metadata.append(category, sku, catalogue);

                    const specificationSummary = Object.entries(part.specifications || {})
                        .filter(([label]) => !['name', 'source'].includes(label.toLowerCase().replace(/[^a-z0-9]/g, '')))
                        .slice(0, 5)
                        .map(([label, value]) => `${label}: ${value}`);
                    if (specificationSummary.length > 0) {
                        const specifications = document.createElement('div');
                        specifications.className = 'd-flex flex-wrap gap-1 mt-2';
                        specificationSummary.forEach((specification) => {
                            const badge = document.createElement('span');
                            badge.className = 'badge rounded-pill text-bg-light border text-dark fw-normal';
                            badge.textContent = specification;
                            specifications.append(badge);
                        });
                        details.append(heading, metadata, specifications);
                    } else {
                        details.append(heading, metadata);
                    }

                    const source = getPartSpecification(part, ['Source']);
                    const catalogPrice = Number(part.catalog_price);
                    const catalogCurrency = String(part.catalog_currency || '').toUpperCase();
                    if (source || (catalogPrice > 0 && catalogCurrency)) {
                        const sourceNote = document.createElement('div');
                        sourceNote.className = 'small text-body-secondary mt-2';
                        sourceNote.textContent = source ? `Source: ${source}` : '';
                        if (catalogPrice > 0 && catalogCurrency) {
                            sourceNote.textContent += `${source ? ' · ' : ''}Reference only: ${catalogCurrency} ${catalogPrice.toFixed(2)} (not used as an RM quote price)`;
                        }
                        details.append(sourceNote);
                    }

                    const supplierNames = document.createElement('div');
                    supplierNames.className = 'small text-body-secondary mt-2';
                    supplierNames.textContent = part.supplier ? `Suppliers: ${part.supplier}` : 'No supplier linked';
                    details.append(supplierNames);

                    (part.supplier_offers || []).forEach((offer) => {
                        const offerDetails = document.createElement('div');
                        offerDetails.className = 'small text-body-secondary mt-1';
                        offerDetails.textContent = `${offer.name} · Cost RM ${offer.cost_price === null ? '—' : Number(offer.cost_price).toFixed(2)} · Unit RM ${offer.unit_price === null ? '—' : Number(offer.unit_price).toFixed(2)}`;
                        if (offer.product_url) {
                            const productLink = document.createElement('a');
                            productLink.href = offer.product_url;
                            productLink.target = '_blank';
                            productLink.rel = 'noopener noreferrer';
                            productLink.textContent = 'Supplier product';
                            productLink.className = 'ms-2';
                            offerDetails.append(productLink);
                        }
                        details.append(offerDetails);
                    });

                    (part.marketplace_links || []).forEach((link) => {
                        const linkDetails = document.createElement('div');
                        linkDetails.className = 'small text-body-secondary mt-1';
                        const productLink = document.createElement('a');
                        productLink.href = link.url;
                        productLink.target = '_blank';
                        productLink.rel = 'noopener noreferrer';
                        const marketplaceLabel = marketplaceLabels[link.marketplace] || 'Marketplace';
                        productLink.textContent = link.category
                            ? `${marketplaceLabel} · ${categoryLabels[link.category] || link.category}`
                            : marketplaceLabel;
                        linkDetails.append(productLink);
                        details.append(linkDetails);
                    });

                    const pricing = document.createElement('div');
                    pricing.className = 'col-12 col-sm-6 col-lg-3';
                    const sellingPrice = Number(part.selling_price);
                    const customerPrice = document.createElement('div');
                    customerPrice.className = sellingPrice > 0 ? 'fw-semibold text-success' : 'fw-semibold text-warning-emphasis';
                    customerPrice.textContent = sellingPrice > 0 ? `RM ${sellingPrice.toFixed(2)}` : 'RM quote price needed';
                    const costPrice = document.createElement('div');
                    costPrice.className = 'small text-body-secondary mt-1';
                    costPrice.textContent = Number(part.cost_price) > 0
                        ? `Our cost RM ${Number(part.cost_price).toFixed(2)}`
                        : 'Our cost not set';
                    pricing.append(customerPrice, costPrice);
                    if (sellingPrice <= 0) {
                        const priceNote = document.createElement('div');
                        priceNote.className = 'small text-warning-emphasis';
                        priceNote.textContent = 'Enter a customer price after selecting this part.';
                        pricing.append(priceNote);
                    }

                    const actions = document.createElement('div');
                    actions.className = 'col-12 col-sm-6 col-lg-2 d-flex flex-wrap gap-2 justify-content-sm-end';
                    const addMarketplaceLink = document.createElement('button');
                    addMarketplaceLink.type = 'button';
                    addMarketplaceLink.className = 'btn btn-sm btn-outline-secondary';
                    addMarketplaceLink.textContent = 'Add marketplace link';
                    addMarketplaceLink.setAttribute('aria-label', `Add a marketplace link for ${part.name}`);
                    addMarketplaceLink.addEventListener('click', () => {
                        marketplaceLinkPart = part;
                        document.getElementById('component-marketplace-link-part-name').textContent = part.name;
                        marketplaceLinkStatus.textContent = '';
                        marketplaceLinkStatus.className = 'small';
                        marketplaceLinkPanel.classList.remove('d-none');
                        document.getElementById('component-search-form').classList.add('d-none');
                        searchStatus.classList.add('d-none');
                        searchResults.classList.add('d-none');
                        document.querySelector('#component-picker .d-flex.justify-content-between.align-items-center.mt-3').classList.add('d-none');
                        marketplaceLinkForm.reset();
                        marketplaceLinkForm.querySelector('input[name="_token"]').value =
                            document.querySelector('meta[name="csrf-token"]')?.content || marketplaceLinkForm.querySelector('input[name="_token"]').value;
                    });
                    actions.append(addMarketplaceLink);
                    const choose = document.createElement('button');
                    choose.type = 'button';
                    choose.className = 'btn btn-sm btn-primary';
                    choose.textContent = 'Select part';
                    choose.setAttribute('aria-label', `Select ${part.name}`);
                    choose.addEventListener('click', () => selectPart(part));
                    actions.append(choose);
                    row.append(details, pricing, actions);
                    item.append(row);
                    searchResults.append(item);
                });
            } catch (error) {
                if (requestNumber !== searchRequest) return;
                searchStatus.textContent = error.message || 'The parts search failed. Try again.';
            }
        };

        document.getElementById('component-marketplace-link-cancel').addEventListener('click', () => {
            marketplaceLinkPanel.classList.add('d-none');
            document.getElementById('component-search-form').classList.remove('d-none');
            searchStatus.classList.remove('d-none');
            searchResults.classList.remove('d-none');
            document.querySelector('#component-picker .d-flex.justify-content-between.align-items-center.mt-3').classList.remove('d-none');
        });

        marketplaceLinkForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!marketplaceLinkPart) return;

            const submitButton = marketplaceLinkForm.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            marketplaceLinkStatus.textContent = 'Saving marketplace link…';
            marketplaceLinkStatus.className = 'small text-body-secondary';
            const linkUrl = picker.dataset.marketplaceLinkUrl.replace('__PART__', String(marketplaceLinkPart.id));
            const linkFormData = new FormData(marketplaceLinkForm);

            try {
                const response = await fetch(linkUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': marketplaceLinkForm.querySelector('input[name="_token"]').value,
                    },
                    body: linkFormData,
                });
                const result = await response.json();
                if (!response.ok) {
                    const validationMessage = Object.values(result.errors || {}).flat()[0];
                    throw new Error(validationMessage || result.message || 'The marketplace link could not be saved.');
                }

                marketplaceLinkStatus.textContent = `${marketplaceLabels[result.link.marketplace] || 'Marketplace'} link was added to ${marketplaceLinkPart.name}.`;
                marketplaceLinkStatus.className = 'small text-success';
                marketplaceLinkPanel.classList.add('d-none');
                document.getElementById('component-search-form').classList.remove('d-none');
                searchStatus.classList.remove('d-none');
                searchResults.classList.remove('d-none');
                document.querySelector('#component-picker .d-flex.justify-content-between.align-items-center.mt-3').classList.remove('d-none');
                await searchParts();
            } catch (error) {
                marketplaceLinkStatus.textContent = error.message || 'The marketplace link could not be saved. Try again.';
                marketplaceLinkStatus.className = 'small text-danger';
            } finally {
                submitButton.disabled = false;
            }
        });

        const selectPart = (part, closePicker = true) => {
            const select = activeRow.querySelector('.component-select');
            let option = [...select.options].find((candidate) => candidate.value === String(part.id));
            if (!option) {
                option = new Option(part.name, part.id);
                select.add(option);
            }
            option.dataset.price = String(part.selling_price);
            option.dataset.cost = String(part.cost_price);
            option.dataset.type = part.type;
            option.dataset.socket = part.socket || '';
            option.dataset.supplier = part.supplier || '';
            option.dataset.specifications = JSON.stringify(part.specifications || {});
            select.value = String(part.id);

            const priceInput = activeRow.querySelector('.component-price');
            priceInput.value = Number(part.selling_price) > 0 ? Number(part.selling_price).toFixed(2) : '';
            priceInput.placeholder = Number(part.selling_price) > 0 ? 'Use RM selling price' : 'Enter RM quote price';
            const costInput = activeRow.querySelector('.component-cost');
            costInput.value = Number(part.cost_price) > 0 ? Number(part.cost_price).toFixed(2) : '';
            activeRow.querySelector('.component-quantity').value = 1;
            syncComponentSections();
            updateCompatibility();
            updateEstimate();
            if (closePicker) pickerModal.hide();
        };

        componentCreateForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const createForm = event.currentTarget;
            const submitButton = createForm.querySelector('button[type="submit"]');
            const status = document.getElementById('component-create-status');
            submitButton.disabled = true;
            status.textContent = 'Saving builder catalogue part…';
            status.className = 'small text-body-secondary';

            try {
                const formData = new FormData(createForm);
                const structuredSpecifications = [...componentSpecFields.querySelectorAll('[data-specification-value]')]
                    .map((input) => input.value.trim() ? `${input.dataset.specificationLabel}: ${input.value.trim()}` : '')
                    .filter(Boolean);
                const notes = String(formData.get('description') || '').trim();
                formData.set('description', [...structuredSpecifications, notes].filter(Boolean).join('\n'));

                const response = await fetch(picker.dataset.componentStoreUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': createForm.querySelector('input[name="_token"]').value,
                    },
                    body: formData,
                });
                const result = await response.json();
                if (!response.ok) {
                    const validationMessage = Object.values(result.errors || {}).flat()[0];
                    throw new Error(validationMessage || result.message || 'The part could not be added.');
                }

                status.textContent = `${result.name} was added to the builder catalogue. You can add a marketplace link if needed.`;
                status.className = 'small text-success';
                createForm.reset();
                Object.keys(componentSpecValues).forEach((type) => delete componentSpecValues[type]);
                activeComponentSpecType = null;
                renderComponentSpecFields();
                createForm.querySelector('input[name="_token"]').value =
                    document.querySelector('meta[name="csrf-token"]')?.content || createForm.querySelector('input[name="_token"]').value;
                selectPart(result, false);
                marketplaceLinkPart = result;
                document.getElementById('component-marketplace-link-part-name').textContent = result.name;
                marketplaceLinkStatus.textContent = '';
                marketplaceLinkStatus.className = 'small';
                marketplaceLinkPanel.classList.remove('d-none');
                document.getElementById('component-search-form').classList.add('d-none');
                searchStatus.classList.add('d-none');
                searchResults.classList.add('d-none');
                document.querySelector('#component-picker .d-flex.justify-content-between.align-items-center.mt-3').classList.add('d-none');
                await searchParts();
            } catch (error) {
                status.textContent = error.message || 'The part could not be added. Try again.';
                status.className = 'small text-danger';
            } finally {
                submitButton.disabled = false;
            }
        });

        builds.addEventListener('click', (event) => {
            const button = event.target.closest('.choose-component');
            if (button) {
                activeRow = button.closest('.component-line');
                const type = activeRow.querySelector('.component-type').value;
                document.querySelectorAll('#component-spec-filters input').forEach((input) => {
                    input.value = '';
                });
                categoryFilter.value = type;
                updateComponentSpecFilters();
                document.getElementById('catalog-search').value = '';
                document.getElementById('catalog-price-min').value = '';
                document.getElementById('catalog-price-max').value = '';
                document.getElementById('catalog-supplier').value = 'all';
                pickerModal.show();
                searchParts();
                return;
            }

            const addComponent = event.target.closest('.add-component');
            if (addComponent) {
                const row = template.content.firstElementChild.cloneNode(true);
                const isLaptop = addComponent.closest('.pc-build').querySelector('.build-device-type').value === 'laptop';
                if (isLaptop) {
                    row.dataset.deviceComponent = 'shared';
                    row.querySelector('.component-type').value = 'peripheral';
                    row.querySelector('.component-category').textContent = 'Peripheral';
                }
                addComponent.closest('.pc-build').querySelector('.component-lines').appendChild(row);
                setNames();
                syncComponentSections();
                updateCompatibility();
                updateEstimate();
                return;
            }

            const removeBuild = event.target.closest('.remove-build');
            if (removeBuild && builds.querySelectorAll('.pc-build').length > 1) {
                removeBuild.closest('.pc-build').remove();
                setNames();
                updateCompatibility();
                updateEstimate();
                return;
            }

            const removeButton = event.target.closest('.remove-component');
            if (!removeButton) return;
            const build = removeButton.closest('.pc-build');
            const rows = rowsForBuild(build);
            if (rows.length === 1) {
                const row = rows[0];
                row.querySelector('.component-select').value = '';
                row.querySelector('.component-cost').value = '';
                row.querySelector('.component-price').value = '';
                row.querySelector('.component-price').setCustomValidity('');
                row.querySelector('.component-quantity').value = 1;
            } else {
                removeButton.closest('.component-line').remove();
            }
            setNames();
            syncComponentSections();
            updateCompatibility();
            updateEstimate();
        });

        searchForm.addEventListener('submit', (event) => {
            event.preventDefault();
            searchParts();
        });
        document.getElementById('component-search-previous').addEventListener('click', () => {
            if (currentPage > 1) searchParts(currentPage - 1);
        });
        document.getElementById('component-search-next').addEventListener('click', () => {
            if (currentPage < lastPage) searchParts(currentPage + 1);
        });

        document.getElementById('add-pc-build').addEventListener('click', () => {
            const build = builds.querySelector('.pc-build').cloneNode(true);
            build.querySelector('.build-device-type').value = 'pc';
            build.querySelector('.laptop-brand').value = '';
            build.querySelector('.laptop-model').value = '';
            build.querySelector('.laptop-specifications').value = '';
            build.querySelector('.build-template-select').value = '';
            updateBuildTemplateGuidance(build);
            build.querySelectorAll('.component-line').forEach((row) => {
                row.querySelector('.component-select').replaceChildren(new Option('Choose a component', ''));
                row.querySelector('.component-cost').value = '';
                row.querySelector('.component-price').value = '';
                row.querySelector('.component-price').setCustomValidity('');
                row.querySelector('.component-quantity').value = 1;
                row.querySelector('.component-status').textContent = 'Not selected';
                row.querySelector('.component-status').classList.remove('text-success');
                row.querySelector('.component-status').classList.add('text-body-secondary');
                row.querySelector('.component-selection').textContent = 'No component selected';
                row.querySelector('.component-specifications').textContent = '';
            });
            builds.appendChild(build);
            setNames();
            setDeviceMode(build);
            syncComponentSections();
            updateCompatibility();
            updateEstimate();
        });

        builds.addEventListener('change', (event) => {
            if (event.target.matches('.build-device-type')) {
                setDeviceMode(event.target.closest('.pc-build'));
                updateEstimate();
                return;
            }
            if (event.target.matches('.build-template-select')) {
                updateBuildTemplateGuidance(event.target.closest('.pc-build'));
                return;
            }

            if (event.target.matches('.component-select')) {
                const price = event.target.selectedOptions[0]?.dataset.price;
                const priceInput = event.target.closest('.component-line').querySelector('.component-price');
                priceInput.value = Number(price) > 0 ? Number(price).toFixed(2) : '';
                const cost = event.target.selectedOptions[0]?.dataset.cost;
                const costInput = event.target.closest('.component-line').querySelector('.component-cost');
                costInput.value = Number(cost) > 0 ? Number(cost).toFixed(2) : '';
                syncComponentSections();
                if (event.target.selectedOptions[0]?.dataset.type === 'motherboard') {
                    rowsForBuild(event.target.closest('.pc-build')).forEach((row) => {
                        const select = row.querySelector('.component-select');
                        if (select !== event.target && select.selectedOptions[0]?.dataset.type === 'motherboard') {
                            select.value = '';
                            row.querySelector('.component-cost').value = '';
                            row.querySelector('.component-price').value = '';
                        }
                    });
                }
                updateCompatibility();
            }
            updateEstimate();
        });
        builds.querySelectorAll('.pc-build').forEach(setDeviceMode);
        form.addEventListener('submit', (event) => {
            if (event.submitter?.hasAttribute('data-save-build-draft')) {
                setNames();
                return;
            }

            allRows().forEach((row) => {
                if (row.hidden || !row.querySelector('.component-select').value) row.remove();
            });
            for (const row of allRows()) {
                const option = row.querySelector('.component-select').selectedOptions[0];
                const priceInput = row.querySelector('.component-price');
                if (Number(option?.dataset.price || 0) <= 0 && priceInput.value === '') {
                    priceInput.setCustomValidity('Enter an RM quote price for this catalog item.');
                    priceInput.reportValidity();
                    event.preventDefault();
                    return;
                }
                priceInput.setCustomValidity('');
            }
            setNames();
        });
        builds.addEventListener('input', (event) => {
            if (event.target.matches('.component-price')) event.target.setCustomValidity('');
            if (event.target.matches('.component-cost')) event.target.setCustomValidity('');
            updateEstimate();
        });
        form.querySelectorAll('[name="customer_name"], [name="build_name"], [name="intended_use"]').forEach((input) => {
            input.addEventListener('input', updateEstimate);
        });
        form.querySelector('[name="discount_amount"]').addEventListener('input', updateEstimate);
        document.getElementById('copy-whatsapp-message').addEventListener('click', async () => {
            const messageField = document.getElementById('whatsapp-build-message');
            const status = document.getElementById('whatsapp-copy-status');
            try {
                await navigator.clipboard.writeText(messageField.value);
                status.className = 'small text-success mb-3';
                status.textContent = 'Message copied. Paste it into WhatsApp to send to your customer.';
            } catch {
                messageField.focus();
                messageField.select();
                if (typeof document.execCommand === 'function' && document.execCommand('copy')) {
                    status.className = 'small text-success mb-3';
                    status.textContent = 'Message copied. Paste it into WhatsApp to send to your customer.';
                } else {
                    status.className = 'small text-danger mb-3';
                    status.textContent = 'Could not copy automatically. Select and copy the message above.';
                }
            }
        });

        setNames();
        updateCompatibility();
        updateEstimate();
    })();
</script>
@endpush
@endsection
