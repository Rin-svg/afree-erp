<div class="language-switch" role="group" aria-label="{{ __('ui.nav.language') }}">
    @foreach (['fr' => 'FR', 'en' => 'EN'] as $locale => $label)
        <form method="post" action="{{ route('locale.update') }}">
            @csrf
            <button type="submit" name="locale" value="{{ $locale }}" aria-pressed="{{ app()->getLocale() === $locale ? 'true' : 'false' }}">
                {{ $label }}
            </button>
        </form>
    @endforeach
</div>
