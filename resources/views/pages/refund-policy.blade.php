@extends('layouts.guest')

@section('title', 'Refund Policy')
@section('meta_description', 'Review refund and cancellation information for OMG Computer repairs, bookings, online shop orders, and payments.')

@section('content')
    @include('pages.partials.hero', [
        'eyebrow' => 'Returns & refunds',
        'heading' => 'Refund Policy',
        'description' => 'How to raise a concern about an order, repair, booking, or payment.',
        'image_path' => 'assets/img/omg/refund-policy-illustration.svg',
        'image_alt' => 'Illustration of a purchase receipt and refund in Malaysian ringgit.',
        'image_width' => 960,
        'image_height' => 600,
        'image_fit' => 'contain',
        'compact' => true,
    ])

    <section class="pb-3 pb-lg-4">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="card border-0 shadow-sm p-1">
                        <div class="card-body p-3 p-lg-4">
                            <div class="alert alert-info border-0 mb-3">
                                {{ __('This policy explains how to contact us; it does not limit rights or remedies available under applicable consumer-protection laws.') }}
                            </div>

                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Products and parts') }}</h2>
                                <p class="text-700 mb-0">{{ __('If an item is damaged, faulty, incorrect, or not as described, contact us promptly with your order number and supporting details. We will review the issue and explain the available next steps, taking into account the item, its stated warranty, and applicable law. Do not send an item back until return instructions are provided.') }}</p>
                            </div>

                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Repair and service work') }}</h2>
                                <p class="text-700 mb-0">{{ __('If work is incomplete or differs from the agreed scope, contact us with your repair or quotation reference so we can review it. Any charges for work completed, parts ordered, or third-party costs will be explained and assessed against the agreement and applicable law.') }}</p>
                            </div>

                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Cancellations and deposits') }}</h2>
                                <p class="text-700 mb-0">{{ __('A booking request is subject to confirmation by our team. If you need to cancel or reschedule, contact us as soon as possible. We will confirm any applicable booking or cancellation charge and whether a deposit is refundable before charging or refunding it. Where practicable, charges for work completed or parts or third-party services already committed specifically for the work may be deducted, subject to the agreement and applicable law.') }}</p>
                            </div>

                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Refund processing') }}</h2>
                                <p class="text-700 mb-0">{{ __('Where a refund is approved, we will confirm the amount, method, and any deduction before processing it. Online payments are processed through CHiP. Processing and banking providers determine how quickly funds appear, and the time may vary; we do not promise a fixed provider-independent refund date.') }}</p>
                            </div>

                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Request help') }}</h2>
                                <p class="text-700 mb-0">{{ __('Contact us through the ') }}<a href="{{ url('/') }}#contact">{{ __('website contact section') }}</a>{{ __(' and include your name, order or repair reference, purchase date, and a description of the issue.') }}</p>
                            </div>
                            <div class="mb-0">
                                <h2 class="h4 fw-bold text-1000">{{ __('Policy date') }}</h2>
                                <p class="text-700 mb-0">{{ __('Effective November 30, 2026.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
