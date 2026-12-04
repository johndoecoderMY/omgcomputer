@extends('layouts.guest')

@section('title', __('Client sign-off'))

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <span class="badge text-bg-light border mb-3">Quotation {{ $document->number }}</span>
                    <h1 class="h3">Client sign-off required</h1>
                    <p class="text-body-secondary">
                        By entering your name and confirming below, you approve this quotation for
                        {{ $document->customer_name }}. The name and time will be recorded with this approval.
                    </p>
                    <div class="border rounded p-3 mb-4">
                        <div class="small text-body-secondary">Quotation total</div>
                        <strong>RM {{ number_format((float) $document->total, 2) }}</strong>
                    </div>
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <form method="POST" action="{{ $responseUrl }}">
                        @csrf
                        <label class="form-label" for="signer-name">Authorized signatory name</label>
                        <input class="form-control mb-3" id="signer-name" name="signer_name" maxlength="180"
                            value="{{ old('signer_name') }}" autocomplete="name" required>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="acceptance_confirmed" value="1"
                                id="acceptance-confirmed" required>
                            <label class="form-check-label" for="acceptance-confirmed">
                                I am authorized to approve this quotation on behalf of the client.
                            </label>
                        </div>
                        <p class="small text-body-secondary">This records an online approval; it is not a certified digital-signature service.</p>
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <a class="btn btn-outline-secondary" href="{{ $declineUrl }}">Decline quotation</a>
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-pen me-2" aria-hidden="true"></i>Sign and accept
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
