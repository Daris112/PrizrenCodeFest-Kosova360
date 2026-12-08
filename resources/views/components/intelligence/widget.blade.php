@php
    $user = auth()->user();
    $available = (bool) config('ai.enabled')
        && config('ai.provider') === 'openai'
        && filled(config('ai.openai.api_key'))
        && in_array('civic_assistant_chat', config('ai.gateway.enabled_operations', []), true)
        && config('ai.quota_ledger_provisioned', false) === true
        && config('ai.quota_rollback_risk_accepted', false) === true;
    $conversation = request()->session()->get('police_connect_intelligence', []);
    if (($conversation['owner'] ?? null) !== $user?->id
        || now()->timestamp - (int) ($conversation['started_at'] ?? 0) > max(1, (int) config('ai.retention_minutes', 120)) * 60) {
        $conversation = ['owner' => $user?->id, 'started_at' => now()->timestamp, 'messages' => []];
        request()->session()->put('police_connect_intelligence', $conversation);
    }
@endphp
<div class="pc-intelligence-widget" data-intelligence-widget>
    <button class="pc-intelligence-launcher" type="button" aria-label="{{ __('intelligence.open') }}" aria-controls="pc-intelligence-panel" aria-expanded="false" data-intelligence-open>
        <x-icon name="sparkles" />
        <span>{{ __('intelligence.assistant_label') }}</span>
    </button>
    <section class="pc-intelligence-panel" id="pc-intelligence-panel" aria-label="{{ __('intelligence.assistant_label') }}" data-intelligence-panel hidden>
        <x-intelligence.chat :messages="$conversation['messages'] ?? []" :categories="[]" :municipalities="[]" :default-municipality="$user?->role === 'citizen' ? $user->municipality_id : null" :available="$available" mode="widget" />
    </section>
</div>
