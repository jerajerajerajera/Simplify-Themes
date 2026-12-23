<x-filament-panels::page>
    @php
        $lib = $this->library();
        $cards = $this->cards();
        $editable = $editing && $this->editable();
        $core = class_exists('Simplify\Core\Addons\Addon');
        $t = fn (string $key, array $replace = []) => __('simplify-themes::themes.'.$key, $replace);
        $roles = \Simplify\Themes\Support\Theme::ROLES;
        $pelican = ['accent' => 'light', 'gray' => null, 'ok' => 'light', 'warn' => 'light', 'danger' => 'light'];
        $effects = \Simplify\Themes\Support\Theme::CHOICES['effect'];
        $groups = ['brand' => ['accent'], 'backgrounds' => ['bg', 'surface', 'raised'], 'text' => ['ink', 'muted', 'line'], 'status' => ['ok', 'warn', 'danger']];
        $parts = \Simplify\Themes\Support\Theme::PARTS;
        $round = \Simplify\Themes\Support\Theme::ROUND;
        $tabs = ['colours' => 'tabler-palette', 'background' => 'tabler-photo', 'fonts' => 'tabler-typography'] + ($core ? ['shapes' => 'tabler-square-rounded', 'cards' => 'tabler-layout-cards'] : []);
        // Easy · Advanced · Developer: which controls an open theme shows. A theme is one set of values at every level.
        $levels = ['easy' => 'tabler-wand', 'advanced' => 'tabler-adjustments', 'developer' => 'tabler-code'];
        $easyColours = ['#2563eb', '#0891b2', '#16a34a', '#ca8a04', '#ea580c', '#dc2626', '#db2777', '#9333ea', '#64748b'];
        // The overview's starting layout needs a Simplify that asks add-ons for it.
        $layout = $core && method_exists('Simplify\Core\Addons\Addon', 'overviewDefaults');
        // The card layout: the parts with their looks, and whether this Simplify gives every part its class.
        $cardLooks = \Simplify\Themes\Support\Theme::CARD_PARTS;
        $cardSize = \Simplify\Themes\Support\Theme::CARD_SIZE;
        $cardParts = \Simplify\Themes\Support\Head::cardParts();
        // Text size and the list of stable names for Developer need a Simplify that has them.
        $textScale = \Simplify\Themes\Support\Head::textScale();
        $hooks = \Simplify\Themes\Support\Head::hooks();
        // Developer's live example: the panel's own pages, in a frame beside the CSS. Pelican itself forbids every frame;
        // Simplify allows the panel's own, so the example comes with Simplify.
        $liveUrls = $core ? \Simplify\Themes\Support\Head::livePages() : [];
        $textRange = \Simplify\Themes\Support\Theme::RANGES['text_scale'];
        // Words the editor already has are used again for the card layout.
        $cl = fn (string $key) => $t(['card_layout_standard' => 'cards_standard', 'cl_start_standard' => 'cards_standard', 'cl_part_title' => 'card_title', 'cl_part_game' => 'layout_game',
            'cl_at_l' => 'card_title_left', 'cl_at_c' => 'card_title_centre', 'cl_look_logo' => 'card_title_logo', 'cl_look_text' => 'font_text', 'cl_size' => 'fx_size'][$key] ?? $key);
    @endphp

    <style>
        @foreach ([...$lib['fonts'], ...$lib['uploaded']] as $font)
            @foreach ($font['faces'] as $face)
                @font-face { font-family: "{{ $face['family'] }}"; src: url("{{ $face['url'] }}") format("{{ $face['format'] }}"); font-weight: {{ $face['weight'] }}; font-display: swap; }
            @endforeach
        @endforeach
    </style>
    @include('simplify-themes::partials.styles')
    <script src="{{ \Simplify\Themes\Support\Effects::scriptUrl() }}" data-navigate-once></script>

    <form wire:submit="save" data-simplify-unsaved="data" class="st s-fit {{ $core ? 'st-core' : 'st-pelican' }}" data-view="{{ $wizard ? 'wizard' : ($editing ? 'editor' : 'home') }}"
        x-data="simplifyThemes(@js($core))" x-on:simplify-themes-opened.window="$nextTick(() => remember())" x-on:simplify-themes-uploaded.window="uploaded($event.detail)"
        x-on:simplify-themes-use.window="useFor($event.detail.who)" x-on:simplify-themes-reset.window="change(() => { data.theme = clone(lib.simplify); })"
        x-on:simplify-themes-wizard.window="$nextTick(() => wizReset($event.detail.keep))">
        <script type="application/json" class="st-lib">@json($lib)</script>
        @php
            $view = $wizard ? 'wizard' : ($editing ? 'editor' : 'home');
            $sel = collect($cards)->firstWhere('id', (int) $this->themeId);
            $own = array_values(array_filter($cards, fn ($card) => ! $card['builtin']));
            $builtIn = array_values(array_filter($cards, fn ($card) => $card['builtin']));
            $mini = fn (array $data) => '<span class="st-mini" aria-hidden="true"><i style="background: '.e($data['light']['bg']).'; --a: '.e($data['light']['accent']).'"></i><i style="background: '.e($data['dark']['bg']).'; --a: '.e($data['dark']['accent']).'"></i></span>';
        @endphp
        {{-- One theme opened: what it is called, whose it is and who uses it stays in sight above the tabs. --}}
        <div class="st-editor" @unless ($editing) hidden @endunless>
        {{-- A built-in theme cannot be changed: say so where the eye is, with the way out, or the editor only looks
             broken (TH-B23). --}}
        @if ($editing && ! $editable)
            <div class="st-locked" role="note">
                <x-filament::icon icon="tabler-lock" class="st-i" />
                <span>{{ $t('builtin_help') }}</span>
                <button type="button" class="st-btn st-locked-copy" wire:click="duplicate({{ (int) $this->themeId }})"><x-filament::icon icon="tabler-copy" class="st-i" />{{ $t('duplicate') }}</button>
            </div>
        @endif
        <div class="st-namebar st-doc">
            <span class="st-mini" aria-hidden="true"><i :style="{ background: data.theme.light.bg, '--a': data.theme.light.accent }"></i><i :style="{ background: data.theme.dark.bg, '--a': data.theme.dark.accent }"></i></span>
            <div>
                <input id="st-name" type="text" class="st-input" maxlength="40" x-model="data.name" aria-label="{{ $t('name') }}" @disabled(! $editable)>
                @if ($editing) @error('data.name')<p class="st-error">{{ $message }}</p>@enderror @endif
            </div>
            @if ($editing)
                <div class="st-seg st-levels" role="group" aria-label="{{ $t('level') }}">
                    @foreach ($levels as $key => $icon)
                        <button type="button" data-level="{{ $key }}" x-on:click="level = '{{ $key }}'" :aria-pressed="level === '{{ $key }}'" title="{{ $t('level_'.$key.'_help') }}"><x-filament::icon :icon="$icon" class="st-i" />{{ $t('level_'.$key) }}</button>
                    @endforeach
                </div>
            @endif
            @if ($editing && $sel)
                <span class="st-doc-who">
                    <span class="st-tag">{{ $sel['builtin'] ? $t('built_in') : $t('your_theme') }}</span>
                    <span class="st-card-lbl">{{ $t('used_by') }}</span>
                    @forelse ($sel['used'] as $who)
                        <span class="st-tag is-{{ $who }}">{{ $t('tag_'.$who) }}</span>
                    @empty
                        <span class="st-card-none">{{ $t('not_used') }}</span>
                    @endforelse
                </span>
            @endif
        </div>
        </div>
        {{-- Outside the strip above: the tabs stay in sight while the whole editor scrolls under them. --}}
        <div class="st-bar" @unless ($editing) hidden @endunless>
            <div class="st-tabs" role="tablist" x-show="level === 'advanced'">
                @foreach ($tabs as $key => $icon)
                    <button type="button" role="tab" class="st-tab" x-on:click="tab = '{{ $key }}'" :aria-selected="pane === '{{ $key }}'">
                        <x-filament::icon :icon="$icon" class="st-i" />{{ $t('tab_'.$key) }}
                    </button>
                @endforeach
            </div>
            <span class="st-bar-what" x-show="level !== 'advanced'" x-cloak x-text="level === 'easy' ? @js($t('level_easy_help')) : @js($t('level_developer_help'))"></span>
            <button type="button" class="st-btn st-peek" x-on:click="sheet = true" aria-label="{{ $t('preview') }}" title="{{ $t('preview') }}"><x-filament::icon icon="tabler-eye" class="st-i" /><span>{{ $t('preview') }}</span></button>
        </div>

        <div class="st-split" :class="{ 'is-live': liveOn && level === 'developer' && $wire.editing }">
            {{-- The home screen: which themes are in use now, the panel's own themes, the built-in ones, and the settings
                 that belong to no one theme. A click on a card selects it for the live preview beside the list. --}}
            <div class="st-overview" @unless ($view === 'home') hidden @endunless>
                <div class="st-sec">
                    <div class="st-sec-head st-sec-line"><h3>{{ $t('in_use_now') }}</h3><small>{{ $t('you_see', ['name' => $this->inUseNow()[2]['name']]) }}</small></div>
                    <div class="st-inuse">
                        @foreach ($this->inUseNow() as $slot)
                            <button type="button" class="st-slot" data-slot="{{ $slot['who'] }}" wire:click="select({{ $slot['id'] }})">
                                {!! $mini($slot['data']) !!}
                                <span><span class="st-card-lbl">{{ $t('tag_'.$slot['who']) }}</span><b>{{ $slot['name'] }}</b><small>{{ $slot['note'] ? $t($slot['note']) : '' }}</small></span>
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="st-sec">
                    <div class="st-sec-head st-sec-line"><h3>{{ $t('your_themes') }}</h3></div>
                    <div class="st-cards st-own">
                        @foreach ($own as $card)
                            @include('simplify-themes::partials.card', ['card' => $card, 'pick' => false])
                        @endforeach
                        <button type="button" class="st-new-card" wire:click="newTheme"><x-filament::icon icon="tabler-plus" class="st-i" />{{ $t('new') }}</button>
                    </div>
                </div>
                <div class="st-sec">
                    <div class="st-sec-head st-sec-line"><h3>{{ $t('built_in') }}</h3><small>{{ $t('built_in_help') }}</small></div>
                    <div class="st-cards st-builtin">
                        @foreach ($builtIn as $card)
                            @include('simplify-themes::partials.card', ['card' => $card, 'pick' => false])
                        @endforeach
                    </div>
                </div>
                <div class="st-sec">
                    <h3>{{ $t('for_everyone') }}</h3>
                    <div class="st-field">
                        <span>{{ $t('let_people_pick') }}</span>
                        <label class="st-switch"><input type="checkbox" x-model="data.pick"><i></i><span class="st-hint">{{ $t('let_people_pick_help') }}</span></label>
                    </div>
                    @if (\Simplify\Themes\Support\StatusPage::supported())
                        <div class="st-field">
                            <span>{{ $t('status_page') }}</span>
                            <label class="st-switch"><input type="checkbox" x-model="data.status"><i></i><span class="st-hint">{{ $t('status_page_help') }}</span></label>
                        </div>
                    @endif
                </div>
            </div>

            {{-- New theme: a wizard in the whole content box, on a draft that already exists. What is picked here is the
                 wizard's own (wiz), so nothing counts as an unsaved change; the live preview shows it all the same. --}}
            <div class="st-wizard" @unless ($wizard) hidden @endunless>
                @if ($wizard)
                    <div class="st-sec st-wiz-head">
                        <div class="st-sec-head">
                            <h3>{{ $t('new') }}</h3>
                            <span class="st-wiz-steps"><i class="is-on"></i><i :class="{ 'is-on': wiz.step >= 2 }"></i><i :class="{ 'is-on': wiz.step >= 3 }"></i><span x-text="wiz.step + ' / 3'"></span></span>
                            <button type="button" class="st-btn st-peek" x-on:click="sheet = true" aria-label="{{ $t('preview') }}" title="{{ $t('preview') }}"><x-filament::icon icon="tabler-eye" class="st-i" /><span>{{ $t('preview') }}</span></button>
                        </div>
                    </div>
                    <div class="st-sec st-wiz-step" data-step="1" x-show="wiz.step === 1">
                        <p class="st-hint">{{ $t('wizard_start') }}</p>
                        <div class="st-choices st-wiz-start">
                            <button type="button" class="st-choice" data-wiz="template" x-on:click="wiz.mode = 'template'" :aria-pressed="wiz.mode === 'template'"><b>{{ $t('from_template') }}</b><small>{{ $t('from_template_help') }}</small></button>
                            <button type="button" class="st-choice" data-wiz="fresh" x-on:click="wiz.mode = 'fresh'; $wire.wizardFrom(-1)" :aria-pressed="wiz.mode === 'fresh'"><b>{{ $t('start_fresh') }}</b><small>{{ $t('start_fresh_help') }}</small></button>
                        </div>
                        <div x-show="wiz.mode === 'template'" x-cloak>
                            <div class="st-group">{{ $t('built_in') }}</div>
                            <div class="st-cards st-tpls">
                                @foreach ($builtIn as $card)
                                    @include('simplify-themes::partials.card', ['card' => $card, 'pick' => true])
                                @endforeach
                            </div>
                            @if (array_filter($own, fn ($card) => ! $card['draft']))
                                <div class="st-group">{{ $t('your_themes') }}</div>
                                <div class="st-cards st-tpls">
                                    @foreach ($own as $card)
                                        @unless ($card['draft'])
                                            @include('simplify-themes::partials.card', ['card' => $card, 'pick' => true])
                                        @endunless
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="st-sec st-wiz-step" data-step="2" x-show="wiz.step === 2" x-cloak>
                        <p class="st-hint">{{ $t('wizard_look') }}</p>
                        <div class="st-field"><span>{{ $t('role_accent') }}</span>
                            <label class="st-swatch st-wiz-accent">
                                <input type="color" :value="wiz.accent" x-on:input="wizAccent($event.target.value)" aria-label="{{ $t('role_accent') }}">
                                <input type="text" maxlength="7" :value="wiz.accent" x-on:keydown.enter.prevent x-on:change="/^#[0-9a-f]{6}$/i.test($event.target.value) && wizAccent($event.target.value.toLowerCase())" aria-label="{{ $t('role_accent') }}">
                            </label>
                        </div>
                        <div class="st-field st-field-top"><span>{{ $t('font_text') }}</span>
                            <div class="st-choices">
                                <template x-for="font in [...lib.fonts, ...lib.uploaded]" :key="font.key">
                                    <button type="button" class="st-choice" x-on:click="wiz.font = font.key" :aria-pressed="wiz.font === font.key">
                                        <b x-text="font.label"></b><span class="st-sample" :style="{ fontFamily: font.stack }">Aa 12/20</span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        @if ($core)
                            <div class="st-field"><span>{{ $t('corners') }}</span><div class="st-range"><input type="range" min="0" max="22" x-model.number="wiz.radius" aria-label="{{ $t('corners') }}"><output x-text="wiz.radius + 'px'"></output></div></div>
                        @endif
                    </div>
                    <div class="st-sec st-wiz-step" data-step="3" x-show="wiz.step === 3" x-cloak>
                        <p class="st-hint">{{ $t('wizard_name') }}</p>
                        <input id="st-wiz-name" type="text" class="st-input" maxlength="40" x-model="wiz.name" x-on:keydown.enter.prevent="wizFinish()" aria-label="{{ $t('name') }}">
                        @error('data.name')<p class="st-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="st-wiz-foot">
                        <button type="button" class="st-skip" wire:click="skipWizard">{{ $t('skip_wizard') }}</button>
                        <button type="button" class="st-btn st-wiz-back" x-show="wiz.step > 1" x-cloak x-on:click="wiz.step--"><x-filament::icon icon="tabler-arrow-left" class="st-i" />{{ $t('back') }}</button>
                        <button type="button" class="st-btn is-primary st-wiz-next" x-show="wiz.step < 3" x-on:click="wiz.step++">{{ $t('next') }}<x-filament::icon icon="tabler-arrow-right" class="st-i" /></button>
                        <button type="button" class="st-btn is-primary st-wiz-create" x-show="wiz.step === 3" x-cloak x-on:click="wizFinish()"><x-filament::icon icon="tabler-check" class="st-i" />{{ $t('create_theme') }}</button>
                    </div>
                @endif
            </div>

            {{-- Built-in themes are shown, not changed (a disabled fieldset). --}}
            <fieldset class="st-edit" @unless ($editing) hidden @endunless @unless ($editable) disabled @endunless>
                {{-- Easy: a look, a colour, a font, a background and the sizes. Everything here is also in Advanced. --}}
                <section x-show="pane === 'easy'" x-cloak class="st-easy">
                    <p class="st-note st-easy-more" x-show="easyMore()" x-cloak>
                        <x-filament::icon icon="tabler-info-circle" class="st-i" /><span>{{ $t('easy_more') }}</span>
                        <button type="button" class="st-btn" x-on:click="easyClear()">{{ $t('easy_more_remove') }}</button>
                    </p>
                    <div class="st-sec">
                        <h3>1. {{ $t('easy_look') }}</h3>
                        <p class="st-hint">{{ $t('easy_look_help') }}</p>
                        <div class="st-looks">
                            @foreach ($cards as $card)
                                @unless ($card['draft'] || $card['id'] === (int) $this->themeId)
                                    <button type="button" class="st-look" data-look="{{ $card['name'] }}" x-on:click="takeLook({{ $card['id'] }})" wire:key="look-{{ $card['id'] }}">{!! $mini($card['data']) !!}<b>{{ $card['name'] }}</b></button>
                                @endunless
                            @endforeach
                        </div>
                    </div>
                    <div class="st-sec">
                        <h3>2. {{ $t('easy_colour') }}</h3>
                        <div class="st-dots">
                            @foreach ($easyColours as $colour)
                                <button type="button" class="st-dot" data-easy-colour="{{ $colour }}" style="background: {{ $colour }}" x-on:click="easyColour('{{ $colour }}')" :aria-pressed="data.theme.light.accent === '{{ $colour }}'" aria-label="{{ $colour }}"></button>
                            @endforeach
                            <label class="st-swatch"><input type="color" :value="data.theme.light.accent" x-on:input="easyColour($event.target.value)" aria-label="{{ $t('easy_colour') }}"></label>
                        </div>
                    </div>
                    <div class="st-sec">
                        <h3>3. {{ $t('easy_font') }}</h3>
                        <div class="st-choices">
                            <template x-for="font in [...lib.fonts, ...lib.uploaded]" :key="font.key">
                                <button type="button" class="st-choice" x-on:click="data.theme.font = font.key; data.theme.head = font.key" :aria-pressed="data.theme.font === font.key && data.theme.head === font.key">
                                    <b x-text="font.label"></b><span class="st-sample" :style="{ fontFamily: font.stack }">Aa 12/20</span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="st-sec">
                        <h3>4. {{ $t('easy_background') }}</h3>
                        <div class="st-choices">
                            @foreach (['plain' => 'bg_plain', 'gradient' => 'bg_gradient', 'stars' => 'fx_stars', 'image' => 'bg_image'] as $kind => $label)
                                <button type="button" class="st-choice" data-easy-bg="{{ $kind }}" x-on:click="easyBg('{{ $kind }}')" :aria-pressed="easyBgNow() === '{{ $kind }}'" @if ($kind === 'image') :disabled="lib.images.length === 0" @endif><b>{{ $t($label) }}</b></button>
                            @endforeach
                        </div>
                        <button type="button" class="st-btn st-easy-upload" x-on:click="$wire.mountAction('uploadImage', { dark: false })"><x-filament::icon icon="tabler-upload" class="st-i" />{{ $t('image_upload') }}</button>
                    </div>
                    @if ($core)
                        <div class="st-sec">
                            <h3>5. {{ $t('easy_sizes') }}</h3>
                            @if ($textScale)
                                <div class="st-field"><span>{{ $t('text_scale') }}</span><div class="st-range"><input type="range" min="{{ $textRange[0] }}" max="{{ $textRange[1] }}" step="5" x-model.number="data.theme.text_scale" aria-label="{{ $t('text_scale') }}"><output x-text="data.theme.text_scale + '%'"></output></div></div>
                            @endif
                            <div class="st-field"><span>{{ $t('density') }}</span><div class="st-range"><input type="range" min="0" max="2" step="1" :value="['compact', 'normal', 'roomy'].indexOf(data.theme.density)" x-on:input="data.theme.density = ['compact', 'normal', 'roomy'][$event.target.value]" aria-label="{{ $t('density') }}"><output x-text="{ compact: @js($t('density_compact')), normal: @js($t('density_normal')), roomy: @js($t('density_roomy')) }[data.theme.density]"></output></div></div>
                            <div class="st-field"><span>{{ $t('part_btn') }}</span><div class="st-range"><input type="range" min="0" max="2" step="1" :value="['compact', 'normal', 'large'].indexOf(data.theme.btn_size)" x-on:input="data.theme.btn_size = ['compact', 'normal', 'large'][$event.target.value]" aria-label="{{ $t('part_btn') }}"><output x-text="{ compact: @js($t('density_compact')), normal: @js($t('density_normal')), large: @js($t('btn_size_large')) }[data.theme.btn_size]"></output></div></div>
                            <div class="st-field"><span>{{ $t('corners') }}</span><div class="st-range"><input type="range" min="0" max="22" x-model.number="data.theme.radius" aria-label="{{ $t('corners') }}"><output x-text="data.theme.radius + 'px'"></output></div></div>
                        </div>
                    @endif
                    <div class="st-sec st-easy-next">
                        <p class="st-hint">{{ $t('easy_next') }}</p>
                        <button type="button" class="st-btn" x-on:click="level = 'advanced'"><x-filament::icon icon="tabler-adjustments" class="st-i" />{{ $t('level_advanced') }}</button>
                        <button type="button" class="st-btn" x-on:click="level = 'developer'"><x-filament::icon icon="tabler-code" class="st-i" />{{ $t('level_developer') }}</button>
                    </div>
                </section>
                {{-- Colours --}}
                <section x-show="pane === 'colours'" x-cloak>
                    <div class="st-sec">
                        <h3>{{ $t('tab_colours') }}</h3>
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
                                        <span class="st-lbl">{{ $t('role_'.$role) }}<small>{{ $t('role_'.$role.'_help') }}</small></span>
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
                    </div>
                    @if ($core)
                        {{-- The console's colours belong with the other colours; its font is on Fonts. --}}
                        <div class="st-sec">
                            <h3>{{ $t('console') }}</h3>
                            <div class="st-field"><span>{{ $t('console_colours') }}</span>
                                <div class="st-seg">
                                    @foreach (['black', 'follow'] as $option)
                                        <button type="button" x-on:click="data.theme.console = '{{ $option }}'" :aria-pressed="data.theme.console === '{{ $option }}'">{{ $t('console_'.$option) }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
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
                </section>

                {{-- Background --}}
                <section x-show="pane === 'background'" x-cloak>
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
                </section>

                {{-- Fonts --}}
                <section x-show="pane === 'fonts'" x-cloak>
                    {{-- True for text, headings and the console font alike, so it stands above all three. --}}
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
                    @if ($core)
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
                    @endif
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
                </section>

                {{-- Shapes (with Simplify only: Pelican has no tokens for them) --}}
                @if ($core)
                    <section x-show="pane === 'shapes'" x-cloak>
                        <div class="st-sec">
                            <h3>{{ $t('shapes_everything') }}</h3>
                            <p class="st-hint">{{ $t('shapes_help') }}</p>
                            <div class="st-field"><span>{{ $t('corners') }}</span><div class="st-range"><input type="range" min="0" max="22" x-model.number="data.theme.radius" aria-label="{{ $t('corners') }}"><output x-text="data.theme.radius + 'px'"></output></div></div>
                            @if ($textScale)
                                <div class="st-field"><span>{{ $t('text_scale') }}</span><div class="st-range"><input type="range" min="{{ $textRange[0] }}" max="{{ $textRange[1] }}" step="5" x-model.number="data.theme.text_scale" aria-label="{{ $t('text_scale') }}"><output x-text="data.theme.text_scale + '%'"></output></div></div>
                            @endif
                            @foreach (['density' => ['compact', 'normal', 'roomy'], 'shadow' => ['none', 'soft', 'strong'], 'lines' => ['subtle', 'normal', 'strong']] as $key => $options)
                                <div class="st-field"><span>{{ $t($key) }}</span>
                                    <div class="st-seg">
                                        @foreach ($options as $option)
                                            <button type="button" x-on:click="data.theme.{{ $key }} = '{{ $option }}'" :aria-pressed="data.theme.{{ $key }} === '{{ $option }}'">{{ $t($key.'_'.$option) }}</button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        {{-- Corners per part: a closed chain follows Corners above, an open one has its own value. --}}
                        <div class="st-sec">
                            <h3>{{ $t('corners_parts') }}</h3>
                            <p class="st-hint">{{ $t('corners_parts_help') }}</p>
                            @foreach ($parts as $part => $max)
                                <div class="st-part" data-part="{{ $part }}" :class="{ 'is-linked': linked('{{ $part }}') }" x-on:pointerenter="mark = '{{ $part }}'" x-on:pointerleave="mark = null" x-on:focusin="mark = '{{ $part }}'" x-on:focusout="mark = null">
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
                        <div class="st-sec">
                            <h3>{{ $t('part_btn') }}</h3>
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
                        </div>
                    </section>
                    {{-- Server cards: everything about the overview's server cards (with Simplify only). --}}
                    <section x-show="pane === 'cards'" x-cloak>
                        <div class="st-sec">
                            <h3>{{ $t('tab_cards') }}</h3>
                            <p class="st-hint">{{ $t('cards_tab_help') }}</p>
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
                            <div class="st-field" x-show="data.theme.cards === 'picture'"><span>{{ $t('card_offline') }}</span>
                                <div>
                                    <div class="st-seg">
                                        @foreach (['grey', 'dark', 'picture', 'drawing', 'coloured'] as $option)
                                            <button type="button" x-on:click="offline('{{ $option }}')" :aria-pressed="data.theme.card_offline === '{{ $option }}'">{{ $t('card_offline_'.$option) }}</button>
                                        @endforeach
                                    </div>
                                    <p class="st-hint">{{ $t('card_offline_help') }}</p>
                                </div>
                            </div>
                            {{-- The Offline label: as it is (Standard), red, or a colour of the theme's own (tester Markus; Jeroen 14-12: not red by default). --}}
                            <div class="st-field"><span>{{ $t('card_offline_label') }}</span>
                                <div>
                                    <div class="st-fx-colour">
                                        <div class="st-seg">
                                            @foreach (['glass', 'red', 'own'] as $option)
                                                <button type="button" x-on:click="data.theme.card_offline_label = '{{ $option }}'; if ('{{ $option }}' === 'own' && !data.theme.card_offline_label_colour) data.theme.card_offline_label_colour = '#dc2626'" :aria-pressed="data.theme.card_offline_label === '{{ $option }}'">{{ $t('card_offline_label_'.$option) }}</button>
                                            @endforeach
                                        </div>
                                        <input type="color" x-show="data.theme.card_offline_label === 'own'" :value="data.theme.card_offline_label_colour || '#dc2626'" x-on:input="data.theme.card_offline_label_colour = $event.target.value" aria-label="{{ $t('card_offline_label') }}">
                                    </div>
                                    <p class="st-hint">{{ $t('card_offline_label_help') }}</p>
                                </div>
                            </div>
                            @foreach (['card_shade' => 100, 'card_glass' => 80] as $key => $max)
                                <div class="st-field" x-show="data.theme.cards === 'picture'"><span>{{ $t($key) }}</span><div class="st-range"><input type="range" min="0" max="{{ $max }}" x-model.number="data.theme.{{ $key }}" aria-label="{{ $t($key) }}"><output x-text="data.theme.{{ $key }} + '%'"></output></div></div>
                            @endforeach
                        </div>
                        <div class="st-sec" x-show="data.theme.cards === 'picture' && data.theme.card_offline === 'picture'">
                            <div class="st-sec-head"><h3>{{ $t('card_offline_image') }}</h3>
                                <button type="button" class="st-btn st-upload-offline" x-on:click="$wire.mountAction('uploadImage', { offline: true })"><x-filament::icon icon="tabler-upload" class="st-i" />{{ $t('image_upload') }}</button>
                            </div>
                            @forelse ($lib['images'] as $image)
                                <div class="st-file" wire:key="offline-{{ $image['id'] }}">
                                    <span class="st-thumb" style="background-image: url('{{ $image['url'] }}')"></span>
                                    <span class="st-file-meta">{{ $image['name'] }}<small>{{ number_format($image['size'] / 1024) }} KB</small></span>
                                    <button type="button" class="st-btn" x-on:click="data.theme.card_offline_image = {{ $image['id'] }}" :aria-pressed="data.theme.card_offline_image === {{ $image['id'] }}">{{ $t('use_light') }}</button>
                                </div>
                            @empty
                                <p class="st-empty">{{ $t('pictures_none') }}</p>
                            @endforelse
                        </div>
                        {{-- Card layout: every part of a server card where the theme puts it. The card is a sample; parts are
                             dragged freely and guide lines show only while one lines up (Jeroen 14-12). --}}
                        <div class="st-sec st-cl">
                            <h3>{{ $t('card_layout') }}</h3>
                            <p class="st-hint">{{ $t('card_layout_help') }}</p>
                            @unless ($cardParts)
                                <p class="st-note"><x-filament::icon icon="tabler-info-circle" class="st-i" />{{ $t('card_layout_needs') }}</p>
                            @endunless
                            <div class="st-field"><span>{{ $t('card_layout') }}</span>
                                <div class="st-seg">
                                    @foreach (['standard', 'own'] as $option)
                                        <button type="button" class="st-cl-mode-{{ $option }}" x-on:click="data.theme.card_layout = '{{ $option }}'" :aria-pressed="data.theme.card_layout === '{{ $option }}'">{{ $cl('card_layout_'.$option) }}</button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="st-cl-edit" x-show="data.theme.card_layout === 'own'" x-cloak>
                                <div class="st-field"><span>{{ $t('cl_start') }}</span>
                                    <div class="st-cl-starts">
                                        @foreach (['standard', 'neon', 'picture', 'players'] as $start)
                                            <button type="button" class="st-btn" data-cl-start="{{ $start }}" x-on:click="clStart('{{ $start }}')">{{ $cl('cl_start_'.$start) }}</button>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="st-cl-grid">
                                    <div class="st-cl-parts" role="list">
                                        @foreach (array_keys($cardLooks) as $part)
                                            <div class="st-cl-row" role="listitem" :class="{ 'is-sel': cl.sel === '{{ $part }}', 'is-off': !clP('{{ $part }}').on }">
                                                <button type="button" class="st-cl-eye" data-cl-eye="{{ $part }}" x-on:click="clEye('{{ $part }}')" :aria-pressed="!clP('{{ $part }}').on" :aria-label="(clP('{{ $part }}').on ? @js($t('cl_hide')) : @js($t('cl_show'))) + ': ' + @js($cl('cl_part_'.$part))" :title="clP('{{ $part }}').on ? @js($t('cl_hide')) : @js($t('cl_show'))">
                                                    <span x-show="clP('{{ $part }}').on"><x-filament::icon icon="tabler-eye" class="st-i" /></span><span x-show="!clP('{{ $part }}').on" x-cloak><x-filament::icon icon="tabler-eye-off" class="st-i" /></span>
                                                </button>
                                                <button type="button" class="st-cl-name" data-cl-pick="{{ $part }}" x-on:click="clPick('{{ $part }}')">{{ $cl('cl_part_'.$part) }}<small x-show="clP('{{ $part }}').when !== 'always'" x-text="clP('{{ $part }}').when === 'running' ? @js($t('pv_running')) : @js($t('pv_offline'))"></small></button>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="st-cl-board">
                                        <div class="st-cl-top">
                                            <div class="st-seg">
                                                <button type="button" x-on:click="cl.state = 'running'" :aria-pressed="cl.state === 'running'">{{ $t('pv_running') }}</button>
                                                <button type="button" class="st-cl-offline" x-on:click="cl.state = 'offline'" :aria-pressed="cl.state === 'offline'">{{ $t('pv_offline') }}</button>
                                            </div>
                                            <label class="st-cl-snap"><input type="checkbox" x-model="cl.snap">{{ $t('cl_snap') }}</label>
                                        </div>
                                        <div class="st-cl-card" x-ref="clCard" tabindex="0" aria-label="{{ $t('card_layout') }}" :style="{ ...vars(), ...clTone() }" :class="['is-' + cl.state, data.theme.cards === 'picture' ? 'is-picture' : '', 'is-' + data.theme.card_offline]"
                                            :data-glass="data.theme.card_glass" x-on:pointerdown="clDown($event)" x-on:pointermove="clMove($event)" x-on:pointerup="clUp()" x-on:pointercancel="clUp()" x-on:keydown="clKey($event)">
                                            <span class="st-cl-art" aria-hidden="true"></span>
                                            <span class="st-cl-shade" aria-hidden="true" :style="clShade()"></span>
                                            @foreach (array_keys($cardLooks) as $part)
                                                <div class="st-cl-p st-cl-{{ $part }}" data-part="{{ $part }}" x-show="clShown('{{ $part }}')" :style="clPlace('{{ $part }}')" :class="[clP('{{ $part }}').look ? 'is-' + clP('{{ $part }}').look : '', cl.sel === '{{ $part }}' ? 'is-sel' : '', cl.drag?.moved && cl.drag.k === '{{ $part }}' ? 'is-drag' : '']">
                                                    @switch($part)
                                                        @case('icon')<x-filament::icon icon="tabler-server" class="st-i" />@break
                                                        @case('egg')<x-filament::icon icon="tabler-egg" class="st-i" />@break
                                                        @case('title')<b class="st-cl-name-text">Northreach</b><span class="st-cl-logo">LOGO</span>@break
                                                        @case('motd')<span>A Minecraft Server</span>@break
                                                        @case('status')<i></i><span x-text="cl.state === 'running' ? @js($t('pv_running')) : @js($t('pv_offline'))"></span>@break
                                                        @case('dot')@break
                                                        @case('game')Minecraft @break
                                                        @case('badge')1.21.4 @break
                                                        @case('extras')Paper @break
                                                        @case('players')<span x-text="cl.state === 'running' ? '3 / 20' : '0 / 20'"></span>@break
                                                        @case('cpu')<span class="st-cl-m"><span>CPU</span><strong x-text="cl.state === 'running' ? '38%' : '0%'"></strong></span><span class="st-cl-bars"><i style="height: 30%"></i><i style="height: 55%"></i><i style="height: 40%"></i><i style="height: 70%"></i></span>@break
                                                        @case('ram')<span class="st-cl-m"><span>RAM</span><strong x-text="cl.state === 'running' ? '4.1 GB' : '0 MB'"></strong></span><span class="st-cl-bars"><i style="height: 50%"></i><i style="height: 52%"></i><i style="height: 55%"></i><i style="height: 58%"></i></span>@break
                                                        @case('open')<x-filament::icon icon="tabler-chevron-right" class="st-i" />@break
                                                    @endswitch
                                                </div>
                                            @endforeach
                                            <template x-for="g in cl.guides" :key="g.t + g.at"><i class="st-cl-guide" :class="'is-' + g.t" :style="(g.t === 'v' ? 'left:' : 'top:') + g.at + 'px'"></i></template>
                                        </div>
                                        <p class="st-hint">{{ $t('cl_drag_help') }}</p>
                                    </div>
                                    <div class="st-cl-props">
                                        @foreach ($cardLooks as $part => $looks)
                                            <div x-show="cl.sel === '{{ $part }}'" data-cl-props="{{ $part }}">
                                                <div class="st-cl-ph"><b>{{ $cl('cl_part_'.$part) }}</b>
                                                    <button type="button" class="st-cl-eye" x-on:click="clEye('{{ $part }}')" :aria-pressed="!clP('{{ $part }}').on" :aria-label="clP('{{ $part }}').on ? @js($t('cl_hide')) : @js($t('cl_show'))" :title="clP('{{ $part }}').on ? @js($t('cl_hide')) : @js($t('cl_show'))">
                                                        <span x-show="clP('{{ $part }}').on"><x-filament::icon icon="tabler-eye" class="st-i" /></span><span x-show="!clP('{{ $part }}').on" x-cloak><x-filament::icon icon="tabler-eye-off" class="st-i" /></span>
                                                    </button>
                                                </div>
                                                <div class="st-cl-f"><span>{{ $t('cl_position') }}</span>
                                                    <div class="st-cl-anchor">
                                                        @foreach (['t', 'm', 'b'] as $ay)
                                                            @foreach (['l', 'c', 'r'] as $ax)
                                                                <button type="button" data-cl-anchor="{{ $ax.$ay }}" x-on:click="clAnchor('{{ $part }}', '{{ $ax }}', '{{ $ay }}')" :aria-pressed="clP('{{ $part }}').ax === '{{ $ax }}' && clP('{{ $part }}').ay === '{{ $ay }}'" aria-label="{{ $cl('cl_at_'.$ay) }} · {{ $cl('cl_at_'.$ax) }}" title="{{ $cl('cl_at_'.$ay) }} · {{ $cl('cl_at_'.$ax) }}"><i></i></button>
                                                            @endforeach
                                                        @endforeach
                                                    </div>
                                                </div>
                                                <div class="st-cl-f"><span>{{ $t('cl_width') }}</span>
                                                    <div class="st-seg">
                                                        @foreach (['auto', 'half', 'full'] as $option)
                                                            <button type="button" x-on:click="clP('{{ $part }}').wd = '{{ $option }}'" :aria-pressed="clP('{{ $part }}').wd === '{{ $option }}'">{{ $t('cl_width_'.$option) }}</button>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                <div class="st-cl-f"><span>{{ $t('cl_when') }}</span>
                                                    <div class="st-seg">
                                                        @foreach (['always' => $t('cl_when_always'), 'running' => $t('pv_running'), 'offline' => $t('pv_offline')] as $option => $label)
                                                            <button type="button" data-cl-when="{{ $option }}" x-on:click="clWhen('{{ $part }}', '{{ $option }}')" :aria-pressed="clP('{{ $part }}').when === '{{ $option }}'">{{ $label }}</button>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                @if ($looks !== [])
                                                    <div class="st-cl-f"><span>{{ $t('cl_look') }}</span>
                                                        <div class="st-seg">
                                                            @foreach ($looks as $look)
                                                                <button type="button" data-cl-look="{{ $look }}" x-on:click="clP('{{ $part }}').look = '{{ $look }}'" :aria-pressed="clP('{{ $part }}').look === '{{ $look }}'">{{ $cl('cl_look_'.$look) }}</button>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @endif
                                                <div class="st-cl-f"><span>{{ $cl('cl_size') }}</span><div class="st-range"><input type="range" min="{{ $cardSize[0] }}" max="{{ $cardSize[1] }}" step="5" x-model.number="clP('{{ $part }}').size" aria-label="{{ $cl('cl_size') }}"><output x-text="clP('{{ $part }}').size + '%'"></output></div></div>
                                                <div class="st-cl-f"><span>{{ $t('cl_class') }}</span><code class="st-cl-code">.ps-card-part-{{ $part }}</code></div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                        @if ($layout)
                            <div class="st-sec">
                                <h3>{{ $t('layout') }}</h3>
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
                            </div>
                        @endif
                    </section>
                @else
                    <p class="st-note"><x-filament::icon icon="tabler-info-circle" class="st-i" />{{ $t('needs_simplify') }}</p>
                @endif
                {{-- Own CSS: the root administrator's own rules on top of the theme (Jeroen 14-12, tester Markus). --}}
                <section x-show="pane === 'css'" x-cloak>
                    <div class="st-sec">
                        <h3>{{ $t('css_heading') }}</h3>
                        <p class="st-hint">{{ $t('css_help') }}</p>
                        @unless ($core)
                            <p class="st-hint st-live-needs">{{ $t('live_needs') }}</p>
                        @endunless
                        <textarea class="st-css" x-ref="css" rows="16" spellcheck="false" dir="ltr" maxlength="{{ \Simplify\Themes\Support\Theme::CSS_MAX }}" x-model="data.theme.css" placeholder=".ps-server-card { border-color: #ff3b3b; }" aria-label="{{ $t('css_heading') }}"></textarea>
                    </div>
                    @if ($hooks['blocks'] !== [])
                        <div class="st-sec st-hooks">
                            <h3>{{ $t('hooks') }}</h3>
                            <p class="st-hint">{{ $t('hooks_help') }}</p>
                            <div class="st-hooks-top">
                                <div class="st-seg" role="group" aria-label="{{ $t('hooks') }}">
                                    @foreach (\Simplify\Themes\Support\Head::PAGES as $hooksPage)
                                        <button type="button" data-hooks-page="{{ $hooksPage }}" x-on:click="hk.page = '{{ $hooksPage }}'" :aria-pressed="hk.page === '{{ $hooksPage }}'">{{ $t('hooks_page_'.$hooksPage) }}</button>
                                    @endforeach
                                </div>
                                <input type="search" class="st-input st-hooks-find" x-model="hk.find" x-on:keydown.enter.prevent placeholder="{{ $t('hooks_find') }}" aria-label="{{ $t('hooks_find') }}">
                            </div>
                            <div class="st-hooks-list">
                                <template x-for="block in hooksShown()" :key="block.key">
                                    <div class="st-hook" :data-hook="block.key">
                                        <div class="st-hook-top"><b x-text="block.name"></b><span class="st-tag" x-show="block.owner && block.owner !== 'simplify'" x-text="block.owner"></span><small x-show="block.note" x-text="block.note"></small></div>
                                        <template x-for="row in block.rows" :key="row.name">
                                            <button type="button" class="st-hook-row" x-on:click="hookUse(row.name)" title="{{ $t('hooks_use') }}"><code x-text="row.name"></code><span x-text="row.does"></span></button>
                                        </template>
                                    </div>
                                </template>
                                <p class="st-hint" x-show="hooksShown().length === 0" x-cloak>{{ $t('hooks_none') }}</p>
                            </div>
                        </div>
                    @endif
                    <div class="st-sec st-made">
                        <h3>{{ $t('css_made') }}<span class="st-tag">{{ $t('css_made_read') }}</span></h3>
                        <p class="st-hint">{{ $t('css_made_help') }}</p>
                        <button type="button" class="st-btn st-made-show" x-on:click="madeCss()"><x-filament::icon icon="tabler-refresh" class="st-i" />{{ $t('css_made_show') }}</button>
                        <pre class="st-made-css" dir="ltr" tabindex="0" x-show="made !== null" x-cloak x-text="made"></pre>
                    </div>
                </section>
            </fieldset>

            {{-- Live preview: only this box wears the theme until Save --}}
            <div class="st-scrim" x-show="sheet" x-cloak x-on:click="sheet = false"></div>
            <aside class="st-side" :class="{ 'is-open': sheet }">
                {{-- On the home screen: the selected theme, and what you can do with it. --}}
                @if ($view === 'home' && $sel)
                    <div class="st-detail" data-detail="{{ $sel['name'] }}">
                        <div class="st-detail-top"><b>{{ $sel['name'] }}</b>
                            @if ($sel['builtin'])<span class="st-tag"><x-filament::icon icon="tabler-lock" class="st-i" />{{ $t('built_in') }}</span>@endif
                            @if ($sel['draft'])<span class="st-tag is-draft">{{ $t('draft') }}</span>@endif
                        </div>
                        @if ($sel['draft'])
                            <span class="st-card-meta">{{ $t('draft_help') }}</span>
                        @else
                            <span class="st-card-meta">{{ $this->meta($sel['data']) }}</span>
                            <span class="st-card-used">
                                <span class="st-card-lbl">{{ $t('used_by') }}</span>
                                @forelse ($sel['used'] as $who)
                                    <span class="st-tag is-{{ $who }}">{{ $t('tag_'.$who) }}</span>
                                @empty
                                    <span class="st-card-none">{{ $t('not_used') }}</span>
                                @endforelse
                            </span>
                        @endif
                        <div class="st-detail-acts">
                            <button type="button" class="st-btn is-primary st-open" wire:click="edit({{ $sel['id'] }})"><x-filament::icon icon="tabler-folder-open" class="st-i" />{{ $sel['draft'] ? $t('continue') : $t('open') }}</button>
                            @unless ($sel['draft'])
                                <div class="st-pop" x-data="{ open: false }" x-on:keydown.escape="open = false">
                                    <button type="button" class="st-btn st-usefor" x-on:click="open = !open" :aria-expanded="open"><x-filament::icon icon="tabler-users" class="st-i" />{{ $t('use_for') }}</button>
                                    <div class="st-menu" x-show="open" x-cloak x-on:click.outside="open = false" x-on:click="open = false">
                                        @foreach (['me' => 'you', 'admins' => 'admins', 'everyone' => 'everyone'] as $who => $tag)
                                            <button type="button" data-use="{{ $who }}" x-on:click="useFor('{{ $who }}')" aria-pressed="{{ $this->pendingUse()[$who] ? 'true' : 'false' }}"><x-filament::icon :icon="$this->pendingUse()[$who] ? 'tabler-circle-check' : 'tabler-circle'" class="st-i" />{{ $t('use_'.$who) }}</button>
                                        @endforeach
                                    </div>
                                </div>
                                <button type="button" class="st-btn st-dup" wire:click="duplicate({{ $sel['id'] }})"><x-filament::icon icon="tabler-copy" class="st-i" />{{ $t('duplicate') }}</button>
                            @endunless
                            {{-- ⋯ of the selected theme; above everything else on the page (z-index 30, P-rules: ≥ 20). --}}
                            <div class="st-pop is-end st-card-more" x-data="{ open: false }" x-on:keydown.escape="open = false">
                                <button type="button" class="st-btn st-card-dots" x-on:click="open = !open" :aria-expanded="open" aria-label="{{ $t('more') }}" title="{{ $t('more') }}"><x-filament::icon icon="tabler-dots" class="st-i" /></button>
                                <div class="st-menu" x-show="open" x-cloak x-on:click.outside="open = false" x-on:click="open = false">
                                    @unless ($sel['builtin'] || $sel['draft'])
                                        <button type="button" wire:click="mountAction('rename', { id: {{ $sel['id'] }} })"><x-filament::icon icon="tabler-forms" class="st-i" />{{ $t('rename') }}</button>
                                    @endunless
                                    @unless ($sel['draft'])
                                        <button type="button" wire:click="exportTheme({{ $sel['id'] }})"><x-filament::icon icon="tabler-download" class="st-i" />{{ $t('export') }}</button>
                                    @endunless
                                    @unless ($sel['builtin'])
                                        @unless ($sel['draft'])<hr>@endunless
                                        @if ($why = $this->inUse($sel['id']))
                                            <button type="button" disabled><x-filament::icon icon="tabler-trash" class="st-i" /><span>{{ $t('delete') }}<small>{{ $why }}</small></span></button>
                                        @else
                                            <button type="button" class="is-danger" wire:click="mountAction('deleteTheme', { id: {{ $sel['id'] }} })"><x-filament::icon icon="tabler-trash" class="st-i" />{{ $t('delete') }}</button>
                                        @endif
                                    @endunless
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
                <div class="st-side-head">
                    <b>{{ $t('preview') }}</b>
                    <div class="st-seg" x-show="!(liveOn && level === 'developer' && $wire.editing)">
                        <button type="button" x-on:click="mode = 'light'" :aria-pressed="mode === 'light'" aria-label="{{ $t('light') }}"><x-filament::icon icon="tabler-sun" class="st-i" /></button>
                        <button type="button" x-on:click="mode = 'dark'" :aria-pressed="mode === 'dark'" aria-label="{{ $t('dark') }}"><x-filament::icon icon="tabler-moon" class="st-i" /></button>
                    </div>
                    <button type="button" class="st-btn st-close" x-on:click="sheet = false" aria-label="{{ $t('close') }}"><x-filament::icon icon="tabler-x" class="st-i" /></button>
                </div>
                {{-- Developer: the real panel with the open theme's options and the CSS being typed. Only this frame wears it; nothing is stored (P-38). --}}
                @if ($editing && $liveUrls !== [])
                    <div class="st-live" x-show="level === 'developer'" x-cloak wire:ignore>
                        <div class="st-live-top">
                            <div class="st-seg" role="group" aria-label="{{ $t('live') }}">
                                @foreach ($liveUrls as $livePage => $liveUrl)
                                    <button type="button" data-live-page="{{ $livePage }}" x-on:click="live.page = '{{ $livePage }}'" :aria-pressed="live.page === '{{ $livePage }}'">{{ $t('hooks_page_'.$livePage) }}</button>
                                @endforeach
                            </div>
                            @if ($hooks['blocks'] !== [])
                                <button type="button" class="st-btn st-live-pick" x-on:click="live.pick = !live.pick; live.none = false" :aria-pressed="live.pick"><x-filament::icon icon="tabler-pointer" class="st-i" />{{ $t('live_pick') }}</button>
                            @endif
                        </div>
                        <p class="st-hint st-live-say" x-show="live.pick" x-cloak x-text="live.none ? @js($t('live_pick_none')) : @js($t('live_pick_on'))"></p>
                        <div class="st-live-box" x-ref="liveBox" :class="{ 'is-pick': live.pick }">
                            <iframe class="st-live-frame" x-ref="live" title="{{ $t('live') }}" :src="level === 'developer' ? liveUrls[live.page] : 'about:blank'" x-on:load="liveReady()"
                                :style="{ width: (100 / live.k) + '%', height: (100 / live.k) + '%', transform: 'scale(' + live.k + ')' }"></iframe>
                        </div>
                        <p class="st-hint">{{ $t('live_help') }}</p>
                    </div>
                @endif
                <div class="st-pv" x-show="!(liveOn && level === 'developer' && $wire.editing)" :style="vars()" :data-mark="mark" :data-btn="core ? data.theme.btn_style : 'solid'">
                    <div class="st-pv-bg" x-show="data.theme[bgKey()] === 'image' && pictureUrl()" :style="{ backgroundImage: 'linear-gradient(' + veil() + ', ' + veil() + '), url(' + pictureUrl() + ')', filter: 'blur(' + data.theme.blur + 'px)', backgroundSize: data.theme.fit === 'fit' ? 'contain' : (data.theme.fit === 'tile' ? 'auto' : 'cover'), backgroundRepeat: data.theme.fit === 'tile' ? 'repeat' : 'no-repeat' }"></div>
                    <canvas class="st-pv-fx" aria-hidden="true"></canvas>
                    @if ($core)
                        {{-- On Shapes the preview shows the parts themselves; pointing at a part's row marks it here. --}}
                        <div class="st-pv-in st-pv-parts" x-show="pane === 'shapes' && $wire.editing" x-cloak>
                            <span class="st-pv-cap">{{ $t('part_btn') }}</span>
                            <div class="st-pv-row"><span class="st-pv-b is-main" data-part="btn">{{ $t('save') }}</span><span class="st-pv-b" data-part="btn">{{ $t('discard') }}</span><span class="st-pv-b is-danger" data-part="btn">{{ $t('remove') }}</span><span class="st-pv-b is-icon" data-part="btn"><x-filament::icon icon="tabler-dots" class="st-i" /></span></div>
                            <span class="st-pv-cap">{{ $t('part_field') }}</span>
                            <div class="st-pv-row"><span class="st-pv-f" data-part="field">{{ $t('name') }}</span><span class="st-pv-f" data-part="field">Minecraft<x-filament::icon icon="tabler-chevron-down" class="st-i" /></span></div>
                            <span class="st-pv-cap">{{ $t('part_badge') }}</span>
                            <div class="st-pv-row"><span class="st-pv-st is-ok" data-part="badge">{{ $t('pv_running') }}</span><span class="st-pv-st is-warn" data-part="badge">{{ $t('pv_starting') }}</span><span class="st-pv-st is-no" data-part="badge">{{ $t('pv_offline') }}</span><span class="st-pv-chips"><span class="is-on" data-part="badge">{{ $t('pv_all') }}</span><span data-part="badge">Minecraft</span></span></div>
                            <span class="st-pv-cap">{{ $t('part_card') }}</span>
                            <div class="st-pv-card" data-part="card">
                                <div class="st-pv-r"><span class="st-pv-ico"></span><b>All the Mods 10</b><span class="st-pv-st is-ok" data-part="badge">{{ $t('pv_running') }}</span></div>
                                <div class="st-pv-row st-pv-acts"><span class="st-pv-b is-main" data-part="btn">{{ $t('pv_create') }}</span><span class="st-pv-b" data-part="btn">{{ $t('open') }}</span></div>
                            </div>
                            <span class="st-pv-cap">{{ $t('part_popup') }}</span>
                            <div class="st-pv-menu" data-part="popup"><span class="is-on">{{ $t('open') }}</span><span>{{ $t('duplicate') }}</span><span>{{ $t('rename') }}</span></div>
                        </div>
                        <div class="st-pv-in" x-show="!(pane === 'shapes' && $wire.editing)">
                            <div class="st-pv-top"><span class="st-pv-name">{{ filament()->getBrandName() }}</span><span class="st-pv-icon"><x-filament::icon icon="tabler-bell" class="st-i" /></span><span class="st-pv-btn">{{ $t('pv_create') }}</span></div>
                            <div class="st-pv-chips"><span class="is-on">{{ $t('pv_all') }}</span><span>Minecraft</span><span>Valheim</span></div>
                            <div class="st-pv-card">
                                <div class="st-pv-r"><span class="st-pv-ico"></span><b>All the Mods 10</b><span class="st-pv-st is-ok">{{ $t('pv_running') }}</span></div>
                                <div class="st-pv-meters"><span>CPU <em>64%</em><i><b style="width: 64%"></b></i></span><span>RAM <em>6.6 GB</em><i><b style="width: 48%"></b></i></span></div>
                                <div class="st-pv-players">12 / 20</div>
                            </div>
                            <div class="st-pv-card">
                                <div class="st-pv-r"><span class="st-pv-ico is-grey"></span><b>Valheim</b><span class="st-pv-st is-warn">{{ $t('pv_starting') }}</span></div>
                            </div>
                            <div class="st-pv-con">[12:04:11 INFO]: Done (8.214s)!<br><span class="is-warn">[12:04:15 WARN]: Can't keep up!</span><br><span class="is-ok">[12:05:02 INFO]: Kirby joined the game</span></div>
                        </div>
                    @else
                        <div class="st-pv-pel">
                            <div class="st-pv-pel-top"><i></i>{{ filament()->getBrandName() }}</div>
                            <div class="st-pv-in">
                                <div class="st-pv-top"><span class="st-pv-name">{{ $t('pv_servers') }}</span><span class="st-pv-btn">{{ $t('pv_create') }}</span></div>
                                <div class="st-pv-table">
                                    <div><span>{{ $t('name') }}</span><span>Status</span></div>
                                    <div><span>All the Mods 10</span><span class="st-pv-st is-ok">{{ $t('pv_running') }}</span></div>
                                    <div><span>Valheim</span><span class="st-pv-st is-warn">{{ $t('pv_starting') }}</span></div>
                                    <div><span>Old world</span><span class="st-pv-st is-no">{{ $t('pv_offline') }}</span></div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </aside>
        </div>

        {{-- Without Simplify, the same "Changes made" bar as Simplify's own (Simplify draws it itself). --}}
        <div class="st-unsaved" x-show="!window.SimplifyUnsaved && changed()" x-cloak>
            <x-filament::icon icon="tabler-alert-circle" class="st-i" /><b>{{ $t('changes_made') }}</b>
            <button type="button" class="st-btn" x-on:click="window.location.reload()">{{ $t('discard') }}</button>
            <button type="submit" class="st-btn is-primary">{{ $t('save') }}</button>
        </div>
    </form>

    @script
    <script>
        // Which tab and mode the editor shows, and what was last saved, kept outside the component: when Livewire draws
        // the form again after an upload, the editor stays where it was and still knows what changed (TH-B13). A new
        // visit to the page starts on Colours again.
        if (window.simplifyThemesView?.id !== $wire.$id) window.simplifyThemesView = { id: $wire.$id, tab: 'colours', mode: null, base: '', level: 'easy', open: null };
        const stView = window.simplifyThemesView;
        // Back in the new look after Save (TH-B34): the level, the tab and the place on the page as they were.
        const stKept = (() => { try { return JSON.parse(sessionStorage.getItem('simplify-themes-view')); } catch { return null; } })();
        try { sessionStorage.removeItem('simplify-themes-view'); } catch {}
        const stAgain = @js(session(\Simplify\Themes\Filament\Admin\Pages\Themes::AGAIN)) !== null && stKept && stKept.open === $wire.themeId ? stKept : null;
        if (stAgain) Object.assign(stView, { tab: stAgain.tab, mode: stAgain.mode, level: stAgain.level, open: stAgain.open });
        Alpine.data('simplifyThemes', (core) => ({
            // The fonts and pictures come from a JSON block that Livewire updates after an upload. They are not an
            // argument of x-data: a changed x-data starts the component again, which lost the tab and the changes (TH-B4).
            libText: '',
            lib: { fonts: [], uploaded: [], images: [] },
            readLib() {
                const text = this.$root.querySelector('.st-lib')?.textContent || '';
                if (text !== this.libText) { this.libText = text; try { this.lib = JSON.parse(text); } catch (e) {} }
            },
            core,
            data: $wire.$entangle('data'),
            tab: stView.tab,
            // Easy · Advanced · Developer. Not part of the theme and never saved: a theme opens in Easy every time.
            level: stView.open === $wire.themeId ? stView.level : 'easy',
            // What the editor shows: Easy's one page, the picked tab of Advanced, or Developer's CSS.
            get pane() { return this.level === 'easy' ? 'easy' : this.level === 'developer' ? 'css' : (this.tab === 'css' ? 'colours' : this.tab); },
            made: null,
            // Developer: the core's list of stable names, per page. A click on a name starts a rule with it.
            hk: { page: 'everywhere', find: '' },
            live: { page: 'overview', pick: false, none: false, k: 1 },
            liveUrls: @js((object) $liveUrls),
            liveOn: @js($liveUrls !== []),
            liveDoc() { try { const doc = this.$refs.live?.contentDocument; return doc && doc.head && doc.location.href !== 'about:blank' ? doc : null; } catch { return null; } },
            // The frame wears the open theme: the CSS its options make, then the CSS being typed (without "<", as it is saved).
            async liveStyle(options = true) {
                const doc = this.liveDoc();
                if (!doc) return;
                const put = (id, css) => { let el = doc.getElementById(id); if (!el) { el = doc.createElement('style'); el.id = id; doc.head.append(el); } el.textContent = css; };
                if (options) put('simplify-themes', await $wire.optionCss(this.data.theme));
                put('simplify-themes-css', (this.data.theme.css || '').replaceAll('<', ''));
            },
            // The frame is the panel at a desktop's width, made smaller to fit; on a narrow screen it is the phone's page.
            liveFit() { const w = this.$refs.liveBox?.clientWidth || 0; if (w) this.live.k = w < 480 ? 1 : Math.min(1, w / 1100); },
            // The names a pointer can find: every block and part of the core's list, the longest first.
            liveNames() { return new Set(this.hooks.blocks.flatMap((b) => [b.class, ...b.parts.map((p) => p.class)]).map((c) => c.replace(/^\./, ''))); },
            liveReady() {
                const doc = this.liveDoc();
                if (!doc) return;
                this.liveFit();
                this.liveStyle();
                const names = this.liveNames(), mark = 'st-live-hit';
                doc.head.append(Object.assign(doc.createElement('style'), { textContent: '.' + mark + '{outline:2px solid #f43f5e!important;outline-offset:2px!important;cursor:crosshair!important}' }));
                const find = (el) => { for (; el && el.nodeType === 1; el = el.parentElement) { const hit = [...el.classList].filter((c) => names.has(c)).sort((a, b) => b.length - a.length)[0]; if (hit) return { el, name: '.' + hit }; } return null; };
                const clear = () => doc.querySelectorAll('.' + mark).forEach((el) => el.classList.remove(mark));
                // On the window, before any listener of the page itself.
                const win = doc.defaultView;
                win.addEventListener('mouseover', (e) => { if (!this.live.pick) return; clear(); find(e.target)?.el.classList.add(mark); }, true);
                win.addEventListener('click', (e) => {
                    if (!this.live.pick) return;
                    e.preventDefault(); e.stopImmediatePropagation();
                    const hit = find(e.target);
                    clear();
                    if (!hit) { this.live.none = true; return; }
                    this.live.pick = false;
                    this.livePicked(hit.name);
                }, true);
            },
            // A picked part: its page and name in the list, and a rule for it in the CSS.
            livePicked(name) {
                const bare = name.slice(1), block = this.hooks.blocks.find((b) => b.class.replace(/^\./, '') === bare || b.parts.some((p) => p.class.replace(/^\./, '') === bare));
                if (block) { this.hk.page = block.page; this.hk.find = bare; }
                this.hookUse(name);
            },
            hooks: @js($hooks),
            hooksShown() {
                const find = this.hk.find.trim().toLowerCase(), has = (row) => !find || (row.name + ' ' + row.does).toLowerCase().includes(find);
                // The core lists a class by its name; in CSS it starts with a dot.
                const dot = (name) => name.startsWith('.') ? name : '.' + name;
                const blocks = this.hooks.blocks.filter((b) => b.page === this.hk.page).map((b) => ({ key: b.class, name: b.name || b.class, owner: b.owner, note: b.note,
                    rows: [{ name: dot(b.class), does: b.does }, ...b.parts.map((p) => ({ name: dot(p.class), does: p.does })), ...b.states.map((p) => ({ name: p.selector, does: p.does })), ...b.vars.map((p) => ({ name: p.name, does: p.does }))] }));
                if (this.hk.page === 'everywhere' && this.hooks.tokens.length) blocks.unshift({ key: 'tokens', name: @js($t('hooks_tokens')), owner: '', note: '', rows: this.hooks.tokens.map((p) => ({ name: p.name, does: p.does })) });
                return blocks.map((b) => ({ ...b, rows: b.rows.filter(has) })).filter((b) => b.rows.length);
            },
            hookUse(name) {
                const rule = name.startsWith('--') ? ':root { ' + name + ': ; }' : name + ' {\n  \n}', css = this.data.theme.css || '';
                this.data.theme.css = css + (css && !css.endsWith('\n') ? '\n' : '') + rule + '\n';
                this.$nextTick(() => { const el = this.$refs.css; el.focus(); el.scrollTop = el.scrollHeight; });
            },
            async madeCss() { this.made = this.pretty(await $wire.optionCss(this.data.theme)); },
            // One rule per line, so the options' CSS can be read.
            pretty(css) { return css.replace(/}(?!\s*$)/g, '}\n').replace(/\n(?=[^{}]*})/g, ' '); },
            easyColour(v) { this.data.theme.light.accent = v; this.data.theme.dark.accent = this.mix(v, '#ffffff', .25); },
            easyBgNow() { const t = this.data.theme; return t.effect === 'stars' && t.bg === 'plain' ? 'stars' : t.effect !== 'none' ? null : t.bg === t.bg_dark ? t.bg : null; },
            // One background for light and dark. A picture: the one the theme has, or the first uploaded one.
            easyBg(kind) {
                const t = this.data.theme, bg = kind === 'stars' ? 'plain' : kind;
                if (bg === 'image') { const first = this.lib.images[0]?.id ?? null; t.image ??= first; t.image_dark ??= t.image; if (t.image === null) return; }
                t.bg = bg; t.bg_dark = bg;
                this.pickEffect(kind === 'stars' ? 'stars' : 'none');
            },
            // A change made by a button that is not a field. Here and not on the server: Simplify takes what the server
            // sends back as the new starting point, and "Changes made" would never come (TH-B13, TH-B31).
            change(make) {
                window.SimplifyUnsaved?.check();
                make();
                return new Promise((done) => this.$nextTick(() => { window.SimplifyUnsaved?.check(); done(); }));
            },
            clone(value) { return JSON.parse(JSON.stringify(value)); },
            // Use for…: me, admins or everyone, on or off. Drawn again for the marks in the menus.
            async useFor(who) {
                await this.change(() => { this.data.use = { ...this.data.use, [who]: !this.data.use[who] }; });
                $wire.$refresh();
            },
            // Pick a look: all of another theme's look, but what Easy says stays does stay (TH-B32).
            async takeLook(id) {
                const look = await $wire.look(id), t = this.data.theme;
                if (!look) return;
                const keep = [...(t.css ? ['css'] : []), ...(t.card_layout === 'own' ? ['card_layout', 'card_parts'] : []), ...this.parts.filter((part) => t[part] !== null)];
                this.change(() => { this.data.theme = { ...look, ...Object.fromEntries(keep.map((key) => [key, this.clone(t[key])])) }; });
            },
            parts: ['card', 'btn', 'field', 'badge', 'popup'].map((part) => 'radius_' + part),
            // The box that scrolls around the page: with Simplify the Admin page's card, else the window.
            scroller() {
                for (let el = this.$root.parentElement; el; el = el.parentElement) if (el.scrollHeight > el.clientHeight + 1 && /auto|scroll/.test(getComputedStyle(el).overflowY)) return el;
                return document.scrollingElement;
            },
            toTop() { this.$nextTick(() => { this.scroller().scrollTop = 0; }); },
            // What Easy does not show: corners per part, an own card layout and own CSS. They stay until removed here.
            easyMore() { const t = this.data.theme; return !!t.css || t.card_layout === 'own' || this.parts.some((part) => t[part] !== null); },
            easyClear() { const t = this.data.theme; t.css = null; t.card_layout = 'standard'; this.parts.forEach((part) => { t[part] = null; }); },
            mode: stView.mode || (document.documentElement.classList.contains('dark') ? 'dark' : 'light'),
            sheet: false,
            mark: null,
            base: '',
            // The New theme wizard: its step and what was picked. The draft itself (data) only changes on the server.
            wiz: { step: 1, mode: 'fresh', accent: '', accentDark: '', font: 'inter', radius: 14, name: '' },
            wizReset(keep) {
                const t = this.data.theme, w = this.wiz;
                Object.assign(w, { accent: t.light.accent, accentDark: t.dark.accent, font: t.font, radius: t.radius });
                if (!keep) Object.assign(w, { step: 1, mode: 'fresh', name: this.data.name });
            },
            // The dark accent follows the light one, as "Make dark from light" does.
            wizAccent(v) { this.wiz.accent = v; this.wiz.accentDark = this.mix(v, '#ffffff', .25); },
            wizFinish() { const w = this.wiz; $wire.finishWizard(w.name, w.accent, w.accentDark, w.font, w.radius); },
            // The theme the live preview draws: in the wizard, the draft with what was picked on top.
            th() {
                const t = this.data.theme, w = this.wiz;
                return $wire.wizard && w.accent ? { ...t, light: { ...t.light, accent: w.accent }, dark: { ...t.dark, accent: w.accentDark }, font: w.font, radius: w.radius } : t;
            },
            init() {
                this.readLib();
                new MutationObserver(() => this.readLib()).observe(this.$root, { childList: true, subtree: true, characterData: true });
                if (stView.base) this.base = stView.base; else this.remember();
                this.$watch('tab', (v) => { stView.tab = v; });
                stView.open = $wire.themeId; stView.level = this.level;
                this.$watch('level', (v) => { stView.level = v; this.live.pick = false; this.toTop(); if (v === 'developer') this.$nextTick(() => { this.liveFit(); this.liveStyle(); }); });
                this.$watch('data.theme.css', () => this.liveStyle(false));
                window.addEventListener('resize', () => this.liveFit());
                // Another theme opened: Easy again.
                $wire.$watch('themeId', (id) => {
                    stView.open = id; this.level = 'easy'; this.made = null;
                    // On a narrow screen the selected theme and its buttons are above the cards, out of sight (TH-B37).
                    if (!$wire.editing && !$wire.wizard && innerWidth <= 900) setTimeout(() => this.$root.querySelector('.st-detail')?.scrollIntoView({ block: 'center' }), 50);
                });
                // Another screen (a theme opened, back to all themes) starts at its top, not where the last one was (TH-B33).
                for (const screen of ['editing', 'wizard']) $wire.$watch(screen, () => this.toTop());
                window.addEventListener('pagehide', () => {
                    if (!this.$root.isConnected) return;
                    try { sessionStorage.setItem('simplify-themes-view', JSON.stringify({ open: $wire.themeId, level: this.level, tab: this.tab, mode: stView.mode, top: this.scroller().scrollTop })); } catch {}
                });
                if (stAgain) setTimeout(() => { this.scroller().scrollTop = stAgain.top; }, 100);
                this.$watch('mode', (v) => { stView.mode = v; });
                // In Simplify's Admin page the title band (breadcrumb, buttons, subtitle) stays on top while the card
                // scrolls: the tabs and the preview stay right under it, however tall it is.
                const head = document.querySelector('.fi-main .fi-header');
                if (head && window.ResizeObserver) new ResizeObserver(() => this.$root.style.setProperty('--st-top', head.offsetHeight + 'px')).observe(head);
                // The moving background: the effect tiles and the live preview share the panel's own drawing script.
                const start = () => {
                    this.$root.querySelectorAll('.st-fx-thumb').forEach((cv) => window.SimplifyThemesFx.run(cv, () => this.effect(cv.dataset.fx, true)));
                    window.SimplifyThemesFx.run(this.$root.querySelector('.st-pv-fx'), () => this.effect(this.data.theme.effect, false));
                };
                window.SimplifyThemesFx ? start() : window.addEventListener('simplify-themes-fx', start, { once: true });
            },
            fxStart: @js(\Simplify\Themes\Support\Effects::START),
            fxOwn: @js(\Simplify\Themes\Support\Effects::OWN),
            fxBands: @js(\Simplify\Themes\Support\Effects::BANDS),
            pickEffect(type) { this.data.theme.effect = type; this.data.theme.fx_dir = this.fxStart[type]; },
            // What one canvas draws: a tile shows the effect plainly, the preview with this theme's settings.
            effect(type, thumb) {
                const t = this.th(), p = this.palette(), dark = this.mode === 'dark' ? 1 : 0;
                const own = this.fxOwn[type] ? this.fxOwn[type][dark] : 'accent', col = t.fx_colour || (own === 'accent' ? p.accent : own);
                const bands = t.fx_colour ? [col + '55', col + '33', col + '22'] : this.fxBands[dark];
                return thumb
                    ? { type, thumb, amount: 160, speed: 100, size: 100, strength: 100, glow: 0, dir: this.fxStart[type], col, bands }
                    : { type, amount: t.fx_amount, speed: t.fx_speed, size: t.fx_size, strength: t.fx_strength, glow: t.fx_glow, dir: t.fx_dir, col, bands };
            },
            // The direction dial: drag round it, or the arrow keys in steps of 15 degrees.
            dial(e, down, set) {
                const el = e.currentTarget;
                if (down) el.setPointerCapture(e.pointerId); else if (!el.hasPointerCapture(e.pointerId)) return;
                const r = el.getBoundingClientRect(), deg = Math.atan2(e.clientX - r.left - r.width / 2, -(e.clientY - r.top - r.height / 2)) * 180 / Math.PI;
                set((Math.round(deg / 5) * 5 + 360) % 360);
            },
            dialKey(e, now, set) {
                const step = { ArrowRight: 15, ArrowUp: 15, ArrowLeft: -15, ArrowDown: -15 }[e.key];
                if (step) { e.preventDefault(); set((now + step + 360) % 360); }
            },
            // The gradient of the mode the live preview shows; Gradient.php draws the same on the panel.
            gsel: 0,
            gdrag: null,
            squeezed: null,
            gPresets: @js(\Simplify\Themes\Support\Gradient::PRESETS),
            g() { return this.data.theme.grad[this.mode]; },
            gradCss(g, bar) {
                const k = g.repeat && !bar ? g.size / 100 : 1;
                const st = g.stops.map((s, i) => ({ c: s.c, p: s.p, m: g.mids[i] ?? 50 })).sort((a, b) => a.p - b.p);
                if (g.repeat) { st[st.length - 1].m = g.wrap; st.push({ c: st[0].c, p: 100 + st[0].p, m: 50 }); }
                const list = st.map((s, i) => `${s.c} ${s.p * k}%` + (st[i + 1] ? `, ${(s.p + (st[i + 1].p - s.p) * s.m / 100) * k}%` : '')).join(', ');
                if (bar) return `linear-gradient(90deg, ${list})`;
                const r = g.repeat ? 'repeating-' : '';
                if (g.type === 'radial') return `${r}radial-gradient(circle at ${g.cx}% ${g.cy}%, ${list})`;
                if (g.type === 'conic') return `${r}conic-gradient(from ${g.angle}deg at ${g.cx}% ${g.cy}%, ${list})`;
                return `${r}linear-gradient(${g.angle}deg, ${list})`;
            },
            order() { const g = this.g(); return g.stops.map((s, i) => i).sort((a, b) => g.stops[a].p - g.stops[b].p); },
            // The diamonds: one between each pair of colours, and when it repeats one for the seam back to the first.
            mids() {
                const g = this.g(), o = this.order(), out = o.slice(0, -1).map((i, n) => ({ key: i, left: g.stops[i].p + (g.stops[o[n + 1]].p - g.stops[i].p) * (g.mids[i] ?? 50) / 100 }));
                if (g.repeat) { const a = g.stops[o[o.length - 1]].p; out.push({ key: 'wrap', left: Math.min(100, a + (100 + g.stops[o[0]].p - a) * g.wrap / 100) }); }
                return out;
            },
            gpct(e) { const r = this.$refs.gbar.getBoundingClientRect(); return Math.max(0, Math.min(100, (e.clientX - r.left) / r.width * 100)); },
            barDown(e) {
                const g = this.g(), stop = e.target.closest('[data-stop]'), mid = e.target.closest('[data-mid]');
                this.$refs.gbar.setPointerCapture(e.pointerId); e.preventDefault();
                if (mid) { this.gdrag = { mid: mid.dataset.mid === 'wrap' ? 'wrap' : +mid.dataset.mid }; return; }
                if (stop) { this.gsel = +stop.dataset.stop; this.gdrag = { stop: this.gsel }; return; }
                if (g.stops.length >= {{ \Simplify\Themes\Support\Gradient::MAX }}) return;
                g.stops.push({ c: (g.stops[this.gsel] || g.stops[0]).c, p: Math.round(this.gpct(e)) }); g.mids.push(50);
                this.gsel = g.stops.length - 1; this.gdrag = { stop: this.gsel };
            },
            barMove(e) {
                if (!this.gdrag || !this.$refs.gbar.hasPointerCapture(e.pointerId)) return;
                const g = this.g(), p = this.gpct(e), o = this.order(), d = this.gdrag;
                const between = (a, b) => Math.round(Math.max(5, Math.min(95, (p - a) / ((b - a) || 1) * 100)));
                if (d.mid === 'wrap') { g.wrap = between(g.stops[o[o.length - 1]].p, 100 + g.stops[o[0]].p); return; }
                if (d.mid !== undefined) { g.mids[d.mid] = between(g.stops[d.mid].p, g.stops[o[o.indexOf(d.mid) + 1]].p); return; }
                if (e.clientY > this.$refs.gbar.getBoundingClientRect().bottom + 46 && g.stops.length > 2) { this.removeStop(d.stop); this.gdrag = null; return; }
                g.stops[d.stop].p = Math.round(p);
            },
            removeStop(i) { const g = this.g(); if (g.stops.length > 2) { g.stops.splice(i, 1); g.mids.splice(i, 1); this.gsel = 0; } },
            setRepeat(on) {
                const g = this.g(), ps = g.stops.map((s) => s.p), key = this.mode + JSON.stringify(g.stops.map((s) => s.c));
                g.repeat = on;
                // Room for the seam: when the colours fill the whole bar, they move closer together first. Turned off
                // again before anything else changed, they go back where they were.
                if (on && 100 + Math.min(...ps) - Math.max(...ps) < 15) {
                    g.stops.forEach((s) => { s.p = Math.round(s.p * .75); });
                    this.squeezed = { key, before: ps, after: g.stops.map((s) => s.p) };
                } else if (!on && this.squeezed?.key === key && JSON.stringify(ps) === JSON.stringify(this.squeezed.after)) {
                    g.stops.forEach((s, i) => { s.p = this.squeezed.before[i]; });
                }
                if (!on) this.squeezed = null;
            },
            usePreset(list) {
                const g = this.g(), p = this.palette();
                const stops = list ? list.map(([c, at]) => ({ c, p: at })) : [{ c: p.bg, p: 0 }, { c: this.mix(p.bg, p.accent, .22), p: 100 }];
                g.stops = stops; g.mids = stops.map(() => 50); this.gsel = 0;
            },
            remember() { this.base = stView.base = JSON.stringify(this.data); },
            changed() { return this.base !== '' && JSON.stringify(this.data) !== this.base; },
            hex(v) { return /^#[0-9a-f]{6}$/i.test(v || '') ? v.toLowerCase() : '#888888'; },
            rgb(h) { h = this.hex(h); return [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16)); },
            mix(a, b, w) { const x = this.rgb(a), y = this.rgb(b); return '#' + x.map((v, i) => Math.round(v * (1 - w) + y[i] * w).toString(16).padStart(2, '0')).join(''); },
            lum(h) { return this.rgb(h).map(v => { v /= 255; return v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4; }).reduce((s, v, i) => s + v * [.2126, .7152, .0722][i], 0); },
            ratio(a, b) { const [x, y] = [this.lum(a), this.lum(b)].sort((p, q) => q - p); return (x + .05) / (y + .05); },
            on(c) { return this.ratio(c, '#ffffff') >= this.ratio(c, '#111118') ? '#ffffff' : '#111118'; },
            font(key, generic) { const f = [...this.lib.fonts, ...this.lib.uploaded].find(x => x.key === key); return f ? f.stack : 'inherit'; },
            // The colours of one mode; without a mode, of the one the preview shows.
            palette(mode) {
                const t = this.th();
                mode = mode || this.mode;
                if (core) return t[mode];
                // Pelican makes every grey from one colour, and a lighter accent for dark mode.
                const g = this.hex(t.gray), L = mode === 'light', l = t.light;
                return L
                    ? { accent: l.accent, bg: this.mix(g, '#ffffff', .96), surface: '#ffffff', raised: this.mix(g, '#ffffff', .92), line: this.mix(g, '#ffffff', .82), ink: this.mix(g, '#000000', .8), muted: g, ok: l.ok, warn: l.warn, danger: l.danger }
                    : { accent: this.mix(l.accent, '#ffffff', .25), bg: this.mix(g, '#000000', .88), surface: this.mix(g, '#000000', .8), raised: this.mix(g, '#000000', .7), line: this.mix(g, '#000000', .62), ink: this.mix(g, '#ffffff', .96), muted: this.mix(g, '#ffffff', .45), ok: this.mix(l.ok, '#ffffff', .45), warn: this.mix(l.warn, '#ffffff', .45), danger: this.mix(l.danger, '#ffffff', .45) };
            },
            // Light and dark both: a theme is used in both, whichever the preview shows.
            readability() {
                const names = @js(['light' => $t('light'), 'dark' => $t('dark')]);
                return ['light', 'dark'].flatMap((mode) => {
                    const p = this.palette(mode), b = this.buttonColour(mode);
                    return [
                        { key: mode + 'text', label: names[mode] + ' · ' + @js($t('contrast_text')), ratio: this.ratio(p.ink, p.surface) },
                        { key: mode + 'muted', label: names[mode] + ' · ' + @js($t('contrast_muted')), ratio: this.ratio(p.muted, p.surface) },
                        { key: mode + 'button', label: names[mode] + ' · ' + @js($t('contrast_button')), ratio: this.ratio(this.on(b), b) },
                    ];
                });
            },
            // Corners per part (Theme::corner does the same on the panel): a part without its own value follows Corners.
            round: @js($round),
            linked(part) { return this.data.theme['radius_' + part] === null || this.data.theme['radius_' + part] === undefined; },
            corner(part) {
                const t = this.th();
                if (!this.linked(part)) return t['radius_' + part];
                return part === 'btn' || part === 'field' ? Math.round(t.radius * .72) : part === 'badge' ? this.round : t.radius;
            },
            // Unlinking starts from what the part has now, so nothing jumps.
            chain(part) { this.data.theme['radius_' + part] = this.linked(part) ? this.corner(part) : null; },
            cornerText(v) { return v >= this.round ? @js($t('round')) : v + 'px'; },
            cornerPx(part) { const v = this.corner(part); return v >= this.round ? '999px' : v + 'px'; },
            // The main button's colour in one mode: its own, or the accent.
            buttonColour(mode) { const t = this.th(); return (core && t[mode === 'dark' ? 'btn_colour_dark' : 'btn_colour']) || this.palette(mode).accent; },
            buttonFollows(on) {
                const t = this.data.theme;
                t.btn_colour = on ? null : t.light.accent; t.btn_colour_dark = on ? null : t.dark.accent;
            },
            // Fade: the light background colour over the picture in light mode, black in dark mode (as on the panel).
            veil() { const [r, g, b] = this.mode === 'light' ? this.rgb(this.data.theme.light.bg) : [0, 0, 0]; return 'rgb(' + r + ' ' + g + ' ' + b + ' / ' + (this.data.theme.dim / 100) + ')'; },
            bgNames: @js(['plain' => $t('bg_plain'), 'gradient' => $t('bg_gradient'), 'image' => $t('bg_image')]),
            bgKey() { return this.mode === 'dark' ? 'bg_dark' : 'bg'; },
            // The picture of the mode being changed: dark falls back to the light one.
            picture() { const t = this.data.theme; return this.mode === 'dark' && t.image_dark ? t.image_dark : t.image; },
            // A new font or picture is picked here, not on the server: Simplify takes what the server sends back as
            // the new starting point, and the change would not count as one (TH-B13). After that answer, once the form
            // has been drawn again: Simplify first takes the form as it is, then sees the pick as a change.
            uploaded(detail) {
                setTimeout(() => {
                    window.SimplifyUnsaved?.check();
                    if (detail.font) this.data.theme.font = detail.font;
                    if (detail.image && detail.offline) { this.data.theme.card_offline_image = detail.image; this.data.theme.card_offline = 'picture'; }
                    // Easy has one background for light and dark (TH-B35).
                    else if (detail.image && this.level === 'easy') { this.data.theme.image = this.data.theme.image_dark = detail.image; this.easyBg('image'); }
                    else if (detail.image) { this.mode = detail.dark ? 'dark' : 'light'; this.usePicture(detail.image); }
                    this.$nextTick(() => window.SimplifyUnsaved?.check());
                }, 300);
            },
            // Card layout (Server cards): the sample card's parts are dragged freely. A place is kept from the nearest
            // corner, edge or the middle in percent of the card, in steps of a half (Theme::cardParts, Css::place).
            cl: { sel: 'status', state: 'offline', snap: true, drag: null, guides: [] },
            clBase: @js(\Simplify\Themes\Support\Presets::CARD),
            clP(k) { return this.data.theme.card_parts?.[k] || this.clBase[k]; },
            clShown(k) { const p = this.clP(k); return p.on && (p.when === 'always' || p.when === this.cl.state); },
            clPlace(k) {
                const p = this.clP(k), w = { half: '43%', full: '90%' }[p.wd];
                return (p.ax === 'r' ? 'right:' + p.x + '%' : 'left:' + (p.ax === 'c' ? 50 + p.x : p.x) + '%') + ';' + (p.ay === 'b' ? 'bottom:' + p.y + '%' : 'top:' + (p.ay === 'm' ? 50 + p.y : p.y) + '%')
                    + ';translate:' + (p.ax === 'c' ? '-50%' : '0') + ' ' + (p.ay === 'm' ? '-50%' : '0') + (w ? ';width:' + w : '') + ';zoom:' + p.size / 100 + ';text-align:' + { l: 'start', c: 'center', r: 'end' }[p.ax];
            },
            // The Offline label's colour, only where the theme picked one (Offline label: Red or Own colour).
            clTone() { const t = this.data.theme, c = t.card_offline_label === 'own' ? t.card_offline_label_colour : t.card_offline_label === 'red' ? this.palette().danger : null; return c ? { '--st-cl-off': c } : {}; },
            clShade() { const s = this.data.theme.cards === 'picture' ? this.data.theme.card_shade / 100 : 0; return 'box-shadow:inset 0 110px 70px -50px rgb(0 0 0 / ' + s * .9 + '),inset 0 -130px 80px -50px rgb(0 0 0 / ' + Math.min(1, s * 1.1) + ')'; },
            // A part that only shows while running or offline: the sample card switches to that state.
            clSee(k) { const p = this.clP(k); if (p.on && p.when !== 'always') this.cl.state = p.when; },
            clPick(k) { this.cl.sel = k; this.clSee(k); },
            clEye(k) { const p = this.clP(k); p.on = !p.on; this.cl.sel = k; this.clSee(k); },
            clWhen(k, when) { this.clP(k).when = when; this.clSee(k); },
            clAnchor(k, ax, ay) { Object.assign(this.clP(k), { ax, ay, x: ax === 'c' ? 0 : 5, y: ay === 'm' ? 0 : 5.5 }); },
            // A finished layout to start from: the standard one with a few changes.
            clStart(name) {
                const b = JSON.parse(JSON.stringify(this.clBase)), set = (k, v) => Object.assign(b[k], v);
                if (name === 'neon') {
                    ['icon', 'egg', 'game', 'motd', 'badge', 'extras'].forEach((k) => set(k, { on: false }));
                    set('players', { ay: 't', x: 4, y: 4, look: 'pill' }); set('dot', { on: true }); set('title', { ax: 'c', x: 0, y: 22, wd: 'auto' });
                    set('status', { ax: 'c', ay: 'm', x: 0, y: 6, look: 'neon', size: 190, when: 'offline' }); set('cpu', { when: 'running' }); set('ram', { when: 'running' });
                } else if (name === 'picture') {
                    Object.keys(b).forEach((k) => set(k, { on: false }));
                    set('dot', { on: true }); set('status', { on: true, ax: 'c', ay: 'b', x: 0, y: 6, when: 'offline' });
                } else if (name === 'players') {
                    ['cpu', 'ram', 'open'].forEach((k) => set(k, { on: false }));
                    set('players', { ax: 'c', x: 0, y: 12, look: 'text', size: 220 });
                }
                this.data.theme.card_parts = b;
            },
            // A box in pixels within the card becomes a kept place; the third of the card its middle is in says from what.
            clSet(k, l, t, w, h) {
                const c = this.$refs.clCard, W = c.clientWidth, H = c.clientHeight, p = this.clP(k), half = (v) => Math.round(v * 2) / 2;
                l = Math.max(0, Math.min(W - w, l)); t = Math.max(0, Math.min(H - h, t));
                const cx = (l + w / 2) / W, cy = (t + h / 2) / H;
                p.ax = cx < .36 ? 'l' : cx > .64 ? 'r' : 'c'; p.ay = cy < .36 ? 't' : cy > .64 ? 'b' : 'm';
                p.x = half((p.ax === 'l' ? l : p.ax === 'r' ? W - l - w : l + w / 2 - W / 2) / W * 100);
                p.y = half((p.ay === 't' ? t : p.ay === 'b' ? H - t - h : t + h / 2 - H / 2) / H * 100);
            },
            clBox(el) { const c = this.$refs.clCard.getBoundingClientRect(), r = el.getBoundingClientRect(); return { l: r.left - c.left - this.$refs.clCard.clientLeft, t: r.top - c.top - this.$refs.clCard.clientTop, w: r.width, h: r.height }; },
            clDown(e) {
                const el = e.target.closest('.st-cl-p');
                if (!el) return;
                const b = this.clBox(el);
                this.cl.sel = el.dataset.part;
                this.cl.drag = { k: el.dataset.part, moved: false, x0: e.clientX, y0: e.clientY, l: b.l, t: b.t, w: b.w, h: b.h, hx: null, hy: null };
                this.$refs.clCard.setPointerCapture(e.pointerId);
            },
            // Guides: the card's edge (5%) and middle, and the edges and middle of the other parts. A line catches
            // within 8 pixels and lets go at 12, so a part does not flicker at the border. Alt places without them.
            clMove(e) {
                const d = this.cl.drag;
                if (!d || (!d.moved && Math.hypot(e.clientX - d.x0, e.clientY - d.y0) < 4)) return;
                d.moved = true;
                const c = this.$refs.clCard, W = c.clientWidth, H = c.clientHeight;
                let l = d.l + e.clientX - d.x0, t = d.t + e.clientY - d.y0;
                const guides = [];
                if (this.cl.snap && !e.altKey) {
                    const xs = [W * .05, W / 2, W * .95], ys = [H * .055, H / 2, H * .945];
                    c.querySelectorAll('.st-cl-p').forEach((o) => {
                        if (o.dataset.part === d.k || o.offsetParent === null) return;
                        const b = this.clBox(o); xs.push(b.l, b.l + b.w / 2, b.l + b.w); ys.push(b.t, b.t + b.h / 2, b.t + b.h);
                    });
                    const snap = (points, lines, held) => {
                        let best = null;
                        for (const line of lines) for (const point of points) {
                            const by = line - point, reach = held !== null && Math.abs(line - held) < .5 ? 12 : 8;
                            if (Math.abs(by) <= reach && (!best || Math.abs(by) < Math.abs(best.by))) best = { by, line };
                        }
                        return best;
                    };
                    const sx = snap([l, l + d.w / 2, l + d.w], xs, d.hx), sy = snap([t, t + d.h / 2, t + d.h], ys, d.hy);
                    d.hx = sx ? sx.line : null; d.hy = sy ? sy.line : null;
                    if (sx) { l += sx.by; guides.push({ t: 'v', at: Math.round(sx.line) }); }
                    if (sy) { t += sy.by; guides.push({ t: 'h', at: Math.round(sy.line) }); }
                }
                this.cl.guides = guides;
                this.clSet(d.k, l, t, d.w, d.h);
            },
            clUp() { this.cl.drag = null; this.cl.guides = []; },
            // Arrow keys move the selected part half a percent, with Shift five times as far.
            clKey(e) {
                const by = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key];
                const el = by && this.$refs.clCard.querySelector('.st-cl-p[data-part="' + this.cl.sel + '"]');
                if (!el || el.offsetParent === null) return;
                e.preventDefault();
                const b = this.clBox(el), c = this.$refs.clCard, step = (e.shiftKey ? 2.5 : .5) / 100;
                this.clSet(this.cl.sel, b.l + by[0] * step * c.clientWidth, b.t + by[1] * step * c.clientHeight, b.w, b.h);
            },
            // Own picture needs a picture: until one is picked, the first uploaded one (none yet: upload one).
            offline(option) {
                const t = this.data.theme;
                t.card_offline = option;
                if (option === 'picture' && t.card_offline_image === null && this.lib.images.length) t.card_offline_image = this.lib.images[0].id;
            },
            usePicture(id) {
                const t = this.data.theme;
                if (this.mode === 'dark') t.image_dark = id; else t.image = id;
                t[this.bgKey()] = 'image';
            },
            pictureUrl() {
                const id = this.picture();
                const image = this.lib.images.find(i => i.id === id);
                return image ? image.url : '';
            },
            vars() {
                const t = this.th(), p = this.palette();
                const glass = core && t[this.bgKey()] !== 'plain' ? t.glass : 0;
                const shadow = { none: 'none', soft: '0 4px 14px rgb(0 0 0 / .12)', strong: '0 10px 28px rgb(0 0 0 / .28)' }[core ? t.shadow : 'soft'];
                const line = !core ? p.line : t.lines === 'subtle' ? this.mix(p.line, p.surface, .45) : t.lines === 'strong' ? this.mix(p.line, p.ink, .18) : p.line;
                const follow = core && t.console === 'follow', button = this.buttonColour(this.mode);
                const parts = core ? Object.fromEntries(@js(array_keys($parts)).map((part) => ['--pv-r-' + part, this.cornerPx(part)])) : {};
                return {
                    ...parts, '--pv-btn': button, '--pv-btn-on': this.on(button), '--pv-bh': { compact: 26, normal: 30, large: 36 }[core ? t.btn_size : 'normal'] + 'px',
                    '--pv-bg': t[this.bgKey()] === 'gradient' ? this.gradCss(this.g(), false) : p.bg,
                    '--pv-surface': glass ? `color-mix(in srgb, ${p.surface} ${100 - glass}%, transparent)` : p.surface,
                    '--pv-raised': p.raised, '--pv-ink': p.ink, '--pv-muted': p.muted, '--pv-line': line,
                    '--pv-accent': p.accent, '--pv-on': this.on(p.accent), '--pv-ok': p.ok, '--pv-warn': p.warn, '--pv-danger': p.danger,
                    '--pv-r': (core ? t.radius : 12) + 'px', '--pv-d': core ? { compact: .85, normal: 1, roomy: 1.1 }[t.density] : 1, '--pv-shadow': shadow,
                    '--pv-font': t.font === 'inter' ? 'inherit' : this.font(t.font), '--pv-head': t.head === 'inter' ? 'inherit' : this.font(t.head), '--pv-mono': this.font(t.mono),
                    '--pv-con-bg': follow ? p.surface : '#131a20', '--pv-con-ink': follow ? p.ink : '#e4e4e7', '--pv-con-line': follow ? line : '#2c2c33',
                };
            },
            darkFromLight() {
                const l = this.data.theme.light, a = l.accent;
                this.data.theme.dark = { ...this.data.theme.dark, accent: this.mix(a, '#ffffff', .25), bg: this.mix(a, '#000000', .92), surface: this.mix(a, '#000000', .87), raised: this.mix(a, '#000000', .82), ink: '#ededf2', muted: '#b0b0bb', line: this.mix(a, '#000000', .76) };
                this.mode = 'dark';
            },
            fromAccent() {
                const m = this.mode, a = this.data.theme[m].accent, L = m === 'light', to = L ? '#ffffff' : '#000000';
                Object.assign(this.data.theme[m], { bg: this.mix(a, to, L ? .94 : .92), raised: this.mix(a, to, L ? .88 : .82), line: this.mix(a, to, L ? .8 : .74) });
            },
        }));
    </script>
    @endscript
</x-filament-panels::page>
