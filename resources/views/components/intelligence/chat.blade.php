@props(['messages' => [], 'categories' => [], 'municipalities' => [], 'defaultMunicipality' => null, 'available' => false, 'mode' => 'widget'])

<div class="pc-intelligence-chat pc-intelligence-chat--{{ $mode }}" data-intelligence-chat
     data-send-url="{{ route('intelligence.messages.store') }}" data-clear-url="{{ route('intelligence.clear') }}"
     data-handoff-url="{{ route('intelligence.draft.handoff') }}" data-csrf="{{ csrf_token() }}"
     data-available="{{ $available ? 'true' : 'false' }}" data-default-municipality="{{ $defaultMunicipality ?? '' }}"
     data-categories="{{ json_encode($categories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
     data-municipalities="{{ json_encode($municipalities, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
     data-copy-error="{{ __('intelligence.error') }}" data-copy-typing="{{ __('intelligence.typing') }}"
     data-copy-retry="{{ __('intelligence.retry') }}"
     data-copy-empty-title="{{ __('intelligence.empty_title') }}" data-copy-empty-text="{{ __('intelligence.empty_text') }}"
     data-copy-clear-confirm="{{ __('intelligence.clear_confirm') }}" data-copy-you="{{ __('intelligence.citizen_label') }}"
     data-copy-assistant="{{ __('intelligence.assistant_label') }}" data-copy-draft-title="{{ __('intelligence.draft_title') }}"
     data-copy-draft-notice="{{ __('intelligence.draft_notice') }}" data-copy-category="{{ __('intelligence.category') }}"
     data-copy-subcategory="{{ __('intelligence.subcategory') }}" data-copy-title="{{ __('intelligence.title') }}"
     data-copy-description="{{ __('intelligence.description_field') }}" data-copy-municipality="{{ __('intelligence.municipality') }}"
     data-copy-choose-municipality="{{ __('intelligence.choose_municipality') }}" data-copy-locality="{{ __('intelligence.locality') }}"
     data-copy-missing="{{ __('intelligence.missing') }}" data-copy-handoff="{{ __('intelligence.handoff') }}"
     data-copy-handoff-login="{{ __('intelligence.handoff_login') }}"
     data-copy-unavailable="{{ __('intelligence.unavailable') }}">
    <header class="pc-intelligence-chat-header">
        <div class="pc-intelligence-avatar" aria-hidden="true"><x-icon name="sparkles" /></div>
        <div class="pc-intelligence-chat-heading">
            <strong>{{ __('intelligence.brand') }}</strong>
            <span>{{ __('intelligence.description') }}</span>
        </div>
        <button class="pc-intelligence-reset" type="button" aria-label="{{ __('intelligence.new') }}" title="{{ __('intelligence.new') }}" data-intelligence-reset><x-icon name="refresh" /></button>
        @if ($mode === 'widget')
            <button class="pc-intelligence-close" type="button" aria-label="{{ __('intelligence.close') }}" data-intelligence-close>×</button>
        @endif
    </header>
    <aside class="pc-intelligence-disclosure" role="note">{{ __('intelligence.ai_notice') }}</aside>
    <div class="pc-intelligence-transcript" role="log" aria-live="polite" aria-relevant="additions text" data-intelligence-transcript>
        @forelse ($messages as $message)
            <article class="pc-intelligence-message pc-intelligence-message--{{ $message['role'] === 'user' ? 'user' : 'assistant' }}">
                <span class="pc-intelligence-message-author">{{ $message['role'] === 'user' ? __('intelligence.citizen_label') : __('intelligence.assistant_label') }}</span>
                <p>{{ $message['content'] }}</p>
                <time datetime="{{ $message['time'] }}">{{ \Illuminate\Support\Carbon::parse($message['time'])->format('H:i') }}</time>
            </article>
        @empty
            <div class="pc-intelligence-empty" data-intelligence-empty>
                <span class="pc-intelligence-empty-mark"><x-icon name="sparkles" /></span>
                <h2>{{ __('intelligence.empty_title') }}</h2>
                <p>{{ __('intelligence.empty_text') }}</p>
                <div class="pc-intelligence-suggestions">
                    @foreach (__('intelligence.suggestions') as $suggestion)
                        <button type="button" data-intelligence-suggestion="{{ $suggestion }}">{{ $suggestion }}</button>
                    @endforeach
                </div>
            </div>
        @endforelse
    </div>
    <p class="pc-intelligence-status" role="status" aria-live="polite" data-intelligence-status>{{ $available ? '' : __('intelligence.unavailable') }}</p>
    <form class="pc-intelligence-compose" data-intelligence-form>
        <label class="sr-only" for="{{ $mode }}-intelligence-input">{{ __('intelligence.input_label') }}</label>
        <textarea id="{{ $mode }}-intelligence-input" rows="2" maxlength="3000" placeholder="{{ __('intelligence.input_placeholder') }}" data-intelligence-input></textarea>
        <button class="pc-intelligence-send" type="submit" aria-label="{{ __('intelligence.send') }}" @disabled(! $available) data-intelligence-send><x-icon name="arrow-up" /></button>
    </form>
</div>
