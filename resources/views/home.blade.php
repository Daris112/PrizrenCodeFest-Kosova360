<x-layouts.app :title="__('navigation.home')" :description="__('home.meta_description')" current="home">
    <x-home.hero />
    <x-home.platform-systems />
    <x-home.how-it-works />
    <x-home.impact />
    <x-home.together />
    <x-home.map-preview :municipalities="$municipalities" />
    <x-home.announcements :announcements="$announcements" />
    <x-home.statistics :platform-stats="$platformStats" />
    <x-home.trust />

    <x-slot:footer>
        <x-home.footer />
    </x-slot:footer>
</x-layouts.app>
