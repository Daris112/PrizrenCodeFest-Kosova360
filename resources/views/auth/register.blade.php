<x-layouts.app :title="__('auth_content.register_title')">
    <section class="pc-page py-8 lg:py-16">
        <div class="pc-container max-w-5xl mx-auto px-4 sm:px-6">
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[640px]">
                
                <!-- Left Brand & Assurance Column -->
                <div class="lg:col-span-5 bg-gradient-to-br from-[var(--pc-brand-dark)] via-[var(--pc-brand-deep)] to-[var(--pc-brand-primary)] p-8 lg:p-10 text-white flex flex-col justify-between relative overflow-hidden">
                    <div class="relative z-10">
                        <x-brand class="relative z-10 mb-8" />

                        <div class="space-y-3 mb-8">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-[var(--pc-brand-accent)] border border-white/15 backdrop-blur-sm">
                                <span class="w-2 h-2 rounded-full bg-[var(--pc-brand-accent)] animate-pulse"></span>
                                {{ __('auth_content.register_banner') }}
                            </span>
                            <h2 class="text-2xl sm:text-3xl font-extrabold text-white leading-tight">
                                {{ __('auth_content.register_heading') }}
                            </h2>
                            <p class="text-sm text-slate-200/90 leading-relaxed">
                                {{ __('auth_content.register_description') }}
                            </p>
                        </div>

                        <!-- Registration Benefits -->
                        <ul class="space-y-3.5 text-xs text-slate-200">
                            <li class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-[var(--pc-brand-accent)] shrink-0">
                                    <x-icon name="check" class="w-3.5 h-3.5" />
                                </span>
                                <span>{{ __('auth_content.register_benefits.0') }}</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-[var(--pc-brand-accent)] shrink-0">
                                    <x-icon name="bell" class="w-3.5 h-3.5" />
                                </span>
                                <span>{{ __('auth_content.register_benefits.1') }}</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-[var(--pc-brand-accent)] shrink-0">
                                    <x-icon name="heart" class="w-3.5 h-3.5" />
                                </span>
                                <span>{{ __('auth_content.register_benefits.2') }}</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Privacy Assurance -->
                    <div class="relative z-10 mt-8 pt-6 border-t border-white/10">
                        <div class="flex items-start gap-2.5 text-xs text-slate-300">
                            <x-icon name="lock" class="w-4 h-4 text-[var(--pc-brand-accent)] shrink-0 mt-0.5" />
                            <span>{{ __('auth_content.privacy_notice') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Right Form Column -->
                <div class="lg:col-span-7 p-8 sm:p-10 lg:p-12 flex flex-col justify-center bg-white">
                    <div class="max-w-md w-full mx-auto">
                        <div class="mb-6">
                            <p class="pc-eyebrow">{{ __('auth_content.eyebrow') }}</p>
                            <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--pc-brand-dark)] tracking-tight">
                                {{ __('auth_content.register_title') }}
                            </h1>
                            <p class="text-sm text-slate-500 mt-2">
                                {{ __('auth_content.register_form_description') }}
                            </p>
                        </div>

                        @if ($errors->any())
                            <x-alert type="danger" :title="__('auth_content.register_error')" class="mb-6">
                                <ul class="list-disc list-inside space-y-1 text-xs">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </x-alert>
                        @endif

                        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
                            @csrf

                            <div>
                                <label for="reg-name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    {{ __('auth_content.name') }} <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <input id="reg-name" name="name" type="text" required autocomplete="name" maxlength="120"
                                           value="{{ old('name') }}"
                                           placeholder="Dardan Berisha"
                                           class="w-full h-11 pl-10 pr-4 rounded-xl border border-slate-300 focus:border-[var(--pc-brand-blue-500)] focus:ring-4 focus:ring-[var(--pc-brand-blue-500)]/10 text-sm font-medium text-slate-900 transition-all outline-none">
                                    <span class="absolute left-3 top-3 text-slate-400 pointer-events-none">
                                        <x-icon name="user" class="w-4 h-4" />
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label for="reg-email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    {{ __('auth_content.email') }} <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <input id="reg-email" name="email" type="email" required autocomplete="email"
                                           value="{{ old('email') }}"
                                           placeholder="citizen@example.test"
                                           class="w-full h-11 pl-10 pr-4 rounded-xl border border-slate-300 focus:border-[var(--pc-brand-blue-500)] focus:ring-4 focus:ring-[var(--pc-brand-blue-500)]/10 text-sm font-medium text-slate-900 transition-all outline-none">
                                    <span class="absolute left-3 top-3 text-slate-400 pointer-events-none">
                                        <x-icon name="mail" class="w-4 h-4" />
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label for="reg-municipality" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    {{ __('auth_content.municipality') }} <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <select id="reg-municipality" name="municipality_id" required autocomplete="address-level2"
                                            class="w-full h-11 pl-10 pr-8 rounded-xl border border-slate-300 focus:border-[var(--pc-brand-blue-500)] focus:ring-4 focus:ring-[var(--pc-brand-blue-500)]/10 text-sm font-medium text-slate-900 transition-all outline-none bg-white">
                                        <option value="">{{ __('auth_content.choose_municipality') }}</option>
                                        @foreach ($municipalities as $municipality)
                                            <option value="{{ $municipality->id }}" @selected(old('municipality_id') == $municipality->id)>
                                                {{ $municipality->nameFor(app()->getLocale()) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span class="absolute left-3 top-3 text-slate-400 pointer-events-none">
                                        <x-icon name="map-pin" class="w-4 h-4" />
                                    </span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="reg-password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                        {{ __('auth_content.password') }} <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <input id="reg-password" name="password" type="password" required autocomplete="new-password"
                                               placeholder="••••••••"
                                               class="w-full h-11 pl-10 pr-4 rounded-xl border border-slate-300 focus:border-[var(--pc-brand-blue-500)] focus:ring-4 focus:ring-[var(--pc-brand-blue-500)]/10 text-sm font-medium text-slate-900 transition-all outline-none">
                                        <span class="absolute left-3 top-3 text-slate-400 pointer-events-none">
                                            <x-icon name="lock" class="w-4 h-4" />
                                        </span>
                                    </div>
                                </div>

                                <div>
                                    <label for="reg-password-confirm" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                        {{ __('auth_content.password_confirmation') }} <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <input id="reg-password-confirm" name="password_confirmation" type="password" required autocomplete="new-password"
                                               placeholder="••••••••"
                                               class="w-full h-11 pl-10 pr-4 rounded-xl border border-slate-300 focus:border-[var(--pc-brand-blue-500)] focus:ring-4 focus:ring-[var(--pc-brand-blue-500)]/10 text-sm font-medium text-slate-900 transition-all outline-none">
                                        <span class="absolute left-3 top-3 text-slate-400 pointer-events-none">
                                            <x-icon name="shield-check" class="w-4 h-4" />
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-2">
                                <button type="submit" class="w-full h-12 rounded-xl bg-gradient-to-r from-[var(--pc-brand-primary)] to-[var(--pc-brand-blue-500)] text-white font-bold text-sm shadow-lg shadow-[var(--pc-brand-primary)]/25 hover:shadow-xl hover:shadow-[var(--pc-brand-primary)]/35 hover:-translate-y-0.5 active:translate-y-0 transition-all flex items-center justify-center gap-2 group">
                                    <span>{{ __('auth_content.register_button') }}</span>
                                    <x-icon name="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                                </button>
                            </div>
                        </form>

                        <div class="mt-6 pt-5 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                            <span>{{ __('auth_content.have_account') }}</span>
                            <a href="{{ route('login') }}" class="font-bold text-[var(--pc-brand-primary)] hover:text-[var(--pc-brand-dark)] hover:underline flex items-center gap-1">
                                {{ __('auth_content.login_link') }} &rarr;
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
</x-layouts.app>
