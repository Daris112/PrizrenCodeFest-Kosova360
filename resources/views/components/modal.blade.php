@props(['id', 'title'])

<dialog id="{{ $id }}" class="pc-modal" aria-labelledby="{{ $id }}-title" {{ $attributes }}>
    <div class="pc-modal-content">
        <header class="pc-modal-header">
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            <x-icon-button icon="x" label="Close dialog" data-modal-close />
        </header>
        {{ $slot }}
    </div>
</dialog>
