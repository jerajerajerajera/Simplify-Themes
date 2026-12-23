{{-- New theme › Start from: every theme as a tile with its own colours. --}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="st-from" role="radiogroup">
        @foreach ($themes as $theme)
            <label class="st-from-tile">
                <input type="radio" name="{{ $getId() }}" value="{{ $theme['id'] }}" wire:model="{{ $getStatePath() }}">
                <span class="st-mini" aria-hidden="true">
                    @foreach (['light', 'dark'] as $mode)<i style="background: {{ $theme['data'][$mode]['bg'] }}; --a: {{ $theme['data'][$mode]['accent'] }}"></i>@endforeach
                </span>
                <span>{{ $theme['name'] }}</span>
            </label>
        @endforeach
    </div>
</x-dynamic-component>
