@extends('layouts.guest')

@section('title', 'Refund Policy')
@section('meta_description', 'Review refund and cancellation information for OMG Computer repairs, bookings, online shop orders, and payments.')
@section('meta_robots', 'index,follow')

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
                                <h2 class="h4 fw-bold text-1000">{{ __('Ready-built and custom-built computers') }}</h2>
                                <p class="text-700 mb-0">{{ __('If an item is damaged, faulty, incorrect, or not as described, contact us promptly with your order number and supporting details. We will review the issue and explain the available next steps, taking into account the item, its stated warranty, and applicable law. Do not send an item back until return instructions are provided.') }}</p>
                                <p class="text-700 mb-0 mt-2">{{ __('This applies to ready-built PCs, custom-built PCs assembled to an agreed specification, and individual components. Examples of issues you can report for assessment include a PC that will not power on or start under normal setup, RAM or another component that fails testing, a part that arrives damaged, or a built PC that does not match the agreed specification. These are valid reasons to ask us to assess the item for a return or warranty remedy. The outcome depends on our assessment, the applicable warranty, the order terms, and your rights under applicable law; a report does not automatically guarantee a refund.') }}</p>
                                <p class="text-700 mb-0 mt-2">{{ __('Requests based on a change of mind or parts compatibility are not automatically treated as product faults. Contact us before returning an item; available options depend on the order, any terms confirmed at purchase, and applicable law. For custom-built or configured computers and specially ordered parts, ask us to confirm any order-specific cancellation or return terms before you place the order.') }}</p>
                                <p class="text-700 mb-0 mt-2">{{ __('For an approved return that needs shipping, we use OneStop; contact us first for return instructions and confirmation of how the shipment and any costs will be arranged.') }}</p>
                            </div>

                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Website and other project work') }}</h2>
                                <p class="text-700 mb-0">{{ __('Before approving a project quotation, confirm that it records the agreed scope, milestones, payment schedule, and any project-specific cancellation terms. If you want to cancel, or believe a deliverable does not match the written scope, contact us with your quotation or contract reference. We will review work completed or accepted and costs committed specifically for the project against the accepted agreement and applicable law, then explain any proposed deduction or refund before processing it where practicable.') }}</p>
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
                                <p class="text-700 mb-0">{{ __('Effective December 5, 2026.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
