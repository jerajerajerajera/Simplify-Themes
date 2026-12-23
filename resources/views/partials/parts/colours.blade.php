{{-- Advanced › Colours, with how well they read. --}}
@if ($core)
    <p class="st-hint">{{ $t('colours_help') }}</p>
    <div class="st-actions st-helpers">
        <button type="button" class="st-btn" x-on:click="darkFromLight()"><x-filament::icon icon="tabler-moon" class="st-i" />{{ $t('dark_from_light') }}</button>
        <button type="button" class="st-btn" x-on:click="fromAccent()"><x-filament::icon icon="tabler-color-swatch" class="st-i" />{{ $t('from_accent') }}</button>
    </div>
    <div class="st-colhead"><span></span><span>{{ $t('light') }}</span><span>{{ $t('dark') }}</span></div>
    @foreach ($groups as $group => $groupRoles)
        <div class="st-group">{{ $t('group_'.$group) }}</div>
        @foreach ($groupRoles as $role)
            <div class="st-row">
                <span class="st-lbl">{{ $role === 'accent' ? $t('role_accent_help') : $t('role_'.$role) }}<small>{{ $role === 'accent' ? $t('role_accent') : $t('role_'.$role.'_help') }}</small></span>
                @foreach (['light', 'dark'] as $mode)
                    <label class="st-swatch">
                        <input type="color" x-model="data.theme.{{ $mode }}.{{ $role }}" aria-label="{{ $t('role_'.$role) }} {{ $t($mode) }}">
                        <input type="text" maxlength="7" x-model.lazy="data.theme.{{ $mode }}.{{ $role }}" aria-label="{{ $t('role_'.$role) }} {{ $t($mode) }}">
                    </label>
                @endforeach
            </div>
        @endforeach
    @endforeach
@else
    <p class="st-hint">{{ $t('colours_help_pelican') }}</p>
    @foreach ($pelican as $role => $mode)
        @php($path = $mode ? "data.theme.light.$role" : 'data.theme.gray')
        <div class="st-row st-row-one">
            <span class="st-lbl">{{ $t($role === 'gray' ? 'role_gray' : 'role_'.$role) }}<small>{{ $t($role === 'gray' ? 'role_gray_help' : 'role_'.$role.'_help') }}</small></span>
            <label class="st-swatch">
                <input type="color" x-model="{{ $path }}" aria-label="{{ $t($role === 'gray' ? 'role_gray' : 'role_'.$role) }}">
                <input type="text" maxlength="7" x-model.lazy="{{ $path }}">
            </label>
        </div>
    @endforeach
@endif
<div class="st-sec">
    <h3>{{ $t('readability') }}</h3>
    <p class="st-hint">{{ $t('readability_help') }}</p>
    {{-- Light and dark both, whichever the preview shows. --}}
    <div class="st-pills">
        <template x-for="pair in readability()" :key="pair.key">
            <span class="st-pill" :class="pair.ratio >= 4.5 ? 'is-ok' : 'is-warn'" x-text="pair.label + ' ' + pair.ratio.toFixed(1) + ':1'"></span>
        </template>
    </div>
</div>
