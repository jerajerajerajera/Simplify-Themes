{{-- Advanced › Fonts: text, headings and the fonts of this panel. The console's font is at Console. --}}
<p class="st-hint st-tab-hint">{{ $t('font_text_help') }}</p>
@foreach (['font' => 'text', 'head' => 'headings'] as $slot => $label)
    <div class="st-sec">
        <h3>{{ $t('font_'.$label) }}</h3>
        @if ($label !== 'text')<p class="st-hint">{{ $t('font_'.$label.'_help') }}</p>@endif
        <div class="st-choices">
            <template x-for="font in [...lib.fonts, ...lib.uploaded]" :key="font.key">
                <button type="button" class="st-choice" x-on:click="data.theme.{{ $slot }} = font.key" :aria-pressed="data.theme.{{ $slot }} === font.key">
                    <b x-text="font.label"></b><span class="st-sample" :style="{ fontFamily: font.stack }">Aa 12/20</span><small x-text="font.note || '{{ $t('font_yours') }}'"></small>
                </button>
            </template>
        </div>
    </div>
@endforeach
<div class="st-sec">
    <div class="st-sec-head"><h3>{{ $t('font_own') }}</h3>{{ $this->uploadFontAction }}</div>
    <p class="st-hint">{{ $t('font_upload_help') }}</p>
    @forelse ($lib['uploaded'] as $font)
        <div class="st-file" wire:key="font-{{ $font['id'] }}">
            <span class="st-thumb st-aa" style="font-family: {{ $font['stack'] }}">Aa</span>
            <span class="st-file-meta">{{ $font['label'] }} @if ($font['used'])<span class="st-pill is-ok">{{ $t('in_use') }}</span>@endif<small>{{ number_format($font['size'] / 1024) }} KB</small></span>
            {{ ($this->removeFileAction)(['id' => $font['id']]) }}
        </div>
    @empty
        <p class="st-empty">{{ $t('font_none') }}</p>
    @endforelse
</div>
