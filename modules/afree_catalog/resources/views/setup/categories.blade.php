@extends('layouts.app')

@section('title', __('catalog::ui.categories.title').' | Afree-ERP')
@section('breadcrumb', __('catalog::ui.categories.title'))

@section('head')
    <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
@endsection

@section('content')
    <div class="catalog-page">
        <header class="catalog-toolbar">
            <div>
                <p class="catalog-eyebrow">{{ __('catalog::ui.eyebrow') }}</p>
                <h1>{{ __('catalog::ui.categories.title') }}</h1>
            </div>
        </header>

        @include('catalog::_tabs', ['activeTab' => 'categories'])

        <div class="catalog-columns">
            <section class="catalog-sheet">
                <h2 class="catalog-section-title">{{ __('catalog::ui.categories.tree') }}</h2>
                @if ($categories === [])
                    <p class="field-hint">{{ __('catalog::ui.categories.empty') }}</p>
                @else
                    <ul class="catalog-tree">
                        @foreach ($categories as $categoryItem)
                            <li class="catalog-tree-depth-{{ min((int) $categoryItem['depth'], 6) }}">
                                <a class="catalog-link" href="{{ route('catalog.products.index', ['category_id' => $categoryItem['category']->id]) }}">{{ $categoryItem['category']->name }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($abilities['categories'])
                <section class="catalog-sheet">
                    <h2 class="catalog-section-title">{{ __('catalog::ui.categories.new') }}</h2>
                    <form class="catalog-form" method="post" action="{{ route('catalog.categories.store') }}">
                        @csrf
                        <div class="form-field">
                            <label for="category-name">{{ __('catalog::ui.categories.name') }}</label>
                            <input id="category-name" name="name" type="text" maxlength="128" required value="{{ old('name') }}">
                            @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div class="form-field">
                            <label for="category-parent">{{ __('catalog::ui.categories.parent') }}</label>
                            <select id="category-parent" name="parent_id">
                                <option value="">{{ __('catalog::ui.categories.root') }}</option>
                                @foreach ($categories as $categoryItem)
                                    <option value="{{ $categoryItem['category']->id }}" @selected(old('parent_id') === $categoryItem['category']->id)>{{ $categoryItem['path'] }}</option>
                                @endforeach
                            </select>
                            @error('parent_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div class="form-actions"><button class="button button-primary" type="submit">{{ __('catalog::ui.form.save') }}</button></div>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection
