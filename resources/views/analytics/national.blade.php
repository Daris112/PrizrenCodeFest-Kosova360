<x-layouts.dashboard :title="__('analytics.national_title')">
    <x-slot name="current">reporting-intelligence.national</x-slot>
    @include('analytics.partials.dashboard', ['national' => true, 'scope' => 'all'])
</x-layouts.dashboard>
