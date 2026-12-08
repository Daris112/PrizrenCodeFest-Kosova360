@props(['returnPath' => '/'])

@php
    $languages = collect(\App\Support\SupportedLocale::profiles())
        ->map(fn (array $language): array => ['label' => $language['native_name'], 'native' => $language['native_name']])
        ->all();
    $locale = array_key_exists(app()->getLocale(), $languages) ? app()->getLocale() : 'en';
@endphp

<details class="pc-language-selector">
    <summary aria-label="{{ __('navigation.language') }}">
        <x-icon name="globe" class="h-4 w-4" />
        <span>{{ $languages[$locale]['native'] }}</span>
        <x-icon name="chevron-down" class="h-4 w-4" />
    </summary>
    <div class="pc-language-panel" aria-label="{{ __('navigation.language') }}">
        @foreach ($languages as $code => $language)
            <a href="{{ route('language.switch', ['locale' => $code, 'return' => $returnPath]) }}"
               lang="{{ $code }}" hreflang="{{ $code }}"
               @if ($locale === $code) aria-current="true" @endif>
                <span>{{ $language['label'] }}</span>
                @if ($locale === $code)
                    <span class="pc-language-current">{{ __('navigation.current_language') }}</span>
                @endif
            </a>
        @endforeach
    </div>
</details>
