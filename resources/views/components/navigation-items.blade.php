@foreach ($items as $item)
    <div class="nav-tree-item">
        <a href="{{ $item->path }}" @if (request()->is(ltrim($item->path, '/'))) aria-current="page" @endif>
            {{ __('modules')[$item->id] ?? $item->label }}
        </a>
        @if ($item->children !== [])
            <div class="nav-tree-children">
                @include('components.navigation-items', ['items' => $item->children])
            </div>
        @endif
    </div>
@endforeach
