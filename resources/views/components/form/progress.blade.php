@props(['steps', 'currentStep' => 1])

@php
    $stepCount = count($steps);
    $currentStep = $stepCount > 0 ? max(1, min($currentStep, $stepCount)) : 0;
    $percent = $stepCount > 0 ? (int) round($currentStep / $stepCount * 100) : 0;
@endphp

<div class="pc-progress" role="group" aria-label="{{ __('community_ui.form_progress') }}">
    <div class="pc-progress-bar" role="progressbar" aria-label="{{ __('community_ui.progress') }}" aria-valuemin="0"
         aria-valuemax="{{ $stepCount }}" aria-valuenow="{{ $currentStep }}"
         aria-valuetext="{{ __('community_ui.step_of', ['step' => $currentStep, 'total' => $stepCount]) }}">
        <span style="width: {{ $percent }}%"></span>
    </div>
    <ol class="pc-progress-steps" style="--pc-step-count: {{ max($stepCount, 1) }}">
        @foreach ($steps as $index => $step)
            @php($position = $index + 1)
            @php($state = $position < $currentStep ? 'complete' : ($position === $currentStep ? 'current' : 'pending'))
            <li class="pc-progress-step pc-progress-step--{{ $state }}"
                @if ($position === $currentStep) aria-current="step" @endif>
                <span class="pc-progress-step-marker" aria-hidden="true">
                    @if ($state === 'complete')
                        <x-icon name="check" class="h-4 w-4" />
                    @else
                        {{ $position }}
                    @endif
                </span>
                <span>{{ $step }}</span>
            </li>
        @endforeach
    </ol>
</div>
