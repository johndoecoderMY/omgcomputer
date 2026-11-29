<div class="guest-settings-content">
    <section class="guest-settings-section" aria-label="{{ __('Language') }}">
        <h3 class="guest-settings-section-title">{{ __('Language') }}</h3>
        <div class="guest-settings-options">
            @foreach (['en' => 'English', 'ms' => 'Bahasa Melayu', 'zh_CN' => '中文'] as $locale => $language)
                <form method="POST" action="{{ route('language.update') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $locale }}">
                    <button class="guest-settings-choice guest-settings-language-choice" type="submit"
                        @if (app()->getLocale() === $locale) aria-current="true" @endif>
                        <span>{{ $language }}</span>
                        @if (app()->getLocale() === $locale)
                            <span class="bi bi-check-circle-fill guest-settings-selected-icon" aria-hidden="true"></span>
                        @endif
                    </button>
                </form>
            @endforeach
        </div>
    </section>

    <section class="guest-settings-section" aria-label="{{ __('Appearance') }}">
        <h3 class="guest-settings-section-title">{{ __('Appearance') }}</h3>
        <div class="guest-settings-appearance-options">
            <button class="guest-settings-choice guest-settings-appearance-choice" type="button" value="light" data-theme-control="theme" aria-pressed="false">
                <span class="bi bi-sun" aria-hidden="true"></span>
                <span>{{ __('Light') }}</span>
                <span class="bi bi-check-circle-fill dropdown-check-icon guest-settings-selected-icon d-none" aria-hidden="true"></span>
            </button>
            <button class="guest-settings-choice guest-settings-appearance-choice" type="button" value="dark" data-theme-control="theme" aria-pressed="false">
                <span class="bi bi-moon" aria-hidden="true"></span>
                <span>{{ __('Dark') }}</span>
                <span class="bi bi-check-circle-fill dropdown-check-icon guest-settings-selected-icon d-none" aria-hidden="true"></span>
            </button>
        </div>
    </section>
</div>
