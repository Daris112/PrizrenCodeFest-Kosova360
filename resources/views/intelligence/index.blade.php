<x-layouts.app :title="__('intelligence.brand')" :description="__('intelligence.description')" current="intelligence.index">
    <section class="pc-page pc-intelligence-page">
        <div class="pc-container">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('intelligence.brand')],
            ]" />
            <div class="pc-intelligence-intro">
                <p class="pc-eyebrow">{{ __('intelligence.brand') }}</p>
                <h1 class="pc-page-title">{{ __('intelligence.tagline') }}</h1>
                <p class="pc-description">{{ __('intelligence.description') }}</p>
            </div>
            <x-intelligence.chat :messages="$messages" :categories="$categories" :municipalities="$municipalities" :default-municipality="$defaultMunicipality" :available="$available" mode="page" />
        </div>
    </section>
</x-layouts.app>
