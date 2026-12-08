@props([
    'report',
    'municipality' => null,
    'locality' => null,
    'address' => null,
])

@php
    $latitude = $report->latitude;
    $longitude = $report->longitude;
    $hasAnyCoordinate = filled($latitude) || filled($longitude);
    $hasValidCoordinates = is_numeric($latitude)
        && is_numeric($longitude)
        && is_finite((float) $latitude)
        && is_finite((float) $longitude)
        && (float) $latitude >= -90
        && (float) $latitude <= 90
        && (float) $longitude >= -180
        && (float) $longitude <= 180;
    $municipality = filled($municipality)
        ? $municipality
        : $report->municipalityNameFor(app()->getLocale());
    $locality = filled($locality) ? $locality : ($report->locality_text ?: $report->locality?->name);
    $address = $address ?? collect([$report->street_name, $report->location_description])->filter()->implode(', ');
@endphp

<section class="pc-exact-location" aria-labelledby="exact-report-location-title">
    <div class="pc-exact-location__heading">
        <div>
            <p class="pc-eyebrow">{{ $report->reference }}</p>
            <h2 id="exact-report-location-title">{{ __('report_location.title') }}</h2>
        </div>
        <span class="pc-exact-location__pin" aria-hidden="true"><x-icon name="map-pin" class="h-5 w-5" /></span>
    </div>

    @if ($hasValidCoordinates)
        <div
            class="pc-exact-location__map"
            data-report-location-map
            data-latitude="{{ $latitude }}"
            data-longitude="{{ $longitude }}"
            data-marker-label="{{ __('report_location.marker', ['reference' => $report->reference]) }}"
            data-zoom-in="{{ __('report_location.zoom_in') }}"
            data-zoom-out="{{ __('report_location.zoom_out') }}"
            data-zoom="17"
            role="application"
            aria-label="{{ __('report_location.map_label') }}"
        ></div>
    @else
        <p class="pc-exact-location__notice" role="status">
            {{ $hasAnyCoordinate ? __('report_location.invalid') : __('report_location.unavailable') }}
        </p>
    @endif

    <dl class="pc-exact-location__details">
        @if (filled($latitude))
            <div><dt>{{ __('report_location.latitude') }}</dt><dd>{{ $latitude }}</dd></div>
        @endif
        @if (filled($longitude))
            <div><dt>{{ __('report_location.longitude') }}</dt><dd>{{ $longitude }}</dd></div>
        @endif
        @if (filled($municipality))
            <div><dt>{{ __('report_location.municipality') }}</dt><dd>{{ $municipality }}</dd></div>
        @endif
        @if (filled($locality))
            <div><dt>{{ __('report_location.locality') }}</dt><dd>{{ $locality }}</dd></div>
        @endif
        @if (filled($address))
            <div class="pc-exact-location__details-address"><dt>{{ __('report_location.address') }}</dt><dd>{{ $address }}</dd></div>
        @endif
    </dl>
</section>
