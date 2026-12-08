<x-layouts.app :title="__('auth_content.login_title')">
    <section class="pc-page py-8 lg:py-16">
        <div class="pc-container max-w-5xl mx-auto px-4 sm:px-6">
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[600px]">
                
                <!-- Left Brand & Assurance Column -->
                <div class="lg:col-span-5 bg-gradient-to-br from-[var(--pc-brand-dark)] via-[var(--pc-brand-deep)] to-[var(--pc-brand-primary)] p-8 lg:p-10 text-white flex flex-col justify-between relative overflow-hidden">
                    <div class="relative z-10">
                        <x-brand class="relative z-10 mb-8" />

                        <div class="space-y-3 mb-8">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-[var(--pc-brand-accent)] border border-white/15 backdrop-blur-sm">
                                <span class="w-2 h-2 rounded-full bg-[var(--pc-brand-accent)] animate-pulse"></span>
                                {{ __('auth_content.login_banner') }}
                            </span>
                            <h2 class="text-2xl sm:text-3xl font-extrabold text-white leading-tight">
                                {{ __('auth_content.login_heading') }}
                            </h2>
                            <p class="text-sm text-slate-200/90 leading-relaxed">
                                {{ __('auth_content.login_intro') }}
                            </p>
                        </div>

                        <!-- Trust Pillars -->
                        <ul class="space-y-3.5 text-xs text-slate-200">
                            <li class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-[var(--pc-brand-accent)] shrink-0">
                                    <x-icon name="shield-check" class="w-3.5 h-3.5" />
                                </span>
                                <span>{{ __('auth_content.login_benefits.0') }}</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-[var(--pc-brand-accent)] shrink-0">
                                    <x-icon name="map-pin" class="w-3.5 h-3.5" />
                                </span>
                                <span>{{ __('auth_content.login_benefits.1') }}</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-[var(--pc-brand-accent)] shrink-0">
                                    <x-icon name="lock" class="w-3.5 h-3.5" />
                                </span>
                                <span>{{ __('auth_content.login_benefits.2') }}</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Emergency Hotline Card -->
                    <div class="relative z-10 mt-8 pt-6 border-t border-white/10">
                        <div class="p-3.5 rounded-xl bg-black/25 border border-white/10 text-xs">
                            <p class="font-bold text-amber-300 flex items-center gap-1.5 mb-1">
                                <x-icon name="alert-triangle" class="w-4 h-4 text-amber-400" />
                                {{ __('auth_content.emergency_heading') }}
                            </p>
                            <p class="text-slate-300 m-0">
                                {{ __('auth_content.emergency_text', ['police' => '192', 'general' => '112']) }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Right Form Column -->
                <div class="lg:col-span-7 p-8 sm:p-10 lg:p-12 flex flex-col justify-center bg-white">
                    <div class="max-w-md w-full mx-auto">
                        <div class="mb-8">
                            <p class="pc-eyebrow">{{ __('auth_content.eyebrow') }}</p>
                            <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--pc-brand-dark)] tracking-tight">
                                {{ __('auth_content.login_title') }}
                            </h1>
                            <p class="text-sm text-slate-500 mt-2">
                                {{ __('auth_content.login_description') }}
                            </p>
                        </div>

                        @if (session('status'))
                            <x-alert type="success" class="mb-6">
                                {{ session('status') }}
                            </x-alert>
                        @endif

                        @if ($errors->any())
                            <x-alert type="danger" :title="__('auth_content.login_error')" class="mb-6">
                                {{ $errors->first() }}
                            </x-alert>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                            @csrf

                            <div>
                                <label for="login-email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    {{ __('auth_content.login_identifier') }} <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <input id="login-email" name="email" type="text" required autocomplete="username"
                                           value="{{ old('email') }}"
                                           placeholder="{{ __('auth_content.login_identifier') }}"
                                           class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-300 focus:border-[var(--pc-brand-blue-500)] focus:ring-4 focus:ring-[var(--pc-brand-blue-500)]/10 text-sm font-medium text-slate-900 transition-all outline-none">
                                    <span class="absolute left-3.5 top-3.5 text-slate-400 pointer-events-none">
                                        <x-icon name="user" class="w-5 h-5" />
                                    </span>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="login-password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                        {{ __('auth_content.password') }} <span class="text-red-500">*</span>
                                    </label>
                                    @if (Route::has('password.request'))
                                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[var(--pc-brand-primary)] hover:underline">
                                            {{ __('auth_content.forgot_password') }}
                                        </a>
                                    @endif
                                </div>
                                <div class="relative">
                                    <input id="login-password" name="password" type="password" required autocomplete="current-password"
                                           placeholder="••••••••"
                                           class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-300 focus:border-[var(--pc-brand-blue-500)] focus:ring-4 focus:ring-[var(--pc-brand-blue-500)]/10 text-sm font-medium text-slate-900 transition-all outline-none">
                                    <span class="absolute left-3.5 top-3.5 text-slate-400 pointer-events-none">
                                        <x-icon name="lock" class="w-5 h-5" />
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-1">
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-slate-300 text-[var(--pc-brand-primary)] focus:ring-[var(--pc-brand-blue-500)]">
                                    <span class="text-xs font-medium text-slate-600 select-none">{{ __('auth_content.remember') }}</span>
                                </label>
                            </div>

                            <button type="submit" class="w-full h-12 rounded-xl bg-gradient-to-r from-[var(--pc-brand-primary)] to-[var(--pc-brand-blue-500)] text-white font-bold text-sm shadow-lg shadow-[var(--pc-brand-primary)]/25 hover:shadow-xl hover:shadow-[var(--pc-brand-primary)]/35 hover:-translate-y-0.5 active:translate-y-0 transition-all flex items-center justify-center gap-2 group">
                                <span>{{ __('auth_content.login_button') }}</span>
                                <x-icon name="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                            </button>
                        </form>

                        <div class="mt-8 pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                            <span>{{ __('auth_content.no_account') }}</span>
                            <a href="{{ route('register') }}" class="font-bold text-[var(--pc-brand-primary)] hover:text-[var(--pc-brand-dark)] hover:underline flex items-center gap-1">
                                {{ __('auth_content.register_link') }} &rarr;
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
</x-layouts.app>
