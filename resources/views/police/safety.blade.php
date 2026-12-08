<x-layouts.app :title="__('police.safety.title')" :description="__('police.safety.description')" current="police.index">
    <section class="pc-section">
        <div class="pc-container pc-police-content">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('police.title'), 'href' => route('police.index')],
                ['label' => __('police.safety.title')],
            ]" />
            <p class="pc-eyebrow">{{ __('police.safety.eyebrow') }}</p>
            <h1 class="pc-page-title">{{ __('police.safety.title') }}</h1>
            <p class="pc-description">{{ __('police.safety.description') }}</p>
            <x-alert type="info" class="mt-6">
                {{ __('police.safety.demo_notice') }}
            </x-alert>

            <div class="pc-police-guidance-grid">
                @foreach (__('police.safety.guidance') as $item)
                    <article class="pc-card pc-police-guidance">
                        <h2>{{ $item['title'] }}</h2>
                        <p>{{ $item['body'] }}</p>
                    </article>
                @endforeach
            </div>

            <section id="faq" class="pc-police-faq" aria-labelledby="faq-title">
                <p class="pc-eyebrow">{{ __('police.faq.eyebrow') }}</p>
                <h2 class="pc-section-title" id="faq-title">{{ __('police.faq.title') }}</h2>
                <div class="pc-police-faq-list">
                    @foreach (__('police.faq.items') as $item)
                        <details class="pc-police-faq-item">
                            <summary>{{ $item['question'] }}</summary>
                            <p>{{ $item['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>

            <x-alert type="danger" :title="__('police.emergency.title')" class="mt-10">
                {{ __('police.emergency.message') }}
            </x-alert>
        </div>
    </section>
</x-layouts.app>
