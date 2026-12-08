@props([
    'currentPage',
    'lastPage',
    'previousUrl' => null,
    'nextUrl' => null,
    'label' => 'Results',
])

<nav class="pc-pagination" aria-label="Pagination">
    <span>{{ $label }} · Page {{ $currentPage }} of {{ $lastPage }}</span>
    <div class="pc-pagination-controls">
        @if ($previousUrl)
            <x-button :href="$previousUrl" variant="outline" size="sm" aria-label="Previous page">
                <x-icon name="chevron-left" class="h-4 w-4" />
                Previous
            </x-button>
        @else
            <x-button type="button" variant="outline" size="sm" disabled aria-label="Previous page">
                <x-icon name="chevron-left" class="h-4 w-4" />
                Previous
            </x-button>
        @endif

        @if ($nextUrl)
            <x-button :href="$nextUrl" variant="outline" size="sm" aria-label="Next page">
                Next
                <x-icon name="chevron-right" class="h-4 w-4" />
            </x-button>
        @else
            <x-button type="button" variant="outline" size="sm" disabled aria-label="Next page">
                Next
                <x-icon name="chevron-right" class="h-4 w-4" />
            </x-button>
        @endif
    </div>
</nav>
