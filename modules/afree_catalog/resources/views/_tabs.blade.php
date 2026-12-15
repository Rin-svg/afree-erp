<nav class="catalog-tabs" aria-label="{{ __('catalog::ui.tabs.label') }}">
    <a href="{{ route('catalog.products.index') }}" @class(['catalog-tab', 'is-active' => $activeTab === 'products']) @if ($activeTab === 'products') aria-current="page" @endif>{{ __('catalog::ui.tabs.products') }}</a>
    <a href="{{ route('catalog.categories') }}" @class(['catalog-tab', 'is-active' => $activeTab === 'categories']) @if ($activeTab === 'categories') aria-current="page" @endif>{{ __('catalog::ui.tabs.categories') }}</a>
    <a href="{{ route('catalog.pricing') }}" @class(['catalog-tab', 'is-active' => $activeTab === 'pricing']) @if ($activeTab === 'pricing') aria-current="page" @endif>{{ __('catalog::ui.tabs.pricing') }}</a>
    <a href="{{ route('catalog.compare') }}" @class(['catalog-tab', 'is-active' => $activeTab === 'compare']) @if ($activeTab === 'compare') aria-current="page" @endif>{{ __('catalog::ui.tabs.compare') }}</a>
    @if ($abilities['import'])
        <a href="{{ route('catalog.import') }}" @class(['catalog-tab', 'is-active' => $activeTab === 'import']) @if ($activeTab === 'import') aria-current="page" @endif>{{ __('catalog::ui.tabs.import') }}</a>
    @endif
    <a href="{{ route('catalog.settings') }}" @class(['catalog-tab', 'is-active' => $activeTab === 'settings']) @if ($activeTab === 'settings') aria-current="page" @endif>{{ __('catalog::ui.tabs.settings') }}</a>
</nav>

@if (session('status'))
    <p class="notice notice-success" role="status">{{ session('status') }}</p>
@endif
@if ($errors->has('catalog'))
    <p class="notice notice-error" role="alert">{{ $errors->first('catalog') }}</p>
@endif
