@extends('layouts.app')

@section('title', 'Tickets')

@section('content')
<style>
    .ticket-filter-fab {
        display: none;
    }

    @media (max-width: 767.98px) {
        .ticket-list-card {
            padding-bottom: 5rem !important;
        }

        .ticket-table-responsive table {
            border-collapse: separate;
            border-spacing: 0;
        }

        .ticket-table-responsive thead {
            display: none;
        }

        .ticket-table-responsive tbody {
            display: grid;
            gap: .75rem;
        }

        .ticket-table-responsive tbody tr {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: start;
            border: 1px solid var(--bs-border-color);
            border-radius: .75rem;
            background: var(--bs-body-bg);
            overflow: hidden;
        }

        .ticket-table-responsive tbody td {
            min-width: 0;
            padding: .75rem;
            border: 0;
            background: transparent;
        }

        .ticket-table-responsive tbody .ticket-primary-column {
            grid-column: 1;
            grid-row: 1;
        }

        .ticket-table-responsive tbody .ticket-status-column {
            grid-column: 2;
            grid-row: 1;
            padding-left: 0;
            text-align: right;
            white-space: nowrap;
        }

        .ticket-table-responsive tbody .ticket-mobile-details-column {
            grid-column: 1 / -1;
            padding-top: 0;
        }

        .ticket-mobile-details summary {
            display: flex;
            min-height: 44px;
            align-items: center;
            color: var(--bs-primary);
            cursor: pointer;
            font-weight: 600;
        }

        .ticket-mobile-details dd {
            overflow-wrap: anywhere;
        }

        .ticket-filter-fab {
            bottom: calc(1rem + env(safe-area-inset-bottom));
            min-height: 48px;
        }
    }

    @media (max-width: 991.98px) {
        .ticket-filter-fab {
            position: fixed;
            right: 1rem;
            bottom: 1rem;
            z-index: 1030;
            display: inline-flex;
            align-items: center;
            box-shadow: 0 .5rem 1.25rem rgba(23, 32, 51, .28);
        }
    }
</style>
<div class="container-fluid py-3">
    <x-page-header eyebrow="Support desk" title="Tickets">
        @unless (auth()->user()->hasRole('customer'))
            <x-slot:actions>
                <a class="btn btn-primary" href="{{ route('tickets.create') }}">
                    <span class="bi bi-plus me-2"></span>New ticket
                </a>
            </x-slot:actions>
        @endunless
    </x-page-header>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <div class="card p-2 ticket-list-card">
        <div class="d-flex justify-content-end mb-2">
            <button class="ticket-filter-toolbar-button btn btn-outline-primary d-none d-lg-inline-flex" type="button" data-bs-toggle="modal" data-bs-target="#ticket-filters-modal">
                <span class="bi bi-filter me-2" aria-hidden="true"></span>Filters
                @if (request()->filled('status') || request()->filled('assigned'))
                    <span class="badge text-bg-primary ms-1">{{ (int) request()->filled('status') + (int) request()->filled('assigned') }}</span>
                @endif
            </button>
        </div>
        <div class="table-responsive ticket-table-responsive">
            <table class="table table-hover align-middle mb-0 table-bordered" data-datatable
                data-source="{{ route('tickets.datatable', request()->only(['status', 'assigned'])) }}"
                data-columns="{{ json_encode([
                    ['data' => 'ticket', 'name' => 'ticket_number', 'orderable' => true, 'searchable' => true, 'className' => 'ticket-primary-column'],
                    ['data' => 'customer_name', 'name' => 'customer_name', 'orderable' => false, 'searchable' => true, 'className' => 'd-none d-md-table-cell'],
                    ['data' => 'device', 'name' => 'device', 'orderable' => false, 'searchable' => true, 'className' => 'd-none d-md-table-cell'],
                    ['data' => 'project_name', 'name' => 'project_name', 'orderable' => false, 'searchable' => true, 'className' => 'd-none d-md-table-cell'],
                    ['data' => 'status_label', 'name' => 'status', 'orderable' => true, 'searchable' => false, 'className' => 'ticket-status-column'],
                    ['data' => 'priority_label', 'name' => 'priority', 'orderable' => true, 'searchable' => false, 'className' => 'd-none d-md-table-cell'],
                    ['data' => 'assignee_name', 'name' => 'assignee_name', 'orderable' => false, 'searchable' => true, 'className' => 'd-none d-md-table-cell'],
                    ['data' => 'due_date', 'name' => 'due_at', 'orderable' => true, 'searchable' => false, 'className' => 'd-none d-md-table-cell'],
                    ['data' => 'mobile_details', 'orderable' => false, 'searchable' => false, 'className' => 'ticket-mobile-details-column d-md-none'],
                    ['data' => 'actions', 'orderable' => false, 'searchable' => false, 'className' => 'd-none d-md-table-cell'],
                ]) }}">
                <thead>
                    <tr>
                        <th>Ticket</th><th>Customer</th><th>Device</th><th>Project</th>
                        <th>Status</th><th>Priority</th><th>Assigned to</th><th>Due</th><th></th><th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    <button class="ticket-filter-fab btn btn-primary rounded-pill px-4 py-3" type="button" data-bs-toggle="modal" data-bs-target="#ticket-filters-modal">
        <span class="bi bi-filter me-2" aria-hidden="true"></span>Filters
        @if (request()->filled('status') || request()->filled('assigned'))
            <span class="badge text-bg-light text-primary ms-1">{{ (int) request()->filled('status') + (int) request()->filled('assigned') }}</span>
        @endif
    </button>
    <div class="modal fade" id="ticket-filters-modal" tabindex="-1" aria-labelledby="ticket-filters-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="GET" action="{{ route('tickets.index') }}">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ticket-filters-title">Filter tickets</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="ticket-filter-status">Ticket status</label>
                        <select class="form-select" id="ticket-filter-status" name="status">
                            <option value="">All statuses</option>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @unless (auth()->user()->hasRole('customer'))
                        <div>
                            <label class="form-label" for="ticket-filter-assigned">Assignment</label>
                            <select class="form-select" id="ticket-filter-assigned" name="assigned">
                                <option value="">All tickets</option>
                                <option value="unassigned" @selected(request('assigned') === 'unassigned')>Unassigned</option>
                                <option value="mine" @selected(request('assigned') === 'mine')>Assigned to me</option>
                            </select>
                        </div>
                    @endunless
                </div>
                <div class="modal-footer">
                    <a class="btn btn-outline-secondary" href="{{ route('tickets.index') }}">Reset</a>
                    <button class="btn btn-primary" type="submit">Apply filters</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
