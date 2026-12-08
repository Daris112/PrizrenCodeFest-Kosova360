@props([
    'title',
    'description',
    'icon' => 'file-text',
    'id' => null,
])

@php($titleId = $id ?? 'empty-state-title-'.\Illuminate\Support\Str::uuid())

<section {{ $attributes->class(['pc-empty-state']) }} aria-labelledby="{{ $titleId }}">
    <span class="pc-empty-state-icon">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <h3 id="{{ $titleId }}">{{ $title }}</h3>
    <p>{{ $description }}</p>
    @if (isset($action) && $action->isNotEmpty())
        <div>{{ $action }}</div>
    @endif
</section>
