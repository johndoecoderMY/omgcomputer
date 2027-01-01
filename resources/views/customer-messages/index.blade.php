@extends('layouts.app')

@section('title', 'Copywriting')

@section('content')
<div class="container-fluid py-3">
    <x-page-header eyebrow="OMG Computer" title="Copywriting" description="Reusable wording for clear, considerate customer updates."><x-slot name="actions"><a class="btn btn-primary" href="{{ route('customer-messages.create') }}"><span class="bi bi-plus me-2"></span>New template</a></x-slot></x-page-header>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @php($activeCopywritingFilters = (int) request()->filled('stage') + (int) request()->filled('language'))
    <div class="card p-2">
        <div class="d-flex justify-content-end mb-2">
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#copywriting-filters-modal">
                <span class="bi bi-filter me-2" aria-hidden="true"></span>Filters
                @if ($activeCopywritingFilters > 0)
                    <span class="badge text-bg-primary ms-1">{{ $activeCopywritingFilters }}</span>
                @endif
            </button>
        </div>
        <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-bordered" data-datatable
            data-source="{{ route('customer-messages.datatable', request()->only('stage', 'language')) }}"
            data-columns="{{ json_encode([
                ['data' => 'template', 'name' => 'name'],
                ['data' => 'language_label', 'name' => 'language'],
                ['data' => 'stage_label', 'name' => 'stage'],
                ['data' => 'channel_label', 'name' => 'channel'],
                ['data' => 'status_label', 'name' => 'is_active'],
                ['data' => 'actions', 'orderable' => false, 'searchable' => false],
            ]) }}">
            <thead><tr><th>Template</th><th>Language</th><th>Customer moment</th><th>Channel</th><th>Status</th><th></th></tr></thead>
            <tbody></tbody>
        </table>
        </div>
    </div>
    <div class="modal fade" id="copywriting-filters-modal" tabindex="-1" aria-labelledby="copywriting-filters-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="GET" action="{{ route('customer-messages.index') }}">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="copywriting-filters-title">Filter copywriting templates</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="copywriting-filter-stage">Customer moment</label>
                        <select class="form-select" id="copywriting-filter-stage" name="stage">
                            <option value="">All customer moments</option>
                            @foreach ($stages as $value => $label)
                                <option value="{{ $value }}" @selected(request('stage') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="copywriting-filter-language">Language</label>
                        <select class="form-select" id="copywriting-filter-language" name="language">
                            <option value="">All languages</option>
                            @foreach ($languages as $value => $label)
                                <option value="{{ $value }}" @selected(request('language') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <a class="btn btn-outline-secondary" href="{{ route('customer-messages.index') }}">Reset</a>
                    <button class="btn btn-primary" type="submit">Apply filters</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection