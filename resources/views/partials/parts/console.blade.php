{{-- Advanced › Console: its colours and its font. --}}
<div class="st-field"><span>{{ $t('console_colours') }}</span>
    <div class="st-seg">
        @foreach (['black', 'follow'] as $option)
            <button type="button" x-on:click="data.theme.console = '{{ $option }}'" :aria-pressed="data.theme.console === '{{ $option }}'">{{ $t('console_'.$option) }}</button>
        @endforeach
    </div>
</div>
<div class="st-sec">
    <h3>{{ $t('console_font') }}</h3>
    <div class="st-choices">
        <template x-for="font in [...lib.fonts, ...lib.uploaded]" :key="font.key">
            <button type="button" class="st-choice" x-on:click="data.theme.mono = font.key" :aria-pressed="data.theme.mono === font.key">
                <b x-text="font.label"></b><span class="st-sample" :style="{ fontFamily: font.stack }">[INFO] Done</span>
            </button>
        </template>
    </div>
</div>
