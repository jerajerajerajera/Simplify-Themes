{{-- Advanced › Server cards: the card itself. How an offline server looks is its own part. --}}
<div class="st-field"><span>{{ $t('cards') }}</span>
    <div>
        <div class="st-seg">
            @foreach (['standard', 'picture'] as $option)
                <button type="button" x-on:click="data.theme.cards = '{{ $option }}'" :aria-pressed="data.theme.cards === '{{ $option }}'">{{ $t('cards_'.$option) }}</button>
            @endforeach
        </div>
        <p class="st-hint">{{ $t('cards_help') }}</p>
    </div>
</div>
<div class="st-field" x-show="data.theme.card_layout !== 'own'"><span>{{ $t('card_title') }}</span>
    <div>
        <div class="st-seg">
            @foreach (['left', 'centre', 'logo', 'hidden'] as $option)
                <button type="button" x-on:click="data.theme.card_title = '{{ $option }}'" :aria-pressed="data.theme.card_title === '{{ $option }}'">{{ $t('card_title_'.$option) }}</button>
            @endforeach
        </div>
        <p class="st-hint">{{ $t('card_title_help') }}</p>
    </div>
</div>
@foreach (['card_shade' => 100, 'card_glass' => 80] as $key => $max)
    <div class="st-field" x-show="data.theme.cards === 'picture'"><span>{{ $t($key) }}</span><div class="st-range"><input type="range" min="0" max="{{ $max }}" x-model.number="data.theme.{{ $key }}" aria-label="{{ $t($key) }}"><output x-text="data.theme.{{ $key }} + '%'"></output></div></div>
@endforeach
