{{-- Advanced › Overview layout: what a person starts with; the example shows it after Save. --}}
@if ($liveUrls !== [])<p class="st-hint">{{ $t('live_after_save') }}</p>@endif
<p class="st-hint">{{ $t('layout_help') }}</p>
<div class="st-field"><span>{{ $t('layout_full') }}</span>
    <label class="st-switch"><input type="checkbox" :checked="data.theme.layout_full === 'on'" x-on:change="data.theme.layout_full = $event.target.checked ? 'on' : 'off'"><i></i><span>{{ $t('layout_full_help') }}</span></label>
</div>
<div class="st-field"><span>{{ $t('layout_columns') }}</span>
    <div class="st-seg">
        @foreach (['auto', '2', '3', '4', '5', '6'] as $option)
            <button type="button" x-on:click="data.theme.layout_columns = '{{ $option }}'" :aria-pressed="data.theme.layout_columns === '{{ $option }}'">{{ $option === 'auto' ? $t('layout_auto') : $option }}</button>
        @endforeach
    </div>
</div>
<div class="st-field"><span>{{ $t('layout_game') }}</span>
    <label class="st-switch"><input type="checkbox" :checked="data.theme.layout_game !== 'off'" x-on:change="data.theme.layout_game = $event.target.checked ? 'on' : 'off'"><i></i><span>{{ $t('layout_game_help') }}</span></label>
</div>
<div class="st-field"><span>{{ $t('layout_card') }}</span>
    <div class="st-seg">
        @foreach (['narrow', 'normal', 'wide'] as $option)
            <button type="button" x-on:click="data.theme.layout_card = '{{ $option }}'" :aria-pressed="data.theme.layout_card === '{{ $option }}'">{{ $t('layout_card_'.$option) }}</button>
        @endforeach
    </div>
</div>
