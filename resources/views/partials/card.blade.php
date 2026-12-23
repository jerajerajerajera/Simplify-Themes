{{-- One theme as a card on the home screen: its light and dark side by side, its name, who uses it, and what you can do
     with it. A ready-made theme is edited as a copy. --}}
@php
    $c = $card['data'];
    $t = fn (string $key) => __('simplify-themes::themes.'.$key);
@endphp
<article class="st-card" wire:key="card-{{ $card['id'] }}" data-theme-card="{{ $card['name'] }}" @if ($card['mine']) data-mine @endif>
    <div class="st-card-pv" aria-hidden="true">
        @foreach (['light', 'dark'] as $cardMode)
            @php($p = $c[$cardMode])
            <span class="st-card-half" style="background: {{ $c[$cardMode === 'dark' ? 'bg_dark' : 'bg'] === 'gradient' ? 'linear-gradient(160deg, '.$p['bg'].', '.$p['raised'].')' : $p['bg'] }}">
                <span style="background: {{ $p['surface'] }}; border-color: {{ $p['line'] }}; border-radius: {{ min(10, $c['radius']) }}px">
                    <i style="background: {{ $p['ink'] }}"></i><i style="background: {{ $p['muted'] }}"></i><b style="background: {{ $p['accent'] }}"></b>
                </span>
            </span>
        @endforeach
    </div>
    <div class="st-card-info">
        <span class="st-card-top"><b>{{ $card['name'] }}</b></span>
        <span class="st-card-meta">{{ $this->meta($c) }}</span>
        <span class="st-card-used">
            @forelse ($card['used'] as $who)
                <span class="st-tag is-{{ $who }}">{{ $t('tag_'.$who) }}</span>
            @empty
                <span class="st-card-none">{{ $t('not_used') }}</span>
            @endforelse
        </span>
        <div class="st-card-acts">
            <button type="button" class="st-btn st-use" wire:click="mountAction('useTheme', { id: {{ $card['id'] }} })">{{ $t('use_light') }}…</button>
            <button type="button" class="st-btn st-open" wire:click="edit({{ $card['id'] }})">{{ $card['builtin'] ? $t('edit_copy') : $t('edit') }}</button>
            {{-- ⋯ above everything else on the page (z-index 30, P-rules: ≥ 20), and scrolled into view when it opens below the
                 edge of the screen: two frames later, because Alpine shows it in the next one. --}}
            <div class="st-pop" x-data="{ open: false }" x-on:keydown.escape="open = false">
                <button type="button" class="st-btn st-card-dots" x-on:click="open = !open; if (open) requestAnimationFrame(() => requestAnimationFrame(() => $refs.menu.scrollIntoView({ block: 'nearest' })))" :aria-expanded="open" aria-label="{{ $t('more') }}" title="{{ $t('more') }}"><x-filament::icon icon="tabler-dots" class="st-i" /></button>
                <div class="st-menu" x-ref="menu" x-show="open" x-cloak x-on:click.outside="open = false" x-on:click="open = false">
                    @unless ($card['builtin'])
                        <button type="button" wire:click="mountAction('rename', { id: {{ $card['id'] }} })"><x-filament::icon icon="tabler-forms" class="st-i" />{{ $t('rename') }}</button>
                        <button type="button" wire:click="duplicate({{ $card['id'] }})"><x-filament::icon icon="tabler-copy" class="st-i" />{{ $t('duplicate') }}</button>
                    @endunless
                    <button type="button" wire:click="exportTheme({{ $card['id'] }})"><x-filament::icon icon="tabler-download" class="st-i" />{{ $t('export') }}</button>
                    @unless ($card['builtin'])
                        <hr>
                        @if ($why = $this->inUse($card['id']))
                            <button type="button" disabled><x-filament::icon icon="tabler-trash" class="st-i" /><span>{{ $t('delete') }}<small>{{ $why }}</small></span></button>
                        @else
                            <button type="button" class="is-danger" wire:click="mountAction('deleteTheme', { id: {{ $card['id'] }} })"><x-filament::icon icon="tabler-trash" class="st-i" />{{ $t('delete') }}</button>
                        @endif
                    @endunless
                </div>
            </div>
        </div>
    </div>
</article>
