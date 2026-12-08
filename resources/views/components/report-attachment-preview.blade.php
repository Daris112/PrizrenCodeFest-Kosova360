@props(['attachment', 'previewUrl', 'downloadUrl'])

@php
    $isPreviewableImage = in_array(strtolower($attachment->mime_type), ['image/jpeg', 'image/png', 'image/webp'], true);
    $isPreviewableVideo = in_array(strtolower($attachment->mime_type), ['video/mp4', 'video/quicktime'], true);
@endphp

<figure class="pc-report-attachment">
    @if ($isPreviewableImage)
        <div class="pc-report-attachment__image-frame" data-report-attachment-frame>
            <a href="{{ $previewUrl }}" target="_blank" rel="noopener" aria-label="{{ __('report_attachments.open_full_size') }}: {{ $attachment->original_name }}" data-report-attachment-image-link>
                <img src="{{ $previewUrl }}" alt="{{ $attachment->original_name }}" loading="lazy" data-report-attachment-image>
            </a>
            <p class="pc-report-attachment__fallback" role="status" hidden data-report-attachment-fallback>{{ __('report_attachments.preview_unavailable') }}</p>
        </div>
    @elseif ($isPreviewableVideo)
        <div class="pc-report-attachment__video-frame">
            <video controls preload="metadata" playsinline src="{{ $previewUrl }}">
                {{ __('report_attachments.video_unavailable') }}
            </video>
        </div>
    @else
        <div class="pc-report-attachment__unsupported" role="status">
            <x-icon name="file-text" class="h-5 w-5" />
            <span>{{ __('report_attachments.preview_not_supported') }}</span>
        </div>
    @endif

    <figcaption class="pc-report-attachment__caption">
        <span class="pc-report-attachment__name" title="{{ $attachment->original_name }}">{{ $attachment->original_name }}</span>
        <span class="pc-report-attachment__size">{{ number_format($attachment->size / 1024, 1) }} KB</span>
        <span class="pc-report-attachment__actions">
            @if ($isPreviewableImage)
                <a href="{{ $previewUrl }}" target="_blank" rel="noopener">{{ __('report_attachments.open_full_size') }}</a>
            @elseif ($isPreviewableVideo)
                <a href="{{ $previewUrl }}">{{ __('report_attachments.play_video') }}</a>
            @endif
            <a href="{{ $downloadUrl }}" download>{{ __('report_attachments.download') }}</a>
        </span>
    </figcaption>
</figure>

@if ($isPreviewableImage)
    @pushOnce('scripts')
        <script>
            document.addEventListener('error', (event) => {
                const image = event.target;
                if (!(image instanceof HTMLImageElement) || !image.matches('[data-report-attachment-image]')) {
                    return;
                }

                image.closest('[data-report-attachment-frame]').querySelector('[data-report-attachment-image-link]').hidden = true;
                image.closest('[data-report-attachment-frame]').querySelector('[data-report-attachment-fallback]').hidden = false;
            }, true);
        </script>
    @endPushOnce
@endif
