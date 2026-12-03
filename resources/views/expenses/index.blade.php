@extends('layouts.app')

@section('title', $categoryLabel)

@section('content')
<div class="container-fluid py-3">
    <x-page-header eyebrow="Operating costs" :title="$categoryLabel">
        <x-slot:actions>
            <a class="btn btn-primary" href="{{ route('expenses.create', $category) }}">
                <i class="bi bi-plus me-2" aria-hidden="true"></i>Add {{ strtolower($categoryLabel) }} item
            </a>
        </x-slot:actions>
    </x-page-header>
    <p class="text-body-secondary">When you record a payment, choose the account it came from. The payment will appear in Company Funds and reduce that account's balance.</p>

    @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-sm-6">
            <div class="card h-100"><div class="card-body">
                <div class="small text-body-secondary">Due in the next 30 days</div>
                <div class="fs-4 fw-semibold">{{ $upcomingCount }}</div>
            </div></div>
        </div>
        <div class="col-sm-6">
            <div class="card h-100"><div class="card-body">
                <div class="small text-body-secondary">Overdue</div>
                <div class="fs-4 fw-semibold {{ $overdueCount ? 'text-danger' : '' }}">{{ $overdueCount }}</div>
            </div></div>
        </div>
    </div>

    <div class="card p-2">
        <div class="table-responsive">
            <table class="table table-hover align-top mb-0 table-bordered">
                <thead><tr><th>Item</th><th>Frequency</th><th>Next due</th><th>Amount</th><th>Status</th><th>Payments</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $expense->name }}</div>
                                @if ($expense->vendor)<div class="small text-body-secondary">{{ $expense->vendor }}</div>@endif
                                @if ($expense->notes)<div class="small text-body-secondary">{{ $expense->notes }}</div>@endif
                            </td>
                            <td>{{ \App\Models\BusinessExpense::FREQUENCIES[$expense->frequency] }}</td>
                            <td>{{ $expense->due_date?->format('M j, Y') ?? '—' }}</td>
                            <td>
                                <div>RM {{ number_format((float) $expense->amount, 2) }}</div>
                                @if ((float) $expense->cycle_paid_amount > 0)
                                    <div class="small text-body-secondary">RM {{ number_format((float) $expense->cycle_paid_amount, 2) }} paid</div>
                                @endif
                            </td>
                            <td>
                                <span @class([
                                    'badge',
                                    'text-bg-success' => $expense->payment_status === 'paid',
                                    'text-bg-danger' => $expense->payment_status === 'overdue',
                                    'text-bg-warning' => $expense->payment_status === 'partially paid',
                                    'text-bg-secondary' => $expense->payment_status === 'due',
                                ])>{{ ucfirst($expense->payment_status) }}</span>
                            </td>
                            <td>
                                <details class="expense-payment-details">
                                    <summary class="d-flex flex-wrap align-items-center gap-2">
                                        <span>{{ $expense->payments->count() }} payment(s)</span>
                                        @if ($expense->remaining_amount > 0)
                                            <span class="badge text-bg-primary">Record payment</span>
                                        @endif
                                    </summary>
                                    <div class="pt-2">
                                        @if ($expense->payments->isNotEmpty())
                                            <ul class="small mt-1 mb-3 ps-3">
                                                @foreach ($expense->payments as $payment)
                                                    <li>
                                                        {{ $payment->paid_at->format('M j, Y') }} · RM {{ number_format((float) $payment->amount, 2) }}
                                                        @if ($payment->financeTransaction?->account) · {{ $payment->financeTransaction->account->name }}@endif
                                                        @if ($payment->reference) · {{ $payment->reference }}@endif
                                                        @if ($payment->user) · {{ $payment->user->name }}@endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        @if ($expense->remaining_amount > 0)
                                            @if ($activeAccounts->isNotEmpty())
                                                <form method="POST" action="{{ route('expenses.payments.store', [$category, $expense]) }}">
                                                    @csrf
                                                    <div class="row g-2">
                                                        <div class="col-sm-6">
                                                            <label class="form-label small mb-1" for="payment-amount-{{ $expense->id }}">Amount due</label>
                                                            <input class="form-control form-control-sm" id="payment-amount-{{ $expense->id }}" name="amount"
                                                                type="number" min="0.01" max="{{ number_format($expense->remaining_amount, 2, '.', '') }}" step="0.01"
                                                                value="{{ number_format($expense->remaining_amount, 2, '.', '') }}" required>
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <label class="form-label small mb-1" for="payment-date-{{ $expense->id }}">Payment date</label>
                                                            <input class="form-control form-control-sm" id="payment-date-{{ $expense->id }}" name="paid_at"
                                                                type="date" value="{{ now()->toDateString() }}" required>
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label small mb-1" for="payment-account-{{ $expense->id }}">Paid from</label>
                                                            <select class="form-select form-select-sm" id="payment-account-{{ $expense->id }}" name="account_id" required>
                                                                @foreach ($activeAccounts as $account)
                                                                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label small mb-1" for="payment-reference-{{ $expense->id }}">Reference <span class="text-body-secondary">(optional)</span></label>
                                                            <input class="form-control form-control-sm" id="payment-reference-{{ $expense->id }}" name="reference" maxlength="255">
                                                        </div>
                                                        <div class="col-12">
                                                            <button class="btn btn-sm btn-primary" type="submit">Record payment</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            @else
                                                <div class="small text-body-secondary mt-2">Add an active Finance account before recording a payment.</div>
                                            @endif
                                        @endif
                                    </div>
                                </details>
                            </td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('expenses.edit', [$category, $expense]) }}">Edit</a>
                                <form class="d-inline" method="POST" action="{{ route('expenses.destroy', [$category, $expense]) }}"
                                    onsubmit="return confirm('Delete this item and its payment history?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-body-secondary py-4">No {{ strtolower($categoryLabel) }} items yet. Add an item to track its due date and payments.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
