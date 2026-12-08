<x-layouts.app :title="$page['title']" :description="$page['description']" :current="$current">
    <section class="pc-page py-10 lg:py-16">
        <div class="pc-container max-w-3xl mx-auto px-4 sm:px-6">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => $page['title']],
            ]" class="mb-6" />

            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl p-8 sm:p-12 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-[var(--pc-brand-primary)] via-[var(--pc-brand-blue-500)] to-[var(--pc-brand-accent)]"></div>

                <div class="mb-8">
                    <p class="pc-eyebrow">{{ __('home.placeholder_eyebrow') }}</p>
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-[var(--pc-brand-dark)] tracking-tight">
                        {{ $page['title'] }}
                    </h1>
                    <p class="text-base text-slate-500 mt-3 leading-relaxed">
                        {{ $page['description'] }}
                    </p>
                </div>

                <x-alert type="info" class="mb-6">
                    {{ __('home.placeholder_notice') }}
                </x-alert>

                @if ($current === 'contact')
                    <div class="p-5 rounded-2xl bg-blue-50/60 border border-blue-100 text-xs text-slate-700 leading-relaxed mb-6">
                        <strong class="block text-sm font-bold text-[var(--pc-brand-primary)] mb-1">{{ __('navigation.contact') }}</strong>
                        {{ __('home.contact_placeholder') }}
                    </div>
                @endif

                <div class="pt-6 border-t border-slate-100">
                    <x-button :href="route('home')" variant="primary">
                        <x-icon name="chevron-left" class="h-4 w-4" />
                        {{ __('home.back_home') }}
                    </x-button>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
