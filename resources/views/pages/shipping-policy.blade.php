@extends('layouts.guest')

@section('title', 'Shipping Policy')
@section('meta_description', 'Review delivery, shipping, returns, collection, and order fulfilment details for purchases from the OMG Computer online shop.')
@section('meta_robots', 'index,follow')

@section('content')
    @include('pages.partials.hero', [
        'eyebrow' => 'Shipping & delivery',
        'heading' => 'Shipping Policy',
        'description' => 'How online shop orders are processed, delivered, or collected.',
        'image_path' => 'assets/img/website-preview-concepts/store-packaging.svg',
        'image_alt' => 'Illustration of a packed online order ready for delivery.',
        'image_width' => 1200,
        'image_height' => 800,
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
                                {{ __('The current online checkout collects an optional delivery address and shows the product subtotal. It does not calculate a delivery charge; contact us to confirm delivery arrangements and any applicable charge before completing payment if these are not already agreed.') }}
                            </div>

                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Order processing') }}</h2>
                                <p class="text-700 mb-0">{{ __('Orders are processed after payment is confirmed. Availability, order details, and any delivery arrangements are checked before fulfilment. If an item is unavailable or we need more information, we will contact you about the order.') }}</p>
                            </div>

                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Delivery arrangements') }}</h2>
                                <p class="text-700 mb-0">{{ __('Online shop deliveries are normally sent by OneStop courier. For addresses within approximately 7 km of our Kampar location, we can arrange delivery by company car. We will confirm the available method, estimated timing, and any delivery charge before completing the order. Deliveries outside this area depend on destination and item size or handling requirements; international delivery is available only if we confirm it.') }}</p>
                            </div>

                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Order tracking') }}</h2>
                                <p class="text-700 mb-0">{{ __('When OneStop provides a tracking number, we add it to your order details after dispatch. Live courier updates are not shown on this website; use the number on OneStop’s tracking service. Tracking can take time to become available after collection.') }}</p>
                            </div>

                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Collection') }}</h2>
                                <p class="text-700 mb-0">{{ __('Collection is available only when agreed for the order. Please wait for confirmation that your order is ready before travelling and bring your order reference.') }}</p>
                            </div>

                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Return shipping') }}</h2>
                                <p class="text-700 mb-0">{{ __('For returns we have approved, contact us before sending anything back. We will provide the return instructions and confirm whether OneStop or another agreed method should be used, the destination, and who is responsible for any return-shipping charge. Do not send a return until these details are confirmed. For eligibility and refund decisions, see our ') }}<a href="{{ route('refund-policy') }}">{{ __('Refund Policy') }}</a>.</p>
                            </div>

                            <div class="mb-0">
                                <h2 class="h4 fw-bold text-1000">{{ __('Damaged, incorrect, or missing items') }}</h2>
                                <p class="text-700 mb-0">{{ __('Contact us promptly with your order reference, details, and photographs if an order arrives damaged, incorrect, or incomplete so we can investigate with the carrier or supplier. This request to report promptly does not remove any rights you have under applicable law.') }}</p>
                            </div>
                            <div class="mt-3 mb-0">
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
