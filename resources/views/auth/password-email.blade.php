<x-layouts.app :title="__('auth_content.recovery_title')">
    <section class="pc-page py-10 lg:py-16">
        <div class="pc-container max-w-xl mx-auto px-4 sm:px-6">
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl p-8 sm:p-10 relative overflow-hidden">
                <!-- Top accent line -->
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-[var(--pc-brand-primary)] via-[var(--pc-brand-blue-500)] to-[var(--pc-brand-accent)]"></div>

                <div class="mb-6">
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-[var(--pc-brand-primary)] border border-blue-100 flex items-center justify-center mb-4 shadow-sm">
                        <x-icon name="key" class="w-6 h-6" />
                    </div>
                    <p class="pc-eyebrow">{{ __('auth_content.recovery_eyebrow') }}</p>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--pc-brand-dark)] tracking-tight">
                        {{ __('auth_content.recovery_title') }}
                    </h1>
                    <p class="text-sm text-slate-500 mt-2 leading-relaxed">
                        {{ __('auth_content.recovery_description') }}
                    </p>
                </div>

                @if (session('success'))
                    <x-alert type="success" class="mb-6">
                        {{ session('success') }}
                    </x-alert>
                @endif

                @if ($errors->any())
                    <x-alert type="danger" class="mb-6">
                        {{ $errors->first() }}
                    </x-alert>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="recovery-email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            {{ __('auth_content.email') }} <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input id="recovery-email" name="email" type="email" required autocomplete="email"
                                   value="{{ old('email') }}"
                                   placeholder="citizen@example.test"
                                   class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-300 focus:border-[var(--pc-brand-blue-500)] focus:ring-4 focus:ring-[var(--pc-brand-blue-500)]/10 text-sm font-medium text-slate-900 transition-all outline-none">
                            <span class="absolute left-3.5 top-3.5 text-slate-400 pointer-events-none">
                                <x-icon name="mail" class="w-5 h-5" />
                            </span>
                        </div>
                    </div>

                    <button type="submit" class="w-full h-12 rounded-xl bg-gradient-to-r from-[var(--pc-brand-primary)] to-[var(--pc-brand-blue-500)] text-white font-bold text-sm shadow-lg shadow-[var(--pc-brand-primary)]/25 hover:shadow-xl hover:shadow-[var(--pc-brand-primary)]/35 hover:-translate-y-0.5 active:translate-y-0 transition-all flex items-center justify-center gap-2">
                        <span>{{ __('auth_content.send_reset_link') }}</span>
                        <x-icon name="arrow-right" class="w-4 h-4" />
                    </button>
                </form>

                <div class="mt-8 pt-6 border-t border-slate-100 text-center">
                    <a href="{{ route('login') }}" class="text-xs font-bold text-[var(--pc-brand-primary)] hover:text-[var(--pc-brand-dark)] hover:underline inline-flex items-center gap-1.5">
                        <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                        {{ __('auth_content.back_to_sign_in') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
