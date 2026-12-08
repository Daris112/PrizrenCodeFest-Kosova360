@props(['items' => []])

<nav class="pc-breadcrumbs" aria-label="Breadcrumb">
    <ol>
        @foreach ($items as $item)
            @php($isCurrent = ($item['current'] ?? false) || $loop->last)
            <li>
                @if (!$loop->first)
                    <x-icon name="chevron-right" class="h-4 w-4" />
                @endif
                @if (!$isCurrent && !empty($item['href']))
                    <a href="{{ $item['href'] }}">{{ $item['label'] }}</a>
                @else
                    <span @if ($isCurrent) aria-current="page" @endif>{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
