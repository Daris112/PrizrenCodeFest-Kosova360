<x-layouts.app :title="__('notifications.title')">
    <section class="pc-page py-8 lg:py-14">
        <div class="pc-container max-w-4xl mx-auto px-4 sm:px-6">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('notifications.title')],
            ]" class="mb-6" />

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 mb-8 border-b border-slate-200">
                <div>
                    <p class="pc-eyebrow">{{ __('notifications.eyebrow') }}</p>
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-[var(--pc-brand-dark)] tracking-tight">
                        {{ __('notifications.title') }}
                    </h1>
                    <p class="text-sm text-slate-500 mt-2">
                        {{ __('notifications.description') }}
                    </p>
                </div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <a class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:border-[var(--pc-brand-primary)] hover:text-[var(--pc-brand-primary)] hover:bg-blue-50/50 transition-all flex items-center gap-1.5"
                       href="{{ route('notifications.preferences') }}">
                        <x-icon name="settings" class="w-3.5 h-3.5" />
                        {{ __('notifications.preferences') }}
                    </a>
                    @if ($notifications->contains(fn (array $notification): bool => ! $notification['is_read']))
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-[var(--pc-brand-primary)] transition-colors flex items-center gap-1.5 shadow-sm" type="submit">
                                <x-icon name="check-check" class="w-3.5 h-3.5" />
                                {{ __('notifications.mark_all_read') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="space-y-3.5">
                @forelse ($notifications as $notification)
                    <article class="p-5 rounded-2xl bg-white border border-slate-200/90 shadow-sm hover:shadow-md transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-4 relative overflow-hidden {{ $notification['is_read'] ? 'opacity-85' : 'border-l-4 border-l-[var(--pc-brand-blue-500)] bg-blue-50/20' }}">
                        <div class="flex items-start gap-3.5">
                            <span class="w-10 h-10 rounded-xl {{ $notification['is_read'] ? 'bg-slate-100 text-slate-500' : 'bg-blue-100 text-[var(--pc-brand-primary)]' }} flex items-center justify-center shrink-0 mt-0.5">
                                <x-icon name="bell" class="w-4 h-4" />
                            </span>
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[var(--pc-brand-primary)]">{{ $notification['category'] }}</span>
                                    <span class="text-slate-300">·</span>
                                    <span class="text-xs text-slate-400">{{ $notification['created_at']?->diffForHumans() }}</span>
                                    @if ($notification['reference'])
                                        <span class="text-[11px] font-mono font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                                            {{ $notification['reference'] }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm font-medium text-slate-800 m-0 leading-relaxed">{{ $notification['description'] }}</p>
                                @if ($notification['url'])
                                    <a class="inline-flex items-center gap-1 text-xs font-bold text-[var(--pc-brand-primary)] hover:underline pt-1" href="{{ $notification['url'] }}">
                                        {{ __('notifications.open_related') }} &rarr;
                                    </a>
                                @endif
                            </div>
                        </div>

                        @unless ($notification['is_read'])
                            <form method="POST" action="{{ route('notifications.read', $notification['id']) }}" class="shrink-0">
                                @csrf
                                @method('PATCH')
                                <button class="px-3 py-1.5 rounded-lg border border-slate-200 hover:border-[var(--pc-brand-primary)] hover:text-[var(--pc-brand-primary)] text-xs font-semibold text-slate-600 transition-colors" type="submit">
                                    {{ __('notifications.mark_read') }}
                                </button>
                            </form>
                        @endunless
                    </article>
                @empty
                    <div class="text-center py-16 bg-white rounded-3xl border border-slate-200/90 shadow-sm p-8">
                        <div class="w-14 h-14 rounded-2xl bg-blue-50 text-[var(--pc-brand-primary)] flex items-center justify-center mx-auto mb-4 border border-blue-100">
                            <x-icon name="bell" class="w-7 h-7 opacity-70" />
                        </div>
                        <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('notifications.empty') }}</h2>
                        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">{{ __('notifications.empty_description') }}</p>
                    </div>
                @endforelse
            </div>

            @if ($notifications->hasPages())
                <div class="mt-8">{{ $notifications->links() }}</div>
            @endif
        </div>
    </section>
</x-layouts.app>
