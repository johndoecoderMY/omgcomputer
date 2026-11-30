@extends('layouts.app')

@section('title', 'Shop orders')

@section('content')
<div class="container-fluid py-3">
    <x-page-header eyebrow="E-commerce" title="Shop orders" description="Review payment, fulfillment status, and update orders in one place.">
        <x-slot name="actions">
            <a class="btn btn-outline-primary" href="{{ route('shop.products.index') }}"><i class="bi bi-box me-2"></i>Products</a>
        </x-slot>
    </x-page-header>
    <div class="card">
        <div class="card-body border-bottom">
            <div class="row g-2 align-items-center justify-content-between">
                <div class="col-sm-auto">
                    <h2 class="h6 mb-0">Orders and fulfillment</h2>
                    <p class="small text-body-secondary mb-0">Only paid orders can move to processing or completed.</p>
                </div>
                <div class="col-sm-auto d-flex flex-wrap gap-2">
                    <label class="visually-hidden" for="shop-order-status-filter">Filter by order status</label>
                    <select class="form-select form-select-sm" id="shop-order-status-filter" style="width: auto">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <label class="visually-hidden" for="shop-payment-status-filter">Filter by payment status</label>
                    <select class="form-select form-select-sm" id="shop-payment-status-filter" style="width: auto">
                        <option value="">All payment states</option>
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="failed">Failed</option>
                    </select>
                    <label class="visually-hidden" for="shop-orders-search">Search orders</label>
                    <input class="form-control form-control-sm" id="shop-orders-search" type="search" placeholder="Search orders…" style="max-width: 18rem" data-datatable-search="#shop-orders-table">
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="shop-orders-table" data-datatable
                data-source="{{ route('shop.orders.datatable') }}"
                data-datatable-filters="{{ json_encode([
                    ['name' => 'status', 'selector' => '#shop-order-status-filter'],
                    ['name' => 'payment_status', 'selector' => '#shop-payment-status-filter'],
                ]) }}"
                data-columns="{{ json_encode([
                    ['data' => 'order', 'name' => 'order_number'],
                    ['data' => 'customer', 'name' => 'customer_name'],
                    ['data' => 'total', 'name' => 'total'],
                    ['data' => 'payment_label', 'name' => 'payment_status'],
                    ['data' => 'status_label', 'name' => 'status'],
                    ['data' => 'actions', 'orderable' => false, 'searchable' => false],
                ]) }}">
                <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Order status</th><th>Update status</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection
