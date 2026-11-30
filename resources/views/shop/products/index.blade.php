@extends('layouts.app')

@section('title', 'Shop products')

@section('content')
<div class="container-fluid py-3">
    <x-page-header eyebrow="E-commerce" title="Products" description="Manage products, stock, and storefront visibility from one catalogue.">
        <x-slot name="actions">
            <div class="btn-group" role="group" aria-label="Product layout">
                <a class="btn btn-outline-secondary {{ $view === 'list' ? 'active' : '' }}" href="{{ route('shop.products.index', [...request()->query(), 'view' => 'list']) }}" @if ($view === 'list') aria-current="page" @endif>
                    <i class="bi bi-list me-1" aria-hidden="true"></i>List
                </a>
                <a class="btn btn-outline-secondary {{ $view === 'grid' ? 'active' : '' }}" href="{{ route('shop.products.index', [...request()->query(), 'view' => 'grid']) }}" @if ($view === 'grid') aria-current="page" @endif>
                    <i class="bi bi-grid me-1" aria-hidden="true"></i>Grid
                </a>
            </div>
            <a class="btn btn-outline-primary" href="{{ route('shop.custom-pc-builder') }}"><i class="bi bi-pc-display-horizontal me-2"></i>Custom PC builder</a>
            <a class="btn btn-primary" href="{{ route('shop.products.create') }}"><i class="bi bi-plus me-2"></i>Add product</a>
        </x-slot>
    </x-page-header>

    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    @if ($view === 'list')
    <div class="card">
        <div class="card-body border-bottom">
            <div class="row g-2 align-items-center justify-content-between">
                <div class="col-sm-auto">
                    <h2 class="h6 mb-0">{{ number_format($productCount) }} products in inventory</h2>
                    <p class="small text-body-secondary mb-0">Search and filter inventory, including products hidden from the shop.</p>
                </div>
                <div class="col-sm-auto d-flex flex-wrap align-items-center gap-2">
                    <label class="visually-hidden" for="shop-product-type-filter">Filter by category</label>
                    <select class="form-select form-select-sm" id="shop-product-type-filter" style="width: auto">
                        <option value="">All categories</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <label class="visually-hidden" for="shop-product-sale-filter">Filter by storefront visibility</label>
                    <select class="form-select form-select-sm" id="shop-product-sale-filter" style="width: auto">
                        <option value="">All products</option>
                        <option value="yes" @selected($filters['sale'] === 'yes')>Listed for sale</option>
                        <option value="no" @selected($filters['sale'] === 'no')>Hidden from shop</option>
                    </select>
                    <label class="visually-hidden" for="shop-products-search">Search products</label>
                    <input class="form-control form-control-sm" id="shop-products-search" type="search" value="{{ $filters['search'] }}" placeholder="Search products…" style="max-width: 18rem" data-datatable-search="#shop-products-table">
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="shop-products-table" data-datatable
                data-source="{{ route('shop.products.datatable') }}"
                data-datatable-filters="{{ json_encode([
                    ['name' => 'type', 'selector' => '#shop-product-type-filter'],
                    ['name' => 'sale', 'selector' => '#shop-product-sale-filter'],
                ]) }}"
                data-columns="{{ json_encode([
                    ['data' => 'product', 'name' => 'name'],
                    ['data' => 'category', 'name' => 'type'],
                    ['data' => 'stock_quantity', 'name' => 'stock_quantity'],
                    ['data' => 'selling_price', 'name' => 'selling_price'],
                    ['data' => 'sale_status', 'name' => 'is_for_sale'],
                    ['data' => 'actions', 'orderable' => false, 'searchable' => false],
                ]) }}">
                <thead>
                    <tr><th>Product</th><th>Category</th><th>Stock</th><th>Price</th><th>Storefront</th><th>Actions</th></tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    @else
        <form class="card mb-3" method="GET" action="{{ route('shop.products.index') }}">
            <input type="hidden" name="view" value="grid">
            <div class="card-body">
                <div class="row g-2 align-items-center">
                    <div class="col-lg">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <label class="visually-hidden" for="shop-grid-search">Search products</label>
                            <input class="form-control form-control-sm" id="shop-grid-search" name="search" value="{{ $filters['search'] }}" type="search" placeholder="Search products…" style="min-width: min(100%, 18rem)">
                            <label class="visually-hidden" for="shop-grid-type">Product category</label>
                            <select class="form-select form-select-sm" id="shop-grid-type" name="type" style="width: auto">
                                <option value="">All categories</option>
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <label class="visually-hidden" for="shop-grid-sale">Storefront visibility</label>
                            <select class="form-select form-select-sm" id="shop-grid-sale" name="sale" style="width: auto">
                                <option value="">All storefront states</option>
                                <option value="yes" @selected($filters['sale'] === 'yes')>Listed for sale</option>
                                <option value="no" @selected($filters['sale'] === 'no')>Hidden from shop</option>
                            </select>
                            <button class="btn btn-sm btn-primary" type="submit">Filter</button>
                            @if ($filters['search'] !== '' || $filters['type'] !== '' || $filters['sale'] !== '')
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('shop.products.index', ['view' => 'grid']) }}">Clear</a>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-auto">
                        <div class="d-flex align-items-center justify-content-lg-end gap-2">
                            <label class="small text-body-secondary text-nowrap" for="shop-grid-sort">Sort by</label>
                            <select class="form-select form-select-sm" id="shop-grid-sort" name="sort" onchange="this.form.submit()" aria-label="Sort products">
                                <option value="name" @selected($filters['sort'] === 'name')>Name</option>
                                <option value="newest" @selected($filters['sort'] === 'newest')>Newest</option>
                                <option value="price-low" @selected($filters['sort'] === 'price-low')>Price: low to high</option>
                                <option value="price-high" @selected($filters['sort'] === 'price-high')>Price: high to low</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div class="card mb-3">
            <div class="card-body py-3">
                <div class="row flex-between-center g-2">
                    <div class="col-sm-auto">
                        <h2 class="h6 mb-0">Showing {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} of {{ number_format($productCount) }} products</h2>
                    </div>
                    <div class="col-sm-auto small text-body-secondary">Inventory and storefront products</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="row g-3">
                    @forelse ($products as $product)
                        <div class="col-12 col-sm-6 col-xl-4 col-xxl-3">
                            <article class="border rounded-2 h-100 d-flex flex-column justify-content-between pb-3">
                                <div class="overflow-hidden">
                                    <a class="d-flex align-items-center justify-content-center rounded-top bg-body-tertiary text-primary text-decoration-none" href="{{ route('shop.products.show', $product) }}" aria-label="View {{ $product->name }}" style="height: 12rem">
                                        @if (filled($product->images[0] ?? null))
                                            <img class="w-100 h-100 object-fit-cover" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->images[0]) }}" alt="{{ $product->name }}" loading="lazy">
                                        @else
                                            <i class="bi bi-box2 bi-3x" aria-hidden="true"></i>
                                        @endif
                                    </a>
                                    <div class="p-3">
                                        <div class="d-flex justify-content-between gap-2">
                                            <p class="small text-body-secondary mb-1">{{ $types[$product->type] ?? $product->type }}</p>
                                            <span class="badge text-bg-{{ $product->is_for_sale ? 'success' : 'secondary' }}">{{ $product->is_for_sale ? 'Listed' : 'Hidden' }}</span>
                                        </div>
                                        <h2 class="h5"><a class="text-body text-decoration-none" href="{{ route('shop.products.show', $product) }}">{{ $product->name }}</a></h2>
                                        <p class="small text-body-secondary mb-3">{{ $product->sku ?: 'No SKU' }}</p>
                                        <h3 class="h5 text-primary mb-3">RM {{ number_format((float) $product->selling_price, 2) }}</h3>
                                        <p class="small mb-1">Stock: <strong class="text-{{ $product->stock_quantity > 0 ? 'success' : 'danger' }}">{{ $product->stock_quantity }} available</strong></p>
                                        <p class="small text-body-secondary mb-0">{{ \Illuminate\Support\Str::limit($product->description ?: 'Available for purchase.', 120) }}</p>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center px-3">
                                    <a class="btn btn-sm btn-falcon-default" href="{{ route('shop.products.show', $product) }}">Details</a>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-falcon-default" type="button" data-bs-toggle="modal" data-bs-target="#shop-stock-modal"
                                            data-stock-action="{{ route('shop.products.stock', $product) }}"
                                            data-stock-name="{{ $product->name }}"
                                            data-stock-current="{{ $product->stock_quantity }}"
                                            title="Adjust quantity" aria-label="Adjust stock for {{ $product->name }}">
                                            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                                        </button>
                                        <a class="btn btn-sm btn-falcon-default" href="{{ route('shop.products.edit', $product) }}" aria-label="Edit {{ $product->name }}"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="bi bi-box2 text-body-secondary bi-2x mb-3" aria-hidden="true"></i>
                                <h2 class="h5">No matching products</h2>
                                <p class="text-body-secondary mb-0">Try changing your search or filters.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
            @if ($products->hasPages())
                <div class="card-footer bg-body-tertiary d-flex justify-content-center py-3">
                    {{ $products->links('shop.partials.pagination') }}
                </div>
            @endif
        </div>
    @endif
</div>
@include('shop.products._stock-modal', ['stockView' => $view])
@endsection
