<x-layouts.app :title="__('police.tracking.title')" current="police.index">
    <section class="pc-page py-8 lg:py-14">
        <div class="pc-container max-w-2xl mx-auto px-4 sm:px-6">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('police.title'), 'href' => route('police.index')],
                ['label' => __('police.tracking.title')],
            ]" class="mb-6" />

            <div class="mb-8">
                <p class="pc-eyebrow">{{ __('police.tracking.eyebrow') }}</p>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-[var(--pc-brand-dark)] tracking-tight">
                    {{ __('police.tracking.title') }}
                </h1>
                <p class="text-sm sm:text-base text-slate-500 mt-2 leading-relaxed">
                    {{ __('police.tracking.description') }}
                </p>
            </div>

            <!-- Emergency Warning Banner -->
            <x-alert type="danger" :title="__('police.emergency.title')" class="mb-6">
                {{ __('police.emergency.message') }}
            </x-alert>

            @if (session('success'))
                <x-alert type="success" class="mb-6">
                    {{ session('success') }}
                </x-alert>
            @endif

            <!-- Authenticated Citizen Hint -->
            <x-alert type="info" class="mb-6">
                {{ __('police.tracking.account_hint') }}
                <a href="{{ route('login') }}" class="font-bold underline ml-1 hover:text-[var(--pc-brand-dark)]">{{ __('police.tracking.login_link') }}</a>
            </x-alert>

            <!-- Secure Tracking Lookup Card -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl p-8 sm:p-10 relative overflow-hidden mb-6">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-[var(--pc-brand-primary)] via-[var(--pc-brand-blue-500)] to-[var(--pc-brand-accent)]"></div>

                <div class="flex items-center gap-3.5 mb-6 pb-5 border-b border-slate-100">
                    <span class="w-12 h-12 rounded-2xl bg-blue-50 text-[var(--pc-brand-primary)] border border-blue-100 flex items-center justify-center shrink-0 shadow-sm">
                        <x-icon name="search" class="w-6 h-6" />
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('police.tracking.anonymous_title') }}</h2>
                        <p class="text-xs text-slate-500 m-0">{{ __('police.tracking.anonymous_help') }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('police.reports.track.verify') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="track-reference" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            {{ __('police.tracking.reference') }} <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input id="track-reference" name="reference" type="text" required maxlength="24" autocapitalize="characters"
                                   value="{{ old('reference') }}"
                                   placeholder="e.g. PC-PL-THEFT-2026-ABCD"
                                   class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-300 focus:border-[var(--pc-brand-blue-500)] focus:ring-4 focus:ring-[var(--pc-brand-blue-500)]/10 text-sm font-mono font-semibold text-slate-900 uppercase transition-all outline-none">
                            <span class="absolute left-3.5 top-3.5 text-slate-400 pointer-events-none">
                                <x-icon name="clipboard" class="w-5 h-5" />
                            </span>
                        </div>
                    </div>

                    <div>
                        <label for="track-code" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            {{ __('police.tracking.code') }} <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input id="track-code" name="tracking_code" type="text" required maxlength="32" autocomplete="off"
                                   placeholder="Enter the 16-character tracking passcode"
                                   class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-300 focus:border-[var(--pc-brand-blue-500)] focus:ring-4 focus:ring-[var(--pc-brand-blue-500)]/10 text-sm font-mono font-medium text-slate-900 transition-all outline-none">
                            <span class="absolute left-3.5 top-3.5 text-slate-400 pointer-events-none">
                                <x-icon name="key" class="w-5 h-5" />
                            </span>
                        </div>
                        @error('tracking_code')
                            <p class="text-xs font-semibold text-red-600 mt-1.5" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="w-full h-12 rounded-xl bg-gradient-to-r from-[var(--pc-brand-primary)] to-[var(--pc-brand-blue-500)] text-white font-bold text-sm shadow-lg shadow-[var(--pc-brand-primary)]/25 hover:shadow-xl hover:shadow-[var(--pc-brand-primary)]/35 hover:-translate-y-0.5 active:translate-y-0 transition-all flex items-center justify-center gap-2">
                        <x-icon name="shield-check" class="w-4 h-4" />
                        <span>{{ __('police.tracking.submit') }}</span>
                    </button>
                </form>
            </div>

            <!-- Disclaimer Notice -->
            <x-alert type="warning">
                {{ __('police.confirmation.no_outcome_promise') }}
            </x-alert>
        </div>
    </section>
</x-layouts.app>
