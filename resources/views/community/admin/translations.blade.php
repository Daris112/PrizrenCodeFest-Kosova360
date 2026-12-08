<x-layouts.dashboard :title="__('language_intelligence.title')" current="language-intelligence.index">
    <div class="mx-auto max-w-6xl space-y-6">
        <header class="rounded-2xl border border-blue-100 bg-gradient-to-br from-white to-blue-50 p-6 shadow-sm sm:p-8">
            <p class="text-xs font-bold uppercase tracking-[.18em] text-blue-700">{{ __('language_intelligence.eyebrow') }}</p>
            <h1 class="mt-2 text-2xl font-bold text-slate-950 sm:text-3xl">{{ __('language_intelligence.title') }}</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">{{ __('language_intelligence.intro') }}</p>
        </header>

        @if (session('success'))<x-alert type="success">{{ session('success') }}</x-alert>@endif

        <form method="GET" action="{{ route('language-intelligence.index') }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
            <label class="text-sm font-medium text-slate-700">{{ __('language_intelligence.source_language') }}
                <select name="source_locale" class="mt-1 block w-full rounded-lg border-slate-300"><option value="">—</option>@foreach ($languages as $code => $language)<option value="{{ $code }}" @selected(($filters['source_locale'] ?? null) === $code)>{{ $language['native_name'] }}</option>@endforeach</select>
            </label>
            <label class="text-sm font-medium text-slate-700">{{ __('language_intelligence.target_language') }}
                <select name="target_locale" class="mt-1 block w-full rounded-lg border-slate-300"><option value="">—</option>@foreach ($languages as $code => $language)<option value="{{ $code }}" @selected(($filters['target_locale'] ?? null) === $code)>{{ $language['native_name'] }}</option>@endforeach</select>
            </label>
            <label class="text-sm font-medium text-slate-700">{{ __('language_intelligence.filter_status') }}
                <select name="status" class="mt-1 block w-full rounded-lg border-slate-300"><option value="">—</option>@foreach (['needs_review', 'failed', 'approved'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ __('language_intelligence.status.'.$status) }}</option>@endforeach</select>
            </label>
            <button class="min-h-10 self-end rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800" type="submit">{{ __('language_intelligence.apply_filters') }}</button>
        </form>

        <section class="space-y-4" aria-label="{{ __('language_intelligence.title') }}">
            @forelse ($translations as $translation)
                @php
                    $isResponse = $translation->content_type === 'community_response';
                    $response = $isResponse ? $responses->get($translation->content_id) : null;
                    $report = $isResponse ? $response?->policeReport : $reports->get($translation->content_id);
                    $sourceText = $isResponse ? $response?->description : match ($translation->field) {
                        'title' => $report?->title,
                        'description' => $report?->description,
                        'public_title' => $report?->public_title,
                        'public_description' => $report?->public_description,
                        default => null,
                    };
                @endphp
                @if ($report)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $report->reference }} · {{ strtoupper($translation->source_locale ?? '??') }} → {{ strtoupper($translation->target_locale) }}</p>
                                <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $report->reference }} · {{ __('language_intelligence.field.'.$translation->field) }}</h2>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $translation->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($translation->status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800') }}">{{ __('language_intelligence.status.'.$translation->status) }}</span>
                        </div>
                        <div class="mt-4 grid gap-4 lg:grid-cols-2">
                            <div class="rounded-xl bg-slate-50 p-4">
                                <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('language_intelligence.original') }}</h3>
                                <p class="mt-2 whitespace-pre-wrap break-words text-sm leading-6 text-slate-800">{{ $sourceText }}</p>
                            </div>
                            <form method="POST" action="{{ route('language-intelligence.approve', $translation) }}" class="rounded-xl border border-blue-100 bg-blue-50/50 p-4">
                                @csrf @method('PATCH')
                                <label class="text-xs font-bold uppercase tracking-wide text-blue-800" for="translated-{{ $translation->id }}">{{ __('language_intelligence.ai_draft') }}</label>
                                <textarea id="translated-{{ $translation->id }}" name="translated_text" rows="5" maxlength="20000" required class="mt-2 block w-full rounded-lg border border-slate-300 bg-white p-3 text-sm leading-6 text-slate-900 focus:border-blue-500 focus:ring-blue-500">{{ old('translated_text', $translation->translated_text ?? $translation->generated_translation) }}</textarea>
                                @error('translated_text')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                                <button class="mt-3 inline-flex min-h-10 items-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2" type="submit">{{ __('language_intelligence.approve') }}</button>
                            </form>
                        </div>
                    </article>
                @endif
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">{{ __('language_intelligence.empty') }}</div>
            @endforelse
        </section>
        {{ $translations->links() }}

        @if (auth()->user()->role === 'municipal_admin')
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-xl font-bold text-slate-950">{{ __('language_intelligence.glossary') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('language_intelligence.glossary_intro') }}</p>
                <form method="POST" action="{{ route('language-intelligence.glossary.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    <label class="text-sm font-medium text-slate-700">{{ __('language_intelligence.source_language') }}
                        <select name="source_locale" required class="mt-1 block w-full rounded-lg border-slate-300">@foreach ($languages as $code => $language)<option value="{{ $code }}">{{ $language['native_name'] }}</option>@endforeach</select>
                    </label>
                    <label class="text-sm font-medium text-slate-700">{{ __('language_intelligence.target_language') }}
                        <select name="target_locale" required class="mt-1 block w-full rounded-lg border-slate-300">@foreach ($languages as $code => $language)<option value="{{ $code }}">{{ $language['native_name'] }}</option>@endforeach</select>
                    </label>
                    <label class="text-sm font-medium text-slate-700">{{ __('language_intelligence.source_term') }}
                        <input name="source_term" maxlength="160" required class="mt-1 block w-full rounded-lg border-slate-300">
                    </label>
                    <label class="text-sm font-medium text-slate-700">{{ __('language_intelligence.translated_term') }}
                        <input name="translated_term" maxlength="160" required class="mt-1 block w-full rounded-lg border-slate-300">
                    </label>
                    <button class="min-h-10 w-fit rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 sm:col-span-2 lg:col-span-4" type="submit">{{ __('language_intelligence.glossary_add') }}</button>
                </form>
                <ul class="mt-5 divide-y divide-slate-100">
                    @foreach ($glossaryTerms as $term)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <span class="text-slate-800">{{ strtoupper($term->source_locale) }} → {{ strtoupper($term->target_locale) }}: <strong>{{ $term->source_term }}</strong> → {{ $term->translated_term }}</span>
                            <form method="POST" action="{{ route('language-intelligence.glossary.toggle', $term) }}">@csrf @method('PATCH')<button class="rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50" type="submit">{{ $term->is_active ? __('language_intelligence.disable') : __('language_intelligence.enable') }}</button></form>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.dashboard>
