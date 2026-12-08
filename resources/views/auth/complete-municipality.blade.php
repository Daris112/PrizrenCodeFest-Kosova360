<x-layouts.app :title="__('police.auth.complete_municipality_title')">
    <section class="pc-page py-10 lg:py-16">
        <div class="pc-container max-w-xl mx-auto px-4 sm:px-6">
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl p-8 sm:p-10 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-[var(--pc-brand-primary)] via-[var(--pc-brand-blue-500)] to-[var(--pc-brand-accent)]"></div>

                <div class="mb-6">
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-[var(--pc-brand-primary)] border border-blue-100 flex items-center justify-center mb-4 shadow-sm">
                        <x-icon name="map-pin" class="w-6 h-6" />
                    </div>
                    <p class="pc-eyebrow">{{ __('police.auth.eyebrow') }}</p>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--pc-brand-dark)] tracking-tight">
                        {{ __('police.auth.complete_municipality_title') }}
                    </h1>
                    <p class="text-sm text-slate-500 mt-2 leading-relaxed">
                        {{ __('police.auth.complete_municipality_description') }}
                    </p>
                </div>

                @if ($errors->any())
                    <x-alert type="danger" class="mb-6">
                        {{ $errors->first() }}
                    </x-alert>
                @endif

                <form method="POST" action="{{ route('account.complete.municipality.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="complete-municipality" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            {{ __('police.auth.municipality') }} <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <select id="complete-municipality" name="municipality_id" required autocomplete="address-level2"
                                    class="w-full h-12 pl-11 pr-8 rounded-xl border border-slate-300 focus:border-[var(--pc-brand-blue-500)] focus:ring-4 focus:ring-[var(--pc-brand-blue-500)]/10 text-sm font-medium text-slate-900 transition-all outline-none bg-white">
                                <option value="">{{ __('police.auth.municipality_placeholder') }}</option>
                                @foreach ($municipalities as $municipality)
                                    <option value="{{ $municipality->id }}" @selected(old('municipality_id') == $municipality->id)>
                                        {{ $municipality->nameFor(app()->getLocale()) }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="absolute left-3.5 top-3.5 text-slate-400 pointer-events-none">
                                <x-icon name="map-pin" class="w-5 h-5" />
                            </span>
                        </div>
                    </div>

                    <button type="submit" class="w-full h-12 rounded-xl bg-gradient-to-r from-[var(--pc-brand-primary)] to-[var(--pc-brand-blue-500)] text-white font-bold text-sm shadow-lg shadow-[var(--pc-brand-primary)]/25 hover:shadow-xl hover:shadow-[var(--pc-brand-primary)]/35 hover:-translate-y-0.5 active:translate-y-0 transition-all flex items-center justify-center gap-2">
                        <span>{{ __('police.auth.municipality_save') }}</span>
                        <x-icon name="arrow-right" class="w-4 h-4" />
                    </button>
                </form>
            </div>
        </div>
    </section>
</x-layouts.app>
