@props(['report', 'canInvalidate' => false, 'routePrefix'])

@php
    $isCommunity = $report->report_type === \App\Models\PoliceReport::REPORT_TYPE_COMMUNITY;
    $invalidStatus = $isCommunity
        ? \App\Models\PoliceReport::COMMUNITY_STATUS_INVALID
        : \App\Models\PoliceReport::STATUS_INVALID;
    $isInvalid = $report->status === $invalidStatus;
    $action = $isInvalid ? 'restore-validity' : 'invalidate';
@endphp

@if ($canInvalidate)
    <section class="pc-report-moderation pc-card" aria-labelledby="report-validity-heading">
        <h2 id="report-validity-heading">{{ __('report_moderation.panel_title') }}</h2>
        <form method="POST" action="{{ route($routePrefix.'.'.$action, ['report' => $report->reference]) }}">
            @csrf
            <label for="report-validity-reason">{{ __('report_moderation.reason') }}</label>
            <textarea id="report-validity-reason" name="reason" required minlength="10" maxlength="1000" rows="3" class="pc-input">{{ old('reason') }}</textarea>
            <p class="pc-helper">{{ __('report_moderation.reason_help') }}</p>
            @error('reason')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
            @if ($isInvalid)
                <label class="pc-report-moderation__confirmation">
                    <input type="checkbox" name="confirm_restoration" value="1" required>
                    <span>{{ __('report_moderation.confirm_restoration') }}</span>
                </label>
                @error('confirm_restoration')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                <button type="submit" class="pc-btn pc-btn--outline">{{ __('report_moderation.restore_button') }}</button>
            @else
                <label class="pc-report-moderation__confirmation">
                    <input type="checkbox" name="confirm_invalidation" value="1" required>
                    <span>{{ __('report_moderation.confirm_invalidation') }}</span>
                </label>
                @error('confirm_invalidation')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                <button type="submit" class="pc-btn pc-btn--danger">{{ __('report_moderation.invalidate_button') }}</button>
            @endif
        </form>
    </section>
@endif
