
  <head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- ===============================================--><!--    Document Title--><!-- ===============================================-->
    @php
        $pageTitle = html_entity_decode(trim($__env->yieldContent('title', 'OMG Computer')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $pageTitle = html_entity_decode($pageTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $pageTitle = $pageTitle !== '' ? __($pageTitle) : 'OMG Computer';
        $metaDescription = __(trim($__env->yieldContent(
            'meta_description',
            'OMG Computer provides computer repair, upgrades, custom PCs, and website design for home and business customers.',
        )));
        $canonicalUrl = trim($__env->yieldContent('canonical_url', url()->current()));
        $socialImage = trim($__env->yieldContent('og_image', asset('assets/img/omg/hero-technician.jpg')));
        $socialImageAlt = trim($__env->yieldContent('og_image_alt', 'OMG Computer providing computer repair and technology support.'));
    @endphp
    <title>{{ str_ends_with($pageTitle, '| OMG Computer') || $pageTitle === 'OMG Computer' ? $pageTitle : $pageTitle.' | OMG Computer' }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="@yield('meta_robots', config('seo.indexing_enabled') ? 'index,follow' : 'noindex,follow')">
    @if (filled(config('services.meta.domain_verification')))
        <meta name="facebook-domain-verification" content="{{ config('services.meta.domain_verification') }}">
    @endif
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="OMG Computer">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', $pageTitle)">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $socialImage }}">
    <meta property="og:image:alt" content="{{ $socialImageAlt }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', $pageTitle)">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $socialImage }}">
    @yield('structured_data')
    <script src="{{ asset('assets/js/config.js') }}"></script>

    <!-- ===============================================--><!--    Favicons--><!-- ===============================================-->
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/img/omg/apple-touch-icon.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/omg/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/img/omg/favicon-16x16.png') }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('assets/img/omg/favicon.ico') }}">
     <meta name="theme-color" content="#ffffff">
    <!-- ===============================================--><!--    Stylesheets--><!-- ===============================================-->
    <link href="{{ asset('assets/css/local-fonts.css') }}" rel="stylesheet">
     <link href="{{ asset('assets/css/theme.min.css') }}" rel="stylesheet" id="style-default">
     <link href="{{ asset('assets/css/user.min.css') }}" rel="stylesheet" id="user-style-default">
     @if (file_exists(public_path('hot')))
         @vite('resources/css/icons.css')
     @else
         <link href="{{ Vite::asset('resources/css/icons.css') }}" rel="stylesheet" media="print" onload="this.media='all'">
         <noscript><link href="{{ Vite::asset('resources/css/icons.css') }}" rel="stylesheet"></noscript>
     @endif
     <style>
         .guest-navbar {
             min-height: 56px;
         }
         .guest-navbar .navbar-brand {
             padding-block: 0;
         }
         .guest-settings-content {
             min-width: 17rem;
             padding: 1rem;
             color: var(--falcon-body-color, var(--bs-body-color));
         }
         .guest-settings-section + .guest-settings-section {
             margin-top: 1.25rem;
             padding-top: 1.25rem;
             border-top: 1px solid var(--falcon-border-color, var(--bs-border-color));
         }
         .guest-settings-section-title {
             margin: 0 0 .65rem;
             color: var(--falcon-secondary-color, var(--bs-secondary-color));
             font-size: .75rem;
             font-weight: 700;
             letter-spacing: .06em;
             text-transform: uppercase;
         }
         .guest-settings-options {
             display: grid;
             gap: .45rem;
         }
         .guest-settings-options form {
             margin: 0;
         }
         .guest-settings-choice {
             display: flex;
             align-items: center;
             width: 100%;
             min-height: 2.75rem;
             gap: .65rem;
             padding: .65rem .8rem;
             border: 1px solid var(--falcon-border-color, var(--bs-border-color));
             border-radius: .75rem;
             color: var(--falcon-body-color, var(--bs-body-color));
             background: var(--falcon-body-bg, var(--bs-body-bg));
             font: inherit;
             text-align: left;
             transition: border-color .15s ease, background-color .15s ease, color .15s ease;
         }
         .guest-settings-choice:hover {
             border-color: var(--falcon-primary, var(--bs-primary));
         }
         .guest-settings-language-choice {
             justify-content: space-between;
         }
         .guest-settings-language-choice[aria-current="true"],
         .guest-settings-appearance-choice.active {
             border-color: var(--falcon-primary, var(--bs-primary));
             background: rgba(var(--falcon-primary-rgb, 13, 110, 253), .08);
         }
         .guest-settings-selected-icon {
             color: var(--falcon-primary, var(--bs-primary));
         }
         .guest-settings-appearance-options {
             display: grid;
             grid-template-columns: repeat(2, minmax(0, 1fr));
             gap: .65rem;
         }
         .guest-settings-appearance-choice {
             min-height: 5rem;
             flex-direction: column;
             justify-content: center;
             gap: .35rem;
             text-align: center;
         }
         .guest-settings-appearance-choice > .bi:first-child {
             font-size: 1.2rem;
         }
         .guest-settings-modal .modal-content {
             overflow: hidden;
             border: 0;
             border-radius: 1rem;
             box-shadow: 0 1rem 3rem rgba(0, 0, 0, .2);
         }
         .guest-settings-modal .modal-header {
             padding: 1.25rem 1.25rem .5rem;
             border-bottom: 0;
         }
         .guest-settings-modal .modal-body {
             padding: .75rem 1.25rem 1.25rem;
         }
         .guest-settings-modal .guest-settings-content {
             min-width: 0;
             padding: 0;
         }
         .guest-settings-modal-icon {
             display: grid;
             width: 2.75rem;
             height: 2.75rem;
             flex: 0 0 auto;
             place-items: center;
             border-radius: .85rem;
             color: var(--falcon-primary, var(--bs-primary));
             background: rgba(var(--falcon-primary-rgb, 13, 110, 253), .1);
             font-size: 1.15rem;
         }
         @media (max-width: 991.98px) {
             .guest-navbar {
                 padding-block: .25rem;
             }
             .guest-navbar .navbar-collapse.show {
                 max-height: calc(100vh - 56px);
                 max-height: calc(100dvh - 56px);
                 min-height: 0;
                 overflow-y: auto;
                 overscroll-behavior-y: contain;
                 -webkit-overflow-scrolling: touch;
             }
             .guest-navbar .navbar-collapse .navbar-nav {
                 align-items: center;
                 width: 100%;
                 margin-left: 0 !important;
             }
             .guest-navbar .navbar-collapse .navbar-nav > .nav-item {
                 display: flex;
                 justify-content: center;
                 width: 100%;
             }
             .guest-navbar .navbar-collapse .navbar-nav > .nav-item.dropdown {
                 flex-direction: column;
                 align-items: center;
             }
             .guest-navbar .navbar-collapse .navbar-nav > .nav-item.dropdown > .dropdown-menu {
                 position: static !important;
                 inset: auto !important;
                 transform: none !important;
                 width: min(100%, 24rem);
                 max-width: calc(100vw - 2rem);
                 margin-top: .5rem;
             }
         }
     </style>
     @stack('styles')
  </head>