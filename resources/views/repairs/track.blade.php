@extends('layouts.guest')

@section('title', __('Track a Repair'))
@section('meta_description', __('Check repair progress with your OMG Computer service number and get help with your repair.'))

@section('content')
@php
    $repairSteps = [
        [
            'image' => 'assets/img/omg/hero-technician.jpg',
            'title' => __('Drop-off & check-in'),
            'caption' => __('We log the issue, confirm the device details, and assign your repair service number.'),
        ],
        [
            'image' => 'assets/img/omg/repair-board-work.jpg',
            'title' => __('Diagnosis & repair'),
            'caption' => __('Our technician inspects the hardware, software, and parts needed to get it working again.'),
        ],
        [
            'image' => 'assets/img/omg/repair-pc-components.jpg',
            'title' => __('Testing & collection'),
            'caption' => __('We test the final repair, explain the outcome, and let you know when it is ready.'),
        ],
    ];
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendors/glightbox/glightbox.min.css') }}">
@endpush

<style>
    .track-repair-page {
        background:
            radial-gradient(circle at top left, rgba(var(--falcon-primary-rgb), 0.1), transparent 34%),
            linear-gradient(180deg, var(--falcon-body-bg) 0%, var(--falcon-tertiary-bg) 100%);
        color: var(--falcon-body-color);
    }

    .track-repair-hero {
        background-color: var(--falcon-card-bg, var(--falcon-body-bg));
        background-image: linear-gradient(135deg, rgba(var(--falcon-primary-rgb), 0.1), rgba(var(--falcon-secondary-rgb), 0.08));
        border: 1px solid var(--falcon-border-color);
        overflow: hidden;
    }

    .track-repair-hero img {
        height: 100%;
        min-height: 320px;
        object-fit: cover;
    }

    .track-repair-form {
        background: var(--falcon-emphasis-bg, var(--falcon-body-bg));
        border: 1px solid var(--falcon-border-color);
        border-radius: 1.1rem;
        padding: 1.1rem;
    }

    .track-repair-form .form-control {
        border-radius: 0.9rem;
        min-height: 52px;
        border-color: var(--falcon-border-color);
    }

    .track-repair-form .form-control::placeholder {
        color: var(--falcon-gray-700);
        opacity: 1;
    }

    .track-repair-form .form-control:focus {
        border-color: var(--falcon-primary);
        box-shadow: var(--falcon-box-shadow-inset), 0 0 0 0.25rem rgba(var(--falcon-primary-rgb), 0.18);
    }

    .track-repair-form .btn-primary {
        min-height: 52px;
        border-radius: 0.9rem;
        box-shadow: 0 10px 22px rgba(var(--falcon-primary-rgb), 0.22);
    }

    .track-repair-kicker {
        background: rgba(var(--falcon-primary-rgb), 0.08);
        border: 1px solid rgba(var(--falcon-primary-rgb), 0.18);
    }

    .repair-steps-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1.25rem;
    }

    .repair-step-card {
        border: 1px solid var(--falcon-border-color);
        border-radius: 1.4rem;
        overflow: hidden;
        background: var(--falcon-emphasis-bg, var(--falcon-body-bg));
        box-shadow: var(--falcon-box-shadow);
    }

    .repair-step-card img {
        width: 100%;
        height: 220px;
        object-fit: cover;
        display: block;
    }

    .repair-step-body {
        padding: 1.25rem 1.2rem 1.35rem;
    }

    .repair-step-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2rem;
        height: 2rem;
        border-radius: 999px;
        background: rgba(var(--falcon-primary-rgb), 0.12);
        color: var(--falcon-primary);
        font-weight: 700;
        font-size: 0.8rem;
        margin-bottom: 0.6rem;
    }

    .repair-step-card h3 {
        font-size: 1.15rem;
        margin-bottom: 0.55rem;
        color: var(--falcon-gray-1000, #172033);
    }

    .repair-step-card p {
        margin-bottom: 0;
        color: var(--falcon-gray-700, #58657a);
        line-height: 1.6;
    }

    .repair-status-panel {
        border: 1px solid var(--falcon-border-color);
        border-radius: 1.25rem;
        background-color: var(--falcon-emphasis-bg, var(--falcon-body-bg));
        background-image: linear-gradient(180deg, rgba(var(--falcon-primary-rgb), 0.05), rgba(var(--falcon-secondary-rgb), 0.04));
        box-shadow: var(--falcon-box-shadow);
    }

    .repair-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.6rem 0.9rem;
        border-radius: 999px;
        font-weight: 700;
        background: rgba(var(--falcon-success-rgb), 0.14);
        color: var(--falcon-success-text-emphasis);
    }

    .repair-status-badge::before {
        content: "";
        width: 0.55rem;
        height: 0.55rem;
        border-radius: 999px;
        background: currentColor;
        box-shadow: 0 0 0 6px rgba(34, 197, 94, 0.14);
    }

    .repair-timeline li {
        position: relative;
        padding-left: 2.2rem;
    }

    .repair-timeline li::before {
        content: "";
        position: absolute;
        left: 0.35rem;
        top: 0.2rem;
        width: 0.7rem;
        height: 0.7rem;
        border-radius: 50%;
        background: var(--falcon-primary, #ff4b0b);
        box-shadow: 0 0 0 6px rgba(var(--falcon-primary-rgb), 0.12);
    }

    .repair-timeline li + li {
        margin-top: 1.25rem;
    }

    .repair-timeline li:not(:last-child)::after {
        content: "";
        position: absolute;
        left: 0.65rem;
        top: 1rem;
        bottom: -1.15rem;
        width: 2px;
        background: var(--falcon-border-color);
    }

    .public-repair-step-photo {
        display: block;
        width: 100%;
        height: clamp(14rem, 55vw, 28rem);
        object-fit: contain;
        background: var(--falcon-tertiary-bg);
    }

    .public-repair-step-photo-link {
        display: block;
        cursor: zoom-in;
    }

    .public-repair-step-caption {
        overflow-wrap: anywhere;
    }

    @media (max-width: 991.98px) {
        .repair-steps-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<section class="track-repair-page py-4 py-lg-6 min-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10">
                <div class="track-repair-hero card border-0 shadow-sm mb-4">
                    <div class="row g-0 align-items-center">
                        <div class="col-lg-7">
                            <div class="p-4 p-md-5">
                                <span class="track-repair-kicker d-inline-flex align-items-center px-3 py-2 rounded-pill text-primary fw-bold text-uppercase fs-10 mb-3">
                                    <span class="bi bi-search me-2" aria-hidden="true"></span>{{ __('Guest repair tracking') }}
                                </span>
                                <h1 class="h2 fw-bold text-1000 mb-3">{{ __('Track your repair') }}</h1>
                                <p class="text-700 mb-4">{{ __('Enter the service number provided by the shop to check repair progress and get a quick update on your device.') }}</p>

                                @if ($errors->has('ticket_number'))
                                    <div class="alert alert-danger mb-3" role="alert">
                                        @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                                    </div>
                                @endif

                                <form class="track-repair-form row g-2 align-items-center mb-0" method="POST" action="{{ route('repairs.track') }}" aria-label="{{ __('Repair tracking lookup') }}">
                                    @csrf
                                    <div class="col-md-7">
                                        <label class="form-label fw-semibold mb-1" for="service-number">{{ __('Service number') }}</label>
                                        <input class="form-control" id="service-number" name="ticket_number" type="text"
                                            value="{{ old('ticket_number', $ticketNumber ?? '') }}" autocomplete="off" required>
                                    </div>
                                    <div class="col-md-5">
                                        <button class="btn btn-primary w-100 text-nowrap" type="submit">{{ __('Track repair') }}</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <img src="{{ asset('assets/img/omg/repair-board-work.jpg') }}" alt="{{ __('Technician repairing a computer motherboard') }}" width="900" height="700" loading="eager" decoding="async">
                        </div>
                    </div>
                </div>

                <div class="repair-steps-grid mb-5">
                    @foreach ($repairSteps as $repairStep)
                        <article class="repair-step-card">
                            <img src="{{ asset($repairStep['image']) }}" alt="{{ $repairStep['title'] }}" width="900" height="620" loading="lazy" decoding="async">
                            <div class="repair-step-body">
                                <span class="repair-step-number">{{ $loop->iteration }}</span>
                                <h3>{{ $repairStep['title'] }}</h3>
                                <p>{{ $repairStep['caption'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if (isset($trackingTicket))
                    <div class="repair-status-panel p-3 p-md-4 p-lg-5">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                            <div>
                                <div class="small text-body-secondary mb-1">{{ __('Repair service number') }}</div>
                                <h2 class="h3 mb-0">{{ $trackingTicket->ticket_number }}</h2>
                            </div>
                            <span class="repair-status-badge">
                                {{ __( \App\Models\RepairTicket::STATUSES[$trackingTicket->status] ?? ucfirst(str_replace('_', ' ', $trackingTicket->status))) }}
                            </span>
                        </div>

                        <h3 class="h5 mb-3">{{ __('Repair timeline') }}</h3>
                        <ol class="repair-timeline list-unstyled mb-0">
                            @forelse ($trackingTicket->updates as $update)
                                <li class="repair-timeline-entry">
                                    <article class="card border-0 shadow-sm">
                                        <div class="card-body p-3 p-md-4">
                                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                                <div>
                                                    <span class="badge text-bg-light border text-dark">
                                                        {{ __( \App\Models\RepairTicket::STATUSES[$update->status] ?? ucfirst(str_replace('_', ' ', $update->status))) }}
                                                    </span>
                                                    <h4 class="h6 mt-2 mb-0">{{ $update->title }}</h4>
                                                </div>
                                                <time class="small text-body-secondary" datetime="{{ $update->created_at->toIso8601String() }}">
                                                    {{ $update->created_at->format('M j, Y g:i A') }}
                                                </time>
                                            </div>
                                            @if ($update->customer_details)
                                                <p class="text-pre-line mb-0">{{ $update->customer_details }}</p>
                                            @endif

                                            @if ($update->attachments->isNotEmpty())
                                                <div id="public-repair-step-photos-{{ $update->id }}"
                                                    class="carousel slide mt-3" data-bs-touch="true" data-bs-interval="false">
                                                    <div class="carousel-inner rounded border bg-body-tertiary">
                                                        @foreach ($update->attachments->sortBy('id')->values() as $attachment)
                                                            @php
                                                                $photoCaption = $attachment->caption ?: __('Repair step photo :number', ['number' => $loop->iteration]);
                                                                $photoUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                                                                    'repairs.track.photo',
                                                                    now()->addDays(7),
                                                                    ['attachment' => $attachment],
                                                                );
                                                            @endphp
                                                            <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                                                                <a class="attachment-lightbox public-repair-step-photo-link"
                                                                    href="{{ $photoUrl }}"
                                                                    data-type="image"
                                                                    data-gallery="public-repair-step-{{ $update->id }}"
                                                                    data-description="{{ $photoCaption }}">
                                                                    <img class="public-repair-step-photo"
                                                                        src="{{ $photoUrl }}"
                                                                        alt="{{ $photoCaption }}"
                                                                        loading="lazy">
                                                                </a>
                                                                <div class="public-repair-step-caption text-center p-2 small">
                                                                    {{ $photoCaption }}
                                                                    @if ($update->attachments->count() > 1)
                                                                        <span class="d-block text-body-secondary">{{ __('Photo :current of :total', ['current' => $loop->iteration, 'total' => $loop->count]) }}</span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    @if ($update->attachments->count() > 1)
                                                        <button class="carousel-control-prev" type="button"
                                                            data-bs-target="#public-repair-step-photos-{{ $update->id }}"
                                                            data-bs-slide="prev" aria-label="{{ __('Previous photo') }}">
                                                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                                            <span class="visually-hidden">{{ __('Previous photo') }}</span>
                                                        </button>
                                                        <button class="carousel-control-next" type="button"
                                                            data-bs-target="#public-repair-step-photos-{{ $update->id }}"
                                                            data-bs-slide="next" aria-label="{{ __('Next photo') }}">
                                                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                                            <span class="visually-hidden">{{ __('Next photo') }}</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </article>
                                </li>
                            @empty
                                <li>
                                    <article class="card border-0 shadow-sm">
                                        <div class="card-body p-3 p-md-4">
                                            <div class="fw-semibold">{{ __('Device received') }}</div>
                                            <div class="small text-body-secondary">{{ __('Your repair has been received. We’ll add timeline updates as work progresses.') }}</div>
                                        </div>
                                    </article>
                                </li>
                            @endforelse
                        </ol>
                    </div>

                    <section class="card border-0 shadow-sm mt-4" aria-labelledby="repair-billing-title">
                        <div class="card-header bg-body d-flex justify-content-between align-items-center gap-2">
                            <h3 class="h5 mb-0" id="repair-billing-title">{{ __('Billing details') }}</h3>
                            @if ($billingVerified)
                                <span class="badge text-bg-success">{{ __('Verified') }}</span>
                            @endif
                        </div>
                        <div class="card-body">
                            @if ($billingVerified)
                                @if (session('billing_verified'))
                                    <div class="alert alert-success" role="status">{{ __('Your billing details are verified for this session.') }}</div>
                                @endif
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead>
                                            <tr><th>{{ __('Document') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Total / balance') }}</th></tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($billingDocuments as $billingDocument)
                                                <tr>
                                                    <td>
                                                        <span class="fw-semibold d-block">{{ $billingDocument->number }}</span>
                                                        <small class="text-body-secondary">{{ __(ucfirst($billingDocument->type)) }}</small>
                                                    </td>
                                                    <td>{{ __(str_replace('_', ' ', ucfirst($billingDocument->status))) }}</td>
                                                    <td class="text-end">
                                                        <span class="d-block">{{ __('Total') }} RM {{ number_format((float) $billingDocument->total, 2) }}</span>
                                                        @if ($billingDocument->type === 'invoice')
                                                            <small class="text-body-secondary">{{ __('Balance') }} RM {{ number_format($billingDocument->balance, 2) }}</small>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr><td class="text-center text-body-secondary py-3" colspan="3">{{ __('No billing documents are linked to this repair ticket yet.') }}</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                @if (session('billing_code_sent'))
                                    <div class="alert alert-info" role="status">{{ __('If a customer email is registered for this repair, a verification code has been sent there.') }}</div>
                                @endif
                                @error('billing_verification')
                                    <div class="alert alert-danger" role="alert">{{ $message }}</div>
                                @enderror
                                <p class="text-body-secondary">{{ __('Verify using a one-time code sent to the customer email on file to view linked quotations and invoices. The code expires in 10 minutes.') }}</p>
                                <form method="POST" action="{{ route('repairs.track.billing-code', $trackingTicket->ticket_number) }}" class="mb-3">
                                    @csrf
                                    <button class="btn btn-outline-primary" type="submit">
                                        <span class="bi bi-envelope me-2" aria-hidden="true"></span>{{ __('Send verification code') }}
                                    </button>
                                </form>
                                @if ($billingCodeAvailable)
                                    <form method="POST" action="{{ route('repairs.track.billing-code.verify', $trackingTicket->ticket_number) }}" class="row g-2 align-items-end">
                                        @csrf
                                        <div class="col-sm-7">
                                            <label class="form-label" for="repair-billing-code">{{ __('Email verification code') }}</label>
                                            <input class="form-control" id="repair-billing-code" name="code" type="text"
                                                inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
                                        </div>
                                        <div class="col-sm-5">
                                            <button class="btn btn-primary w-100" type="submit">{{ __('Verify and view billing') }}</button>
                                        </div>
                                    </form>
                                @endif
                                <p class="small text-body-secondary mb-0 mt-3">{{ __('If you cannot access the email on file, please contact the shop for help.') }}</p>
                            @endif
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
    <script src="{{ asset('vendors/glightbox/glightbox.min.js') }}"></script>
    <script>
        (() => {
            if (window.GLightbox) {
                window.GLightbox({ selector: '.public-repair-step-photo-link' });
            }
        })();
    </script>
@endpush
