{{-- Advanced › Corners: every part, or a part with its own. --}}
<div class="st-field"><span>{{ $t('corners') }}</span><div class="st-range"><input type="range" min="0" max="22" x-model.number="data.theme.radius" aria-label="{{ $t('corners') }}"><output x-text="data.theme.radius + 'px'"></output></div></div>
{{-- Corners per part: a closed chain follows Corners above, an open one has its own value. --}}
<div class="st-sec">
    <h3>{{ $t('corners_parts') }}</h3>
    <p class="st-hint">{{ $t('corners_parts_help') }}</p>
    @foreach ($parts as $part => $max)
        <div class="st-part" data-part="{{ $part }}" :class="{ 'is-linked': linked('{{ $part }}') }">
            <button type="button" class="st-chain" x-on:click="chain('{{ $part }}')" :aria-pressed="linked('{{ $part }}')"
                :aria-label="(linked('{{ $part }}') ? @js($t('corners_unlink')) : @js($t('corners_link'))) + ': ' + @js($t('part_'.$part))" :title="linked('{{ $part }}') ? @js($t('corners_unlink')) : @js($t('corners_link'))">
                <span x-show="linked('{{ $part }}')"><x-filament::icon icon="tabler-link" class="st-i" /></span>
                <span x-show="!linked('{{ $part }}')" x-cloak><x-filament::icon icon="tabler-unlink" class="st-i" /></span>
            </button>
            <span class="st-lbl">{{ $t('part_'.$part) }}<small>{{ $t('part_'.$part.'_help') }}</small></span>
            <div class="st-range"><input type="range" min="0" max="{{ $max }}" :value="corner('{{ $part }}')" x-on:input="data.theme.radius_{{ $part }} = +$event.target.value" aria-label="{{ $t('part_'.$part) }}"><output x-text="cornerText(corner('{{ $part }}'))"></output></div>
        </div>
    @endforeach
</div>
