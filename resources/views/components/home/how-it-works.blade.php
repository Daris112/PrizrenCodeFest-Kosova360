@php
    $steps = [
        ['icon' => 'clipboard-list', 'title' => 'step_choose', 'text' => 'step_choose_text'],
        ['icon' => 'file-text', 'title' => 'step_submit', 'text' => 'step_submit_text'],
        ['icon' => 'building', 'title' => 'step_review', 'text' => 'step_review_text'],
        ['icon' => 'check', 'title' => 'step_track', 'text' => 'step_track_text'],
    ];
@endphp

<section class="pc-home-section pc-home-steps" aria-labelledby="steps-heading">
    <div class="pc-container">
        <div class="pc-home-section-heading pc-home-section-heading--center">
            <p class="pc-eyebrow">{{ __('home.steps_eyebrow') }}</p>
            <h2 id="steps-heading" class="pc-section-title">{{ __('home.steps_title') }}</h2>
            <p class="pc-description">{{ __('home.steps_intro') }}</p>
        </div>
        <ol class="pc-steps-list">
            @foreach ($steps as $index => $step)
                <li class="pc-step">
                    <span class="pc-step-marker">
                        <x-icon :name="$step['icon']" class="h-5 w-5" />
                        <span class="pc-step-number">{{ $index + 1 }}</span>
                    </span>
                    <h3>{{ __('home.'.$step['title']) }}</h3>
                    <p>{{ __('home.'.$step['text']) }}</p>
                </li>
            @endforeach
        </ol>
        <x-alert type="info" class="pc-responsibility-note">
            {{ __('home.responsibility_note') }}
        </x-alert>
    </div>
</section>
