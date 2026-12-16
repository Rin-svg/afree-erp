<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('afree_org::org.title') }}</title>
</head>
<body>
<main>
    <h1>{{ __('afree_org::org.title') }}</h1>

    <section>
        <h2>{{ __('afree_org::org.profile') }}</h2>
        @if ($profile !== null)
            <p>{{ $profile->legal_name }} @if ($profile->city) — {{ $profile->city }} @endif</p>
        @else
            <p>{{ __('afree_org::org.empty') }}</p>
        @endif
    </section>

    <section>
        <h2>{{ __('afree_org::org.sites') }} ({{ $sites->count() }})</h2>
        <ul>
            @forelse ($sites as $site)
                <li>{{ $site->code }} — {{ $site->name }}</li>
            @empty
                <li>{{ __('afree_org::org.empty') }}</li>
            @endforelse
        </ul>
    </section>

    <section>
        <h2>{{ __('afree_org::org.departments') }} ({{ $departments->count() }})</h2>
        <ul>
            @forelse ($departments as $department)
                <li>{{ $department->code }} — {{ $department->name }}</li>
            @empty
                <li>{{ __('afree_org::org.empty') }}</li>
            @endforelse
        </ul>
    </section>

    <section>
        <h2>{{ __('afree_org::org.teams') }} ({{ $teams->count() }})</h2>
        <ul>
            @forelse ($teams as $team)
                <li>{{ $team->code }} — {{ $team->name }}</li>
            @empty
                <li>{{ __('afree_org::org.empty') }}</li>
            @endforelse
        </ul>
    </section>

    <section>
        <h2>{{ __('afree_org::org.accounts') }} ({{ $accounts->count() }})</h2>
        <ul>
            @forelse ($accounts as $account)
                <li>{{ $account->user_id }} — {{ $account->status }}</li>
            @empty
                <li>{{ __('afree_org::org.empty') }}</li>
            @endforelse
        </ul>
    </section>
</main>
</body>
</html>
