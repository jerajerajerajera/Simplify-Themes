{{-- Advanced › Buttons. --}}
<div class="st-field"><span>{{ $t('btn_style') }}<small>{{ $t('btn_style_help') }}</small></span>
    <div class="st-seg">
        @foreach (['solid', 'soft', 'outline'] as $option)
            <button type="button" x-on:click="data.theme.btn_style = '{{ $option }}'" :aria-pressed="data.theme.btn_style === '{{ $option }}'">{{ $t('btn_style_'.$option) }}</button>
        @endforeach
    </div>
</div>
<div class="st-field"><span>{{ $t('fx_size') }}</span>
    <div class="st-seg">
        @foreach (['compact' => 'density_compact', 'normal' => 'density_normal', 'large' => 'btn_size_large'] as $option => $label)
            <button type="button" x-on:click="data.theme.btn_size = '{{ $option }}'" :aria-pressed="data.theme.btn_size === '{{ $option }}'">{{ $t($label) }}</button>
        @endforeach
    </div>
</div>
<div class="st-field"><span>{{ $t('fx_colour') }}</span>
    <div class="st-fx-colour st-btn-colour">
        <label class="st-switch"><input type="checkbox" :checked="data.theme.btn_colour === null && data.theme.btn_colour_dark === null" x-on:change="buttonFollows($event.target.checked)"><i></i><span>{{ $t('btn_follow') }}</span></label>
        @foreach (['light' => 'btn_colour', 'dark' => 'btn_colour_dark'] as $mode => $key)
            <label class="st-btn-col"><span>{{ $t($mode) }}</span><input type="color" :value="data.theme.{{ $key }} || data.theme.{{ $mode }}.accent" x-on:input="data.theme.{{ $key }} = $event.target.value" :disabled="data.theme.btn_colour === null && data.theme.btn_colour_dark === null" aria-label="{{ $t('fx_colour') }} {{ $t($mode) }}"></label>
        @endforeach
    </div>
</div>
