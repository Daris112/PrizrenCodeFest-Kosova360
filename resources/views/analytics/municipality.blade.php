<x-layouts.dashboard :title="__('analytics.title')">
    <x-slot name="current">reporting-intelligence.municipality</x-slot>
    @include('analytics.partials.dashboard', ['national' => false, 'scope' => $scope])
</x-layouts.dashboard>
