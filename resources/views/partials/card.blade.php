{{-- One theme as a card: its light and dark side by side, its name and who uses it. On the home screen ($pick false) a
     click selects it and a double click opens it; in the New theme wizard ($pick true) a click takes it as the template. --}}
@php
    $c = $card['data'];
    $on = $pick ? $this->from === $card['id'] : (int) $this->themeId === $card['id'];
    $t = fn (string $key) => __('simplify-themes::themes.'.$key);
@endphp
<article class="st-card {{ $pick ? 'st-tpl' : '' }} {{ $on ? 'is-selected' : '' }}" wire:key="{{ $pick ? 'tpl' : 'card' }}-{{ $card['id'] }}"
    @if ($pick) data-template="{{ $card['name'] }}" @else data-theme-card="{{ $card['name'] }}" @if ($card['mine']) data-mine @endif @if ($card['draft']) data-draft @endif @endif>
    <button type="button" class="st-card-open" aria-pressed="{{ $on ? 'true' : 'false' }}" aria-label="{{ $card['name'] }}"
        @if ($pick) wire:click="wizardFrom({{ $card['id'] }})" @else wire:click="select({{ $card['id'] }})" x-on:dblclick="$wire.edit({{ $card['id'] }})" @endif>
        <span class="st-card-pv">
            @foreach (['light', 'dark'] as $cardMode)
                @php($p = $c[$cardMode])
                <span class="st-card-half" style="background: {{ $c[$cardMode === 'dark' ? 'bg_dark' : 'bg'] === 'gradient' ? 'linear-gradient(160deg, '.$p['bg'].', '.$p['raised'].')' : $p['bg'] }}">
                    <span style="background: {{ $p['surface'] }}; border-color: {{ $p['line'] }}; border-radius: {{ min(10, $c['radius']) }}px">
                        <i style="background: {{ $p['ink'] }}"></i><i style="background: {{ $p['muted'] }}"></i><b style="background: {{ $p['accent'] }}"></b>
                    </span>
                </span>
            @endforeach
        </span>
        <span class="st-card-info">
            <span class="st-card-top"><b>{{ $card['name'] }}</b>@if ($card['draft'])<span class="st-tag is-draft">{{ $t('draft') }}</span>@endif</span>
            @unless ($pick)
                <span class="st-card-used">
                    @forelse ($card['used'] as $who)
                        <span class="st-tag is-{{ $who }}">{{ $t('tag_'.$who) }}</span>
                    @empty
                        <span class="st-card-none">{{ $t('not_used') }}</span>
                    @endforelse
                </span>
            @endunless
        </span>
    </button>
</article>
