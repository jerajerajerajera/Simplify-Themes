{{-- Advanced › Background: plain, a gradient or a picture for light and for dark, then the effect over it. --}}
<div class="st-sec">
    <h3>{{ $t('tab_background') }}</h3>
    <p class="st-hint">{{ $t('background_help') }}</p>
    {{-- Light and dark each have their own background; the preview's mode is the one being changed. --}}
    <div class="st-seg st-bgmode" role="group">
        @foreach (['light' => 'tabler-sun', 'dark' => 'tabler-moon'] as $bgMode => $bgIcon)
            <button type="button" data-bgmode="{{ $bgMode }}" x-on:click="mode = '{{ $bgMode }}'" :aria-pressed="mode === '{{ $bgMode }}'"><x-filament::icon :icon="$bgIcon" class="st-i" />{{ $t($bgMode) }} · <span x-text="bgNames[data.theme.{{ $bgMode === 'dark' ? 'bg_dark' : 'bg' }}]"></span></button>
        @endforeach
    </div>
    <div class="st-choices">
        @foreach (['plain', 'gradient', 'image'] as $kind)
            <button type="button" class="st-choice" data-bg="{{ $kind }}" x-on:click="data.theme[bgKey()] = '{{ $kind }}'" :aria-pressed="data.theme[bgKey()] === '{{ $kind }}'"
                @if ($kind === 'image') :disabled="lib.images.length === 0" @endif>
                <b>{{ $t('bg_'.$kind) }}</b><small>{{ $t('bg_'.$kind.'_help') }}</small>
            </button>
        @endforeach
    </div>
</div>
<div class="st-sec" x-show="data.theme[bgKey()] === 'gradient'">
    <h3>{{ $t('gradient') }}</h3>
    <p class="st-hint">{{ $t('gradient_help') }}</p>
    <div class="st-gpre">
        <button type="button" x-on:click="usePreset(null)" :style="{ background: `linear-gradient(90deg, ${palette().bg}, ${mix(palette().bg, palette().accent, .22)})` }" title="{{ $t('grad_from_theme') }}" aria-label="{{ $t('grad_from_theme') }}"></button>
        <template x-for="(list, i) in gPresets" :key="i">
            <button type="button" x-on:click="usePreset(list)" :style="{ background: 'linear-gradient(90deg, ' + list.map(([c, at]) => c + ' ' + at + '%').join(', ') + ')' }" :aria-label="@js($t('grad_ready')) + ' ' + (i + 1)"></button>
        </template>
    </div>
    <div class="st-gwrap">
        <div class="st-gbar" x-ref="gbar" :style="{ '--g': gradCss(g(), true) }" x-on:pointerdown="barDown($event)" x-on:pointermove="barMove($event)" x-on:pointerup="gdrag = null">
            <template x-for="(s, i) in g().stops" :key="i"><span class="st-gstop" :class="{ 'is-on': i === gsel }" :data-stop="i" :style="{ left: s.p + '%', background: s.c }"></span></template>
            <template x-for="m in mids()" :key="m.key"><span class="st-gmid" :class="{ 'is-seam': m.key === 'wrap' }" :data-mid="m.key" :style="{ left: m.left + '%' }"></span></template>
        </div>
    </div>
    <template x-if="g().stops[gsel]">
        <div>
            <div class="st-field"><span>{{ $t('grad_colour') }}</span>
                <div class="st-gsel">
                    <input type="color" :value="g().stops[gsel].c" x-on:input="g().stops[gsel].c = $event.target.value" aria-label="{{ $t('grad_colour') }}">
                    <input type="text" class="st-input" maxlength="7" :value="g().stops[gsel].c" x-on:change="/^#[0-9a-f]{6}$/i.test($event.target.value) && (g().stops[gsel].c = $event.target.value.toLowerCase())" aria-label="{{ $t('grad_colour') }}">
                    <button type="button" class="st-btn" x-on:click="removeStop(gsel)" :disabled="g().stops.length <= 2" aria-label="{{ $t('grad_remove') }}" title="{{ $t('grad_remove') }}"><x-filament::icon icon="tabler-x" class="st-i" /></button>
                </div>
            </div>
            <div class="st-field"><span>{{ $t('grad_position') }}</span><div class="st-range"><input type="range" min="0" max="100" x-model.number="g().stops[gsel].p" aria-label="{{ $t('grad_position') }}"><output x-text="g().stops[gsel].p + '%'"></output></div></div>
        </div>
    </template>
    <div class="st-field"><span>{{ $t('grad_shape') }}</span>
        <div class="st-choices st-gshape">
            @foreach (\Simplify\Themes\Support\Gradient::TYPES as $type)
                <button type="button" class="st-choice" x-on:click="g().type = '{{ $type }}'" :aria-pressed="g().type === '{{ $type }}'">
                    <i :style="{ background: gradCss({ ...g(), type: '{{ $type }}', repeat: false }, false) }"></i><b>{{ $t('grad_'.$type) }}</b>
                </button>
            @endforeach
        </div>
    </div>
    <div class="st-field" x-show="g().type !== 'radial'"><span>{{ $t('grad_angle') }}</span>
        <div class="st-dirbox">
            <div class="st-dial" role="slider" tabindex="0" aria-label="{{ $t('grad_angle') }}" aria-valuemin="0" aria-valuemax="359" :aria-valuenow="g().angle"
                x-on:pointerdown="dial($event, true, (d) => g().angle = d)" x-on:pointermove="dial($event, false, (d) => g().angle = d)" x-on:keydown="dialKey($event, g().angle, (d) => g().angle = d)">
                <svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="44" class="st-dial-ring"/><path d="M50 8v7M92 50h-7M50 92v-7M8 50h7" class="st-dial-ticks"/><g class="st-dial-hand" :style="{ transform: 'rotate(' + g().angle + 'deg)' }"><path d="M50 50V14"/><path d="M43 22l7-10 7 10" class="st-dial-tip"/></g><circle cx="50" cy="50" r="4" class="st-dial-tip"/></svg>
            </div>
            <output x-text="g().angle + '°'"></output>
        </div>
    </div>
    @foreach (['cx', 'cy'] as $key)
        <div class="st-field" x-show="g().type !== 'linear'"><span>{{ $t('grad_'.$key) }}</span><div class="st-range"><input type="range" min="0" max="100" x-model.number="g().{{ $key }}" aria-label="{{ $t('grad_'.$key) }}"><output x-text="g().{{ $key }} + '%'"></output></div></div>
    @endforeach
    <div class="st-field"><span>{{ $t('grad_repeat') }}</span>
        <label class="st-switch st-repeat"><input type="checkbox" :checked="g().repeat" x-on:change="setRepeat($event.target.checked)"><i></i><span class="st-hint">{{ $t('grad_repeat_help') }}</span></label>
    </div>
    <div class="st-field" x-show="g().repeat"><span>{{ $t('grad_size') }}</span><div class="st-range"><input type="range" min="5" max="100" x-model.number="g().size" aria-label="{{ $t('grad_size') }}"><output x-text="g().size + '%'"></output></div></div>
</div>
<div class="st-sec">
    <div class="st-sec-head"><h3>{{ $t('pictures') }}</h3>
        {{-- The new picture becomes the background of the mode being changed: light, or dark (TH-B15). --}}
        <button type="button" class="st-btn st-upload-image" x-on:click="$wire.mountAction('uploadImage', { dark: mode === 'dark' })"><x-filament::icon icon="tabler-upload" class="st-i" />{{ $t('image_upload') }}</button>
    </div>
    <p class="st-hint">{{ $t('pictures_help', ['size' => \Simplify\Themes\Support\Files::imageMegabytes()]) }}</p>
    @forelse ($lib['images'] as $image)
        <div class="st-file" wire:key="image-{{ $image['id'] }}">
            <span class="st-thumb" style="background-image: url('{{ $image['url'] }}')"></span>
            <span class="st-file-meta">{{ $image['name'] }} @if ($image['used'])<span class="st-pill is-ok">{{ $t('in_use') }}</span>@endif<small>{{ number_format($image['size'] / 1024) }} KB</small></span>
            {{-- For the mode being changed: light, or dark. --}}
            <button type="button" class="st-btn" x-on:click="usePicture({{ $image['id'] }})" :aria-pressed="picture() === {{ $image['id'] }} && data.theme[bgKey()] === 'image'">{{ $t('use_light') }}</button>
            {{ ($this->removeFileAction)(['id' => $image['id']]) }}
        </div>
    @empty
        <p class="st-empty">{{ $t('pictures_none') }}</p>
    @endforelse
</div>
<div class="st-sec" x-show="data.theme[bgKey()] === 'image'">
    <div class="st-field"><span>{{ $t('dim') }}</span><div class="st-range"><input type="range" min="0" max="80" x-model.number="data.theme.dim"><output x-text="data.theme.dim + '%'"></output></div></div>
    <div class="st-field"><span>{{ $t('blur') }}</span><div class="st-range"><input type="range" min="0" max="20" x-model.number="data.theme.blur"><output x-text="data.theme.blur + 'px'"></output></div></div>
    <div class="st-field"><span>{{ $t('fit') }}</span>
        <div class="st-seg">
            @foreach (['fill', 'fit', 'tile'] as $fit)
                <button type="button" x-on:click="data.theme.fit = '{{ $fit }}'" :aria-pressed="data.theme.fit === '{{ $fit }}'">{{ $t('fit_'.$fit) }}</button>
            @endforeach
        </div>
    </div>
</div>
@if ($core)
    <div class="st-sec" x-show="data.theme.bg !== 'plain' || data.theme.bg_dark !== 'plain'">
        <div class="st-field"><span>{{ $t('glass') }}<small>{{ $t('glass_help') }}</small></span><div class="st-range"><input type="range" min="0" max="50" x-model.number="data.theme.glass"><output x-text="data.theme.glass + '%'"></output></div></div>
    </div>
@endif
{{-- Last: the moving effect lies over whichever background is chosen above. --}}
<div class="st-sec">
    <h3>{{ $t('effect') }}</h3>
    <p class="st-hint">{{ $t('effect_help') }}</p>
    <div class="st-choices st-fxs">
        @foreach ($effects as $effect)
            <button type="button" class="st-choice" x-on:click="pickEffect('{{ $effect }}')" :aria-pressed="data.theme.effect === '{{ $effect }}'">
                <canvas class="st-fx-thumb" data-fx="{{ $effect }}" :style="{ background: palette().bg }" aria-hidden="true"></canvas><b>{{ $t('fx_'.$effect) }}</b>
            </button>
        @endforeach
    </div>
    <div x-show="data.theme.effect !== 'none'">
        @foreach (['amount' => [20, 250], 'speed' => [10, 250], 'size' => [50, 250], 'strength' => [10, 100], 'glow' => [0, 100]] as $key => [$min, $max])
            <div class="st-field"><span>{{ $t('fx_'.$key) }}</span><div class="st-range"><input type="range" min="{{ $min }}" max="{{ $max }}" step="5" x-model.number="data.theme.fx_{{ $key }}" aria-label="{{ $t('fx_'.$key) }}"><output x-text="data.theme.fx_{{ $key }} + '%'"></output></div></div>
        @endforeach
        <div class="st-field"><span>{{ $t('fx_direction') }}<small>{{ $t('fx_direction_help') }}</small></span>
            <div class="st-dirbox">
                <div class="st-dial" role="slider" tabindex="0" aria-label="{{ $t('fx_direction') }}" aria-valuemin="0" aria-valuemax="359" :aria-valuenow="data.theme.fx_dir"
                    x-on:pointerdown="dial($event, true, (d) => data.theme.fx_dir = d)" x-on:pointermove="dial($event, false, (d) => data.theme.fx_dir = d)" x-on:keydown="dialKey($event, data.theme.fx_dir, (d) => data.theme.fx_dir = d)">
                    <svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="44" class="st-dial-ring"/><path d="M50 8v7M92 50h-7M50 92v-7M8 50h7" class="st-dial-ticks"/><g class="st-dial-hand" :style="{ transform: 'rotate(' + data.theme.fx_dir + 'deg)' }"><path d="M50 50V14"/><path d="M43 22l7-10 7 10" class="st-dial-tip"/></g><circle cx="50" cy="50" r="4" class="st-dial-tip"/></svg>
                </div>
                <output x-text="data.theme.fx_dir + '°'"></output>
            </div>
        </div>
        <div class="st-field"><span>{{ $t('fx_colour') }}</span>
            <div class="st-fx-colour">
                <label class="st-switch"><input type="checkbox" :checked="data.theme.fx_colour === null" x-on:change="data.theme.fx_colour = $event.target.checked ? null : palette().accent"><i></i><span>{{ $t('fx_follow') }}</span></label>
                <input type="color" :value="data.theme.fx_colour || palette().accent" x-on:input="data.theme.fx_colour = $event.target.value" :disabled="data.theme.fx_colour === null" aria-label="{{ $t('fx_colour') }}">
            </div>
        </div>
    </div>
</div>
