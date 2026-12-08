<x-layouts.app :title="__('police.resources.title')" :description="__('police.resources.description')" current="police.index">
    <section class="pc-section">
        <div class="pc-container pc-police-content">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('police.title'), 'href' => route('police.index')],
                ['label' => __('police.resources.title')],
            ]" />
            <p class="pc-eyebrow">{{ __('police.resources.eyebrow') }}</p>
            <h1 class="pc-page-title">{{ __('police.resources.title') }}</h1>
            <p class="pc-description">{{ __('police.resources.description') }}</p>
            <article class="pc-card pc-police-resource-card">
                <span class="pc-police-service__icon"><x-icon name="globe" class="h-5 w-5" /></span>
                <h2>{{ __('police.resources.official_title') }}</h2>
                <p>{{ __('police.resources.official_description') }}</p>
                <a class="pc-police-service__link" href="https://www.kosovopolice.com/" target="_blank" rel="noopener noreferrer">
                    {{ __('police.resources.visit_official') }}
                    <x-icon name="arrow-up-right" class="h-4 w-4" />
                    <span class="sr-only">{{ __('police.resources.opens_new_window') }}</span>
                </a>
            </article>
            <x-alert type="warning" class="mt-6">
                {{ __('police.resources.verify_contacts') }}
            </x-alert>
            <x-alert type="danger" :title="__('police.emergency.title')" class="mt-4">
                {{ __('police.emergency.message') }}
            </x-alert>
        </div>
    </section>
</x-layouts.app>
