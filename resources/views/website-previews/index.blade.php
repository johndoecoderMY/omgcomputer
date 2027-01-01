@extends('layouts.guest')

@section('title', __('Website Demos & Previews'))
@section('meta_description', __('Explore responsive website demos for cafes, shops, events, and more. Each preview is a sample website, not a completed client project.'))
@section('meta_robots', 'index,follow')

@section('content')
@php
    $portfolioWhatsAppUrl = 'https://wa.me/60104224350?text='.rawurlencode('Hi OMG Computer, I would like to ask about your services.');
    $portfolioContactEmail = 'support@omgcomputer.my';
@endphp
<style>
    .portfolio-page { --portfolio-ink: #0b1727; --portfolio-muted: #607087; }
    .portfolio-hero {
        position: relative;
        overflow: hidden;
        padding: 8rem 0 4.5rem;
        background:
            radial-gradient(ellipse at 82% 48%, rgba(var(--falcon-primary-rgb), .18), transparent 36rem),
            linear-gradient(115deg, #0b1727 0%, #14253a 100%);
    }
    .portfolio-hero::after {
        position: absolute;
        right: -10rem;
        bottom: -19rem;
        width: 36rem;
        height: 36rem;
        border: 1px solid rgba(255, 255, 255, .09);
        border-radius: 50%;
        content: "";
        pointer-events: none;
    }
    .portfolio-hero-content { position: relative; z-index: 1; }
    .portfolio-breadcrumb { position: relative; z-index: 1; margin-bottom: 2.5rem; }
    .portfolio-breadcrumb a {
        color: rgba(255, 255, 255, .72);
        text-decoration: none;
        transition: color .2s ease;
    }
    .portfolio-breadcrumb a:hover,
    .portfolio-breadcrumb a:focus-visible { color: #fff; }
    .portfolio-eyebrow {
        color: #ff7849;
        background: rgba(var(--falcon-primary-rgb), .12);
        border: 1px solid rgba(var(--falcon-primary-rgb), .28);
        letter-spacing: .14em;
    }
    .portfolio-title {
        max-width: 650px;
        color: #fff;
        font-size: clamp(2.8rem, 5.6vw, 5rem);
        line-height: .99;
        letter-spacing: -.055em;
    }
    .portfolio-title em { color: #ff7849; font-family: Georgia, serif; font-weight: 400; }
    .portfolio-intro { max-width: 520px; color: #c6d2e0; }
    .portfolio-mosaic { position: relative; min-height: 490px; perspective: 1200px; }
    .portfolio-mosaic-card {
        position: absolute;
        display: block;
        padding: 0;
        overflow: hidden;
        cursor: zoom-in;
        border: 7px solid #fff;
        border-radius: 12px;
        background: #e8edf4;
        box-shadow: 0 22px 60px rgba(19, 34, 54, .2);
        transition: transform .25s ease, box-shadow .25s ease;
    }
    .portfolio-mosaic-card:hover { z-index: 5; box-shadow: 0 28px 70px rgba(19, 34, 54, .28); }
    .portfolio-mosaic-card img { display: block; width: 100%; height: 100%; object-fit: cover; }
    .portfolio-mosaic-card span {
        position: absolute;
        right: .6rem;
        bottom: .6rem;
        left: .6rem;
        overflow: hidden;
        padding: .4rem .65rem;
        border-radius: 6px;
        background: rgba(15, 23, 37, .82);
        color: #fff;
        font-size: .75rem;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .portfolio-mosaic-card-1 { top: 3%; right: 2%; width: 58%; height: 42%; transform: rotate(7deg); }
    .portfolio-mosaic-card-1:hover { transform: rotate(4deg) translateY(-5px); }
    .portfolio-mosaic-card-2 { top: 25%; left: 1%; z-index: 2; width: 61%; height: 43%; transform: rotate(-8deg); }
    .portfolio-mosaic-card-2:hover { transform: rotate(-4deg) translateY(-5px); }
    .portfolio-mosaic-card-3 { right: 0; bottom: 1%; width: 58%; height: 42%; transform: rotate(5deg); }
    .portfolio-mosaic-card-3:hover { transform: rotate(2deg) translateY(-5px); }
    .portfolio-mosaic-empty {
        position: absolute;
        inset: 12% 4%;
        display: grid;
        place-items: center;
        border: 1px dashed rgba(var(--falcon-primary-rgb), .35);
        border-radius: 1.5rem;
        background: rgba(255, 255, 255, .6);
        color: var(--portfolio-muted);
        text-align: center;
    }
    .portfolio-filters .btn { min-width: 6rem; }
    .portfolio-card-column[hidden] { display: none !important; }
    .portfolio-showcase { padding: 5rem 0; background: var(--falcon-gray-100, #f8f9fa); }
    .portfolio-contact .contact-kicker,
    .portfolio-contact .contact-icon { color: #ff4b0b; }
    .portfolio-contact-card p { color: #a9bdd5; }
    .portfolio-contact-card { background: #111f30; }
    .portfolio-contact-card h3 { color: #fff; }
    .portfolio-make-button {
        --falcon-btn-color: #172033;
        --falcon-btn-bg: #ffb51b;
        --falcon-btn-border-color: #ffb51b;
        --falcon-btn-hover-color: #172033;
        --falcon-btn-hover-bg: #e6a317;
        --falcon-btn-hover-border-color: #e6a317;
        --falcon-btn-focus-shadow-rgb: 255, 181, 27;
        --falcon-btn-active-color: #172033;
        --falcon-btn-active-bg: #cc9015;
        --falcon-btn-active-border-color: #cc9015;
    }
    .portfolio-card { transition: transform .2s ease, box-shadow .2s ease; }
    .portfolio-card:hover { transform: translateY(-4px); box-shadow: 0 1rem 2rem rgba(19, 34, 54, .12) !important; }
    .portfolio-lightbox { background: rgba(8, 13, 22, .96); }
    .portfolio-lightbox .modal-dialog { max-width: min(96vw, 1500px); }
    .portfolio-lightbox .modal-content { border: 0; background: transparent; color: #fff; }
    .portfolio-lightbox-image-wrap { display: grid; min-height: min(76vh, 900px); place-items: center; }
    .portfolio-lightbox-image { display: block; max-width: 100%; max-height: 76vh; object-fit: contain; }
    .portfolio-lightbox-control {
        position: absolute;
        top: 50%;
        z-index: 2;
        width: 3rem;
        height: 3rem;
        transform: translateY(-50%);
        border: 1px solid rgba(255, 255, 255, .4);
        border-radius: 50%;
        background: rgba(15, 23, 37, .72);
        color: #fff;
    }
    .portfolio-lightbox-control:hover { background: #fff; color: #0b1727; }
    .portfolio-lightbox-previous { left: .75rem; }
    .portfolio-lightbox-next { right: .75rem; }
    .portfolio-lightbox-close { filter: invert(1); }
    @media (max-width: 991.98px) {
        .portfolio-hero { padding-top: 7.5rem; }
        .portfolio-mosaic { min-height: 430px; margin-top: 1rem; }
    }
    @media (max-width: 575.98px) {
        .portfolio-hero { padding: 7rem 0 3rem; }
        .portfolio-breadcrumb { margin-bottom: 2rem; }
        .portfolio-title { font-size: clamp(2.7rem, 13vw, 4rem); }
        .portfolio-mosaic { min-height: 0; margin: 0 -.5rem; }
        .portfolio-mosaic-card { border-width: 5px; border-radius: 9px; }
        .portfolio-mosaic-card:not(:first-child) { display: none; }
        .portfolio-mosaic-card-1 { position: relative; top: auto; right: auto; left: auto; width: 100%; height: auto; aspect-ratio: 1.55; transform: none; }
        .portfolio-mosaic-card-1:hover { transform: none; }
        .portfolio-mosaic-empty { position: relative; inset: auto; min-height: 200px; }
        .portfolio-showcase { padding: 3.5rem 0; }
        .portfolio-contact { padding-block: 3rem !important; }
        .portfolio-contact-card { padding: .25rem !important; }
        .portfolio-contact-card .card-body { padding: 1rem !important; }
        .portfolio-contact-card h3 { font-size: 1.25rem; margin-bottom: .5rem; }
        .portfolio-contact-card .btn {
            display: flex;
            justify-content: center;
            width: 100%;
            white-space: normal;
            overflow-wrap: anywhere;
            font-size: .925rem;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .portfolio-mosaic-card, .portfolio-card { transition: none; }
    }
</style>

<div class="portfolio-page">
    <section class="portfolio-hero">
        <div class="container portfolio-hero-content">
            <nav class="portfolio-breadcrumb" aria-label="{{ __('Breadcrumb') }}">
                <a class="d-inline-flex align-items-center" href="{{ url('/') }}">
                    <span class="bi bi-arrow-left me-2" aria-hidden="true"></span>{{ __('Back to OMG Computer') }}
                </a>
            </nav>
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-5">
                    <span class="portfolio-eyebrow badge rounded-pill px-3 py-2 text-uppercase fw-bold">
                        {{ __('OMG Computer · Website design') }}
                    </span>
                    <h1 class="portfolio-title fw-bold mt-4 mb-4">
                        {{ __('See what your website could be.') }}
                    </h1>
                    <p class="portfolio-intro lead mb-4">
                        {{ __('Explore responsive website demos for cafes, shops, events, and more. Each preview is a starting point for a website shaped around your business.') }}
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-primary btn-lg rounded-pill px-4" href="#portfolio">
                            {{ __('Explore demos') }} <span class="bi bi-arrow-down ms-1" aria-hidden="true"></span>
                        </a>
                        <a class="btn btn-outline-light btn-lg rounded-pill px-4" href="#contact">
                            {{ __('Request a website') }}
                        </a>
                    </div>
                    <p class="small  mt-3 mb-0">
                        {{ __('Demo websites are samples, not completed client projects.') }}
                    </p>
                </div>
                <div class="col-lg-7">
                    <div class="portfolio-mosaic" role="group" aria-label="{{ __('Screenshots of OMG Computer website demos') }}">
                        @forelse ($previews->take(3) as $preview)
                            @php
                                $galleryUrls = [Storage::disk('public')->url($preview->image_path), ...collect($preview->gallery_images ?? [])->map(fn (string $path): string => Storage::disk('public')->url($path))->all()];
                            @endphp
                            <button class="portfolio-mosaic-card portfolio-mosaic-card-{{ $loop->iteration }}"
                                type="button" data-portfolio-lightbox
                                data-gallery="{{ json_encode($galleryUrls, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                                data-gallery-title="{{ $preview->title }}"
                                data-preview-url="{{ $preview->preview_url }}"
                                data-preview-label="{{ __($preview->category === 'Concept demo' ? 'View concept' : ($preview->category === 'Website demo' ? 'View demo' : 'View website')) }}"
                                aria-label="{{ __('View images for :title', ['title' => $preview->title]) }}">
                                <img src="{{ Storage::disk('public')->url($preview->image_path) }}"
                                    alt="" fetchpriority="{{ $loop->first ? 'high' : 'auto' }}">
                                <span>{{ $preview->title }}</span>
                            </button>
                        @empty
                            <div class="portfolio-mosaic-empty">
                                <div>
                                    <span class="bi bi-window-stack display-4 d-block mb-3" aria-hidden="true"></span>
                                    <span>{{ __('Website demos will appear here.') }}</span>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="portfolio-showcase" id="portfolio">
        <div class="container">
            <div class="row align-items-end justify-content-between g-3 mb-4">
                <div class="col-lg-8">
                    <span class="text-primary text-uppercase fw-bold small">{{ __('Ideas to get you started') }}</span>
                    <h2 class="display-6 fw-bold text-1000 mt-2 mb-2">{{ __('Explore website previews') }}</h2>
                    <p class="text-700 mb-0">{{ __('Browse interactive demos and their screenshots. Each sample can inspire a website shaped around your business.') }}</p>
                </div>
                <div class="col-lg-auto">
                    <span class="badge rounded-pill bg-body-tertiary border text-body-secondary px-3 py-2">
                        {{ $previews->count() }} {{ __(\Illuminate\Support\Str::plural('website preview', $previews->count())) }}
                    </span>
                </div>
            </div>

            <div class="portfolio-filters d-flex flex-wrap gap-2 mb-4" role="group" aria-label="{{ __('Filter website previews') }}">
                <button class="btn btn-outline-primary rounded-pill active" type="button" data-portfolio-filter="all" aria-pressed="true">{{ __('All') }}</button>
                <button class="btn btn-outline-primary rounded-pill" type="button" data-portfolio-filter="landing-pages" aria-pressed="false">{{ __('Landing pages') }}</button>
                <button class="btn btn-outline-primary rounded-pill" type="button" data-portfolio-filter="dashboard" aria-pressed="false">{{ __('Dashboard') }}</button>
                <button class="btn btn-outline-primary rounded-pill" type="button" data-portfolio-filter="pos" aria-pressed="false">{{ __('POS') }}</button>
            </div>

            @if ($previews->isNotEmpty())
                <div class="row g-4">
                    @foreach ($previews as $preview)
                        @php
                            $previewType = strtolower(implode(' ', array_filter([
                                $preview->title,
                                $preview->category,
                                $preview->description,
                            ])));
                            $filterCategory = str_contains($previewType, 'dashboard')
                                ? 'dashboard'
                                : (preg_match('/\bpos\b|point[- ]of[- ]sale/', $previewType) ? 'pos' : 'landing-pages');
                        @endphp
                        <div class="portfolio-card-column col-md-6 col-xl-4" data-portfolio-card data-portfolio-category="{{ $filterCategory }}">
                            @php($galleryUrls = [Storage::disk('public')->url($preview->image_path), ...collect($preview->gallery_images ?? [])->map(fn (string $path): string => Storage::disk('public')->url($path))->all()])
                            <article class="portfolio-card card h-100 border-0 shadow-sm overflow-hidden">
                                <button class="btn d-block w-100 bg-body-tertiary p-0 border-0" type="button"
                                    data-portfolio-lightbox
                                    data-gallery="{{ json_encode($galleryUrls, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                                    data-gallery-title="{{ $preview->title }}"
                                    data-preview-url="{{ $preview->preview_url }}"
                                    data-preview-label="{{ __($preview->category === 'Concept demo' ? 'View concept' : ($preview->category === 'Website demo' ? 'View demo' : 'View website')) }}"
                                    aria-label="{{ __('View images for :title', ['title' => $preview->title]) }}">
                                    <img class="w-100" src="{{ Storage::disk('public')->url($preview->image_path) }}"
                                        alt="{{ __('Website demo screenshot: :title', ['title' => $preview->title]) }}"
                                        loading="lazy" decoding="async" style="aspect-ratio: 16 / 10; object-fit: cover;">
                                </button>
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                        @if ($preview->category)
                                            <span class="badge text-bg-light border">{{ __($preview->category) }}</span>
                                        @endif
                                        <span class="small text-body-secondary">{{ __($preview->category === 'Website demo' ? 'Interactive demo' : 'Design concept') }}</span>
                                    </div>
                                    <h2 class="h4 text-1000">{{ $preview->title }}</h2>
                                    @if ($preview->description)
                                        <p class="text-700 mb-0">{{ $preview->description }}</p>
                                    @endif
                                </div>
                                <div class="card-footer bg-body border-0 px-4 pb-4 d-flex flex-wrap gap-2">
                                    @if ($preview->preview_url)
                                        <a class="btn btn-primary rounded-pill px-4" href="{{ $preview->preview_url }}" target="_blank" rel="noopener noreferrer">
                                            {{ __($preview->category === 'Concept demo' ? 'View concept' : ($preview->category === 'Website demo' ? 'View demo' : 'Live website')) }}
                                            <span class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></span>
                                        </a>
                                    @endif
                                    <a class="portfolio-make-button btn rounded-pill px-4" href="#contact">{{ __('Make one for me') }}</a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
                <p class="text-center text-body-secondary mt-4 mb-0" data-portfolio-filter-empty role="status" hidden>
                    {{ __('No previews in this category yet.') }}
                </p>
            @else
                <div class="card border-0 shadow-sm text-center p-4 p-md-5">
                    <div class="card-body">
                        <span class="bi bi-window-stack display-4 text-primary" aria-hidden="true"></span>
                        <h3 class="h3 text-1000 mt-3">{{ __('Portfolio coming soon') }}</h3>
                        <p class="text-700">{{ __('We’re preparing website demos to showcase here. Tell us about the website you have in mind.') }}</p>
                        <a class="btn btn-primary rounded-pill px-4" href="{{ url('/') }}#website-pricing">{{ __('Explore website packages') }}</a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <section class="portfolio-contact bg-body-tertiary py-5 py-lg-7" id="contact" style="scroll-margin-top: 100px;">
        <div class="container">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6">
                    <span class="contact-kicker fw-bold text-uppercase fs-10">{{ __('Ready for the next step?') }}</span>
                    <h2 class="h2 fw-bold text-1000 mt-2 mb-3">{{ __('Let’s create your website.') }}</h2>
                    <p class="contact-copy lead text-700 mb-4">{{ __('Tell us about your business and the website you have in mind. Email or message us on WhatsApp to discuss your project.') }}</p>
                </div>
                <div class="col-lg-6">
                    <div class="portfolio-contact-card card border-0 shadow-lg p-2">
                        <div class="card-body p-4 p-lg-5">
                            <span class="contact-icon bi bi-headset fs-2 mb-3" aria-hidden="true"></span>
                            <h3 class="h3 fw-bold">{{ __('Discuss a website project') }}</h3>
                            <p class="mb-0">{{ __('Tell us what your website needs to do, who it is for, and which features you have in mind. We can help you plan the next step.') }}</p>
                            <a class="btn btn-primary rounded-pill px-4 mt-3" href="mailto:{{ $portfolioContactEmail }}">
                                <span class="bi bi-envelope me-2" aria-hidden="true"></span>{{ $portfolioContactEmail }}
                            </a>
                            <a class="btn btn-success rounded-pill px-4 mt-3" href="{{ $portfolioWhatsAppUrl }}" target="_blank" rel="noopener noreferrer">
                                <span class="bi bi-whatsapp me-2" aria-hidden="true"></span>{{ __('Message us on WhatsApp') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade portfolio-lightbox" id="portfolio-lightbox" tabindex="-1"
        aria-labelledby="portfolio-lightbox-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h2 class="modal-title fs-6" id="portfolio-lightbox-title"></h2>
                    <button class="btn-close portfolio-lightbox-close" type="button" data-bs-dismiss="modal" aria-label="{{ __('Close image viewer') }}"></button>
                </div>
                <div class="modal-body position-relative p-0">
                    <button class="portfolio-lightbox-control portfolio-lightbox-previous" type="button" data-lightbox-previous aria-label="{{ __('Previous image') }}">
                        <span class="bi bi-chevron-left" aria-hidden="true"></span>
                    </button>
                    <div class="portfolio-lightbox-image-wrap">
                        <img class="portfolio-lightbox-image" src="" alt="" data-lightbox-image>
                    </div>
                    <button class="portfolio-lightbox-control portfolio-lightbox-next" type="button" data-lightbox-next aria-label="{{ __('Next image') }}">
                        <span class="bi bi-chevron-right" aria-hidden="true"></span>
                    </button>
                </div>
                <div class="modal-footer justify-content-between border-0">
                    <span class="small text-white-50" data-lightbox-count></span>
                    <a class="btn btn-primary btn-sm rounded-pill px-3" href="#" target="_blank" rel="noopener noreferrer" data-lightbox-preview hidden>
                        <span data-lightbox-preview-label>{{ __('View demo') }}</span>
                        <span class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (() => {
        const modalElement = document.getElementById('portfolio-lightbox');
        const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
        const image = modalElement.querySelector('[data-lightbox-image]');
        const title = modalElement.querySelector('#portfolio-lightbox-title');
        const count = modalElement.querySelector('[data-lightbox-count]');
        const previewLink = modalElement.querySelector('[data-lightbox-preview]');
        const previewLabel = modalElement.querySelector('[data-lightbox-preview-label]');
        const previous = modalElement.querySelector('[data-lightbox-previous]');
        const next = modalElement.querySelector('[data-lightbox-next]');
        const filterButtons = document.querySelectorAll('[data-portfolio-filter]');
        const portfolioCards = document.querySelectorAll('[data-portfolio-card]');
        const filterEmptyState = document.querySelector('[data-portfolio-filter-empty]');
        const imageAltTemplate = @json(__(':title, image :number'));
        const imageCountTemplate = @json(__(':current of :total'));
        let images = [];
        let activeIndex = 0;

        const renderImage = () => {
            image.src = images[activeIndex];
            image.alt = imageAltTemplate
                .replace(':title', title.textContent)
                .replace(':number', activeIndex + 1);
            count.textContent = imageCountTemplate
                .replace(':current', activeIndex + 1)
                .replace(':total', images.length);
            previous.hidden = images.length < 2;
            next.hidden = images.length < 2;
        };

        document.querySelectorAll('[data-portfolio-lightbox]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                images = JSON.parse(trigger.dataset.gallery);
                activeIndex = 0;
                title.textContent = trigger.dataset.galleryTitle || @json(__('Website preview'));
                previewLink.href = trigger.dataset.previewUrl || '#';
                previewLink.hidden = !trigger.dataset.previewUrl;
                previewLabel.textContent = trigger.dataset.previewLabel || @json(__('View website'));
                renderImage();
                modal.show();
            });
        });

        filterButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const selectedCategory = button.dataset.portfolioFilter;
                let visibleCount = 0;

                filterButtons.forEach((filterButton) => {
                    const isSelected = filterButton === button;
                    filterButton.classList.toggle('active', isSelected);
                    filterButton.setAttribute('aria-pressed', String(isSelected));
                });

                portfolioCards.forEach((card) => {
                    const isVisible = selectedCategory === 'all' || card.dataset.portfolioCategory === selectedCategory;
                    card.hidden = !isVisible;
                    visibleCount += Number(isVisible);
                });

                if (filterEmptyState) filterEmptyState.hidden = visibleCount > 0;
            });
        });

        previous.addEventListener('click', () => {
            activeIndex = (activeIndex - 1 + images.length) % images.length;
            renderImage();
        });
        next.addEventListener('click', () => {
            activeIndex = (activeIndex + 1) % images.length;
            renderImage();
        });
        modalElement.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft' && images.length > 1) previous.click();
            if (event.key === 'ArrowRight' && images.length > 1) next.click();
        });
        modalElement.addEventListener('hidden.bs.modal', () => {
            image.removeAttribute('src');
            image.alt = '';
            previewLink.removeAttribute('href');
            previewLink.hidden = true;
        });
    })();
</script>
@endpush
@endsection
