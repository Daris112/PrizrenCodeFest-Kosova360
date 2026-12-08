<x-layouts.app :title="__('notifications.preferences')">
    <section class="pc-page py-8 lg:py-14">
        <div class="pc-container max-w-2xl mx-auto px-4 sm:px-6">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('notifications.title'), 'href' => route('notifications.index')],
                ['label' => __('notifications.preferences')],
            ]" class="mb-6" />

            <div class="mb-8">
                <p class="pc-eyebrow">{{ __('notifications.eyebrow') }}</p>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-[var(--pc-brand-dark)] tracking-tight">
                    {{ __('notifications.preferences') }}
                </h1>
                <p class="text-sm text-slate-500 mt-2">
                    {{ __('report_response_email.preferences_description') }}
                </p>
            </div>

            @if ($errors->has('preferences'))
                <x-alert type="warning" class="mb-6">{{ $errors->first('preferences') }}</x-alert>
            @endif
            @if (session('success'))
                <x-alert type="success" class="mb-6">{{ session('success') }}</x-alert>
            @endif

            <form method="POST" action="{{ route('notifications.preferences.update') }}" class="bg-white rounded-3xl border border-slate-200/90 shadow-xl p-8 sm:p-10 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-[var(--pc-brand-primary)] via-[var(--pc-brand-blue-500)] to-[var(--pc-brand-accent)]"></div>
                @csrf
                @method('PUT')

                <div class="space-y-3.5 mb-8">
                    @foreach (['police_reports', 'community_reports', 'report_response_emails', 'volunteering', 'projects', 'announcements'] as $category)
                        <label class="flex items-center justify-between p-4 rounded-2xl border border-slate-200 hover:border-[var(--pc-brand-blue-500)] hover:bg-blue-50/20 transition-all cursor-pointer group">
                            <div class="pr-4">
                            <strong class="block text-sm font-bold text-slate-900 group-hover:text-[var(--pc-brand-primary)]">{{ $category === 'report_response_emails' ? __('report_response_email.preference_label') : __('notifications.categories.'.$category) }}</strong>
                            <small class="block text-xs text-slate-500 mt-0.5">{{ $category === 'report_response_emails' ? __('report_response_email.preference_help') : __('notifications.preference_help.'.$category) }}</small>
                            </div>
                            <input type="hidden" name="preferences[{{ $category }}]" value="0">
                            <input type="checkbox" name="preferences[{{ $category }}]" value="1"
                                   class="w-5 h-5 rounded-md border-slate-300 text-[var(--pc-brand-primary)] focus:ring-[var(--pc-brand-blue-500)] cursor-pointer"
                                   @checked($preferences[$category] ?? true)>
                        </label>
                    @endforeach
                </div>

                <div class="space-y-1 text-xs text-slate-400 mb-6">
                    @unless ($emailDeliveryConfigured)
                        <p class="m-0">{{ __('report_response_email.email_unavailable') }}</p>
                    @endunless
                    @unless ($preferencesReady)
                        <p class="m-0 text-amber-600 font-semibold">{{ __('notifications.migration_required') }}</p>
                    @endunless
                </div>

                <div class="flex items-center gap-3 pt-6 border-t border-slate-100">
                    <button class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-[var(--pc-brand-primary)] to-[var(--pc-brand-blue-500)] text-white font-bold text-sm shadow-md hover:shadow-lg transition-all"
                            type="submit" @disabled(! $preferencesReady)>
                        {{ __('notifications.save_preferences') }}
                    </button>
                    <a class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition-colors"
                       href="{{ route('notifications.index') }}">
                        {{ __('notifications.back') }}
                    </a>
                </div>
            </form>
        </div>
    </section>
</x-layouts.app>
