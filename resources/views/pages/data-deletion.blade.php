@extends('layouts.guest')

@section('title', 'Data Deletion Instructions')
@section('meta_description', 'Learn how to disconnect Facebook data and request deletion of personal information associated with OMG Computer apps.')
@section('meta_robots', 'index,follow')

@section('content')
    @include('pages.partials.hero', [
        'eyebrow' => 'Privacy',
        'heading' => 'Data Deletion Instructions',
        'description' => 'How to disconnect Facebook data and request deletion of information associated with this app.',
        'image_path' => 'assets/img/omg/data-deletion-illustration.svg',
        'image_alt' => 'Illustration of personal information being removed from an account.',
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
                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Remove the app from Facebook') }}</h2>
                                <p class="text-700 mb-0">
                                    {{ __('In Facebook, open') }} <strong>{{ __('Settings &amp; privacy → Settings → Business integrations') }}</strong>
                                    ({{ __('or') }} <strong>{{ __('Apps and websites') }}</strong>), {{ __('choose the OMG Computer app, and select') }}
                                    <strong>{{ __('Remove') }}</strong>. {{ __('This revokes the app’s Facebook authorization.') }}
                                </p>
                            </div>
                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Meta callback URL') }}</h2>
                                <p class="text-700 mb-0">
                                    {{ __('Enter this URL in the Meta app’s data-deletion callback settings:') }}
                                    <code>{{ route('data-deletion.callback') }}</code>.
                                    {{ __('Meta sends a signed request to this endpoint; the app verifies it before deleting the matching Page and ad-account connections.') }}
                                </p>
                            </div>
                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Request deletion from OMG Computer') }}</h2>
                                <p class="text-700 mb-0">
                                    {{ __('Use the app’s data-deletion request on Facebook, or contact us using the email or WhatsApp details on our') }} <a href="{{ url('/') }}#contact">{{ __('contact page') }}</a>.
                                    {{ __('Include the Facebook account you used to connect, but do not send your password or access token. We will remove the Meta Page and advertising account connections associated with that Facebook account.') }}
                                </p>
                            </div>
                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('What is deleted') }}</h2>
                                <p class="text-700 mb-0">
                                    {{ __('When Facebook submits a verified deletion callback, this app deletes the associated encrypted Page and ad-account access tokens and connection records. The request is processed immediately. Content already published to Facebook is not removed from Facebook by this callback; remove published posts directly on Facebook.') }}
                                </p>
                            </div>
                            <div class="mb-3">
                                <h2 class="h4 fw-bold text-1000">{{ __('Check request status') }}</h2>
                                <p class="text-700 mb-0">
                                    {{ __('Facebook’s deletion callback returns a private status URL and confirmation code. Open the supplied URL to see whether the deletion request has been completed. Keep that URL private. For more information about our handling of personal information, read our') }} <a href="{{ route('privacy') }}">{{ __('privacy policy') }}</a>.
                                </p>
                            </div>
                            <div class="mb-0">
                                <h2 class="h4 fw-bold text-1000">{{ __('General account data') }}</h2>
                                <p class="text-700 mb-0">
                                    {{ __('This Meta callback applies only to Meta app connections. To request deletion of other account, order, booking, repair, billing, or website-project records, contact us through the') }} <a href="{{ url('/') }}#contact">{{ __('website contact section') }}</a>{{ __('and identify the records you want removed. We may retain required records to complete a service, resolve a dispute, protect the website, or meet legal and accounting obligations.') }}
                                </p>
                            </div>
                            <p class="small text-body-secondary mt-3 mb-0">{{ __('Effective November 30, 2026.') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
