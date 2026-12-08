<x-layouts.app :title="__('community.announcements.create')" current="community.index">
    <section class="pc-section">
        <div class="pc-container pc-community-form-page">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('community.announcements.title'), 'href' => route('community.announcements.index')],
                ['label' => __('community.announcements.create')],
            ]" />
            <h1 class="pc-page-title">{{ __('community.announcements.create') }}</h1>
            <form method="POST" action="{{ route('community.announcements.store') }}" class="pc-card pc-community-tool-form">
                @csrf
                <x-form.select name="municipality_id" :label="__('community.filters.municipality')" required>
                    @foreach ($municipalities as $municipality)
                        <option value="{{ $municipality->id }}" @selected(old('municipality_id') == $municipality->id)>{{ $municipality->nameFor(app()->getLocale()) }}</option>
                    @endforeach
                </x-form.select>
                <x-form.input name="title" :label="__('community.form.title_label')" required maxlength="180" :value="old('title')" />
                <x-form.select name="category" :label="__('community_ui.announcement_category_label')" required>
                    @foreach (['service', 'works', 'safety', 'environment', 'other'] as $category)
                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ __('community_ui.announcement_category.'.$category) }}</option>
                    @endforeach
                </x-form.select>
                <x-form.textarea name="description" :label="__('community_ui.announcement_description_label')" required rows="8" minlength="10" maxlength="10000">{{ old('description') }}</x-form.textarea>
                <x-form.input name="published_at" :label="__('community_ui.publish_at')" type="datetime-local" :value="old('published_at')" />
                <x-form.input name="expires_at" :label="__('community_ui.expires_at')" type="datetime-local" :value="old('expires_at')" />
                @if (in_array(auth()->user()->role, ['municipal_admin', 'super_admin'], true))
                    <x-form.checkbox name="is_published" :label="__('community_ui.publish_now')" :checked="old('is_published')" />
                @endif
                <x-button type="submit" variant="primary">{{ __('community.announcements.create') }}</x-button>
            </form>
        </div>
    </section>
</x-layouts.app>
