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
        // The example is the panel's own pages, in a frame beside the settings. Pelican itself forbids every frame;
        // Simplify allows the panel's own, so without Simplify a drawn example takes its place.
        $liveUrls = $core ? \Simplify\Themes\Support\Head::livePages() : [];
        // Advanced: the parts of each page of the panel, then the ones every page shares. Pelican alone has no tokens for
        // the rest.
        $pages = ['overview' => ['cards', 'offline', 'place', ...($layout ? ['overview'] : [])], 'server' => ['console'], 'admin' => []];
        $folds = $core ? [...$pages, 'everywhere' => ['colours', 'background', 'fonts', 'corners', 'buttons', 'depth']] : ['everywhere' => ['colours', 'background', 'fonts']];
        $foldName = fn (string $part) => $t(['cards' => 'tab_cards', 'offline' => 'card_offline', 'place' => 'part_place', 'overview' => 'layout', 'console' => 'console', 'colours' => 'tab_colours',
            'background' => 'tab_background', 'fonts' => 'tab_fonts', 'corners' => 'corners', 'buttons' => 'part_btn', 'depth' => 'part_depth'][$part]);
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

    <form wire:submit="save" data-simplify-unsaved="data" class="st s-fit {{ $core ? 'st-core' : 'st-pelican' }}" data-view="{{ $editing ? 'editor' : 'home' }}"
        x-data="simplifyThemes(@js($core))" x-on:simplify-themes-opened.window="$nextTick(() => remember())" x-on:simplify-themes-uploaded.window="uploaded($event.detail)"
        x-on:simplify-themes-use.window="$wire.mountAction('useTheme', { id: $event.detail.id })" x-on:simplify-themes-back.window="leave()" x-on:simplify-themes-reset.window="change(() => { data.theme = clone(lib.simplify); })">
        <script type="application/json" class="st-lib">@json($lib)</script>
        @php
            $sel = collect($cards)->firstWhere('id', (int) $this->themeId);
            $own = array_values(array_filter($cards, fn ($card) => ! $card['builtin']));
            $builtIn = array_values(array_filter($cards, fn ($card) => $card['builtin']));
            $mini = fn (array $data) => '<span class="st-mini" aria-hidden="true"><i style="background: '.e($data['light']['bg']).'; --a: '.e($data['light']['accent']).'"></i><i style="background: '.e($data['dark']['bg']).'; --a: '.e($data['dark']['accent']).'"></i></span>';
            $seenBy = implode(', ', array_map(fn (string $who) => $t('tag_'.$who), $sel['used'] ?? []));
        @endphp
        {{-- One theme opened: what it is called and who uses it, then the three levels, each with what is in it. --}}
        <div class="st-editor" @unless ($editing) hidden @endunless>
            <div class="st-namebar">
                <span class="st-mini" aria-hidden="true"><i :style="{ background: data.theme.light.bg, '--a': data.theme.light.accent }"></i><i :style="{ background: data.theme.dark.bg, '--a': data.theme.dark.accent }"></i></span>
                <div>
                    <input id="st-name" type="text" class="st-input" maxlength="40" x-model="data.name" aria-label="{{ $t('name') }}">
                    @if ($editing) @error('data.name')<p class="st-error">{{ $message }}</p>@enderror @endif
                </div>
                <span class="st-doc-who" x-show="!changed()">
                    @if (($sel['used'] ?? []) !== [])
                        <span class="st-card-lbl">{{ $t('used_by') }}</span>
                        @foreach ($sel['used'] as $who)<span class="st-tag is-{{ $who }}">{{ $t('tag_'.$who) }}</span>@endforeach
                    @else
                        <span class="st-card-none">{{ $t('saved_unused') }}</span>
                    @endif
                </span>
                {{-- Who a Save reaches, said before it. --}}
                <span class="st-will-see" x-show="changed()" x-cloak role="status">{{ $seenBy !== '' ? $t('will_see', ['who' => $seenBy]) : $t('will_see_nobody') }}</span>
            </div>
            <div class="st-levels" role="group" aria-label="{{ $t('level') }}">
                @foreach ($levels as $key => $icon)
                    <button type="button" data-level="{{ $key }}" x-on:click="level = '{{ $key }}'" :aria-pressed="level === '{{ $key }}'">
                        <span class="st-level-top"><x-filament::icon :icon="$icon" class="st-i" /><b>{{ $t('level_'.$key) }}</b>
                            @if ($key === 'advanced')<em x-show="beyond().length" x-cloak x-text="@js($t('level_set')).replace(':count', beyond().length)"></em>@endif
                            @if ($key === 'developer')<em x-show="cssLines()" x-cloak x-text="@js($t('css_lines')).replace(':count', cssLines())"></em>@endif
                        </span>
                        <small>{{ $t('level_'.$key.'_help') }}</small>
                    </button>
                @endforeach
            </div>
            <p class="st-hint st-level-keep"><span class="st-level-what" x-text="{ easy: @js($t('level_easy_help')), advanced: @js($t('level_advanced_help')), developer: @js($t('level_developer_help')) }[level] + '. '"></span>{{ $t('level_keep') }}</p>
        </div>

        <div class="st-split" @if ($editing) :class="{ 'is-seen': see, 'is-easy': level === 'easy' }" @endif>
            {{-- The home screen: who sees which theme now, the settings that belong to no one theme, then the panel's own
                 themes and the ready-made ones. Every card has what you can do with it. --}}
            <div class="st-overview" @if ($editing) hidden @endif>
                <div class="st-sec">
                    <h3>{{ $t('in_use_now') }}</h3>
                    <div class="st-inuse">
                        @foreach ($this->inUseNow() as $slot)
                            <div class="st-slot" data-slot="{{ $slot['who'] }}">
                                {!! $mini($slot['data']) !!}
                                <span><span class="st-card-lbl">{{ $t('tag_'.$slot['who']) }}</span><b>{{ $slot['name'] }}</b><small>{{ $slot['note'] ? $t($slot['note']) : '' }}</small></span>
                            </div>
                        @endforeach
                    </div>
                    <div class="st-everyone">
                        <label class="st-switch"><input type="checkbox" x-model="data.pick"><i></i><span>{{ $t('let_people_pick') }}<small>{{ $t('let_people_pick_help') }}</small></span></label>
                        @if (\Simplify\Themes\Support\StatusPage::supported())
                            <label class="st-switch"><input type="checkbox" x-model="data.status"><i></i><span>{{ $t('status_page') }}<small>{{ $t('status_page_help') }}</small></span></label>
                        @endif
                    </div>
                </div>
                <div class="st-sec">
                    <h3>{{ $t('your_themes') }}</h3>
                    <div class="st-cards st-own">
                        @foreach ($own as $card)
                            @include('simplify-themes::partials.card', ['card' => $card])
                        @endforeach
                        <button type="button" class="st-new-card" wire:click="mountAction('newTheme')"><x-filament::icon icon="tabler-plus" class="st-i" />{{ $t('new') }}</button>
                    </div>
                </div>
                <div class="st-sec">
                    <div class="st-sec-head st-sec-line"><h3>{{ $t('ready_made') }}</h3><small>{{ $t('built_in_help') }}</small></div>
                    <div class="st-cards st-builtin">
                        @foreach ($builtIn as $card)
                            @include('simplify-themes::partials.card', ['card' => $card])
                        @endforeach
                    </div>
                </div>
            </div>

            <fieldset class="st-edit" @unless ($editing) hidden @endunless>
                {{-- Easy: a colour, a font, a background and the sizes, each for the whole panel. All of it is also in Advanced. --}}
                <section x-show="level === 'easy'" class="st-easy">
                    <div class="st-beyond" x-show="beyond().length || cssLines()" x-cloak>
                        <p class="st-hint">{{ $t('easy_more') }}</p>
                        <template x-for="item in beyond()" :key="item.part"><button type="button" x-on:click="goPart(item.part)" x-text="item.name + ': ' + item.now"></button></template>
                        <button type="button" class="st-beyond-css" x-show="cssLines()" x-on:click="level = 'developer'" x-text="@js($t('css_heading')) + ': ' + @js($t('css_lines')).replace(':count', cssLines())"></button>
                    </div>
                    <div class="st-sec">
                        <h3>{{ $t('fx_colour') }}</h3>
                        <p class="st-hint">{{ $t('every_page_help') }}</p>
                        <div class="st-dots">
                            @foreach ($easyColours as $colour)
                                <button type="button" class="st-dot" data-easy-colour="{{ $colour }}" style="background: {{ $colour }}" x-on:click="easyColour('{{ $colour }}')" :aria-pressed="data.theme.light.accent === '{{ $colour }}'" aria-label="{{ $colour }}"></button>
                            @endforeach
                            <label class="st-swatch"><input type="color" :value="data.theme.light.accent" x-on:input="easyColour($event.target.value)" aria-label="{{ $t('card_offline_label_own') }}" title="{{ $t('card_offline_label_own') }}"></label>
                        </div>
                    </div>
                    <div class="st-sec">
                        <h3>{{ $t('tab_fonts') }}</h3>
                        <div class="st-choices st-tiles">
                            <template x-for="font in [...lib.fonts, ...lib.uploaded]" :key="font.key">
                                <button type="button" class="st-choice" x-on:click="data.theme.font = font.key; data.theme.head = font.key" :aria-pressed="data.theme.font === font.key && data.theme.head === font.key"><b x-text="font.label" :style="{ fontFamily: font.stack }"></b></button>
                            </template>
                        </div>
                    </div>
                    <div class="st-sec">
                        <h3>{{ $t('tab_background') }}</h3>
                        <div class="st-choices">
                            @foreach (['plain' => 'bg_plain', 'gradient' => 'bg_gradient', 'stars' => 'fx_stars', 'image' => 'bg_image'] as $kind => $label)
                                <button type="button" class="st-choice" data-easy-bg="{{ $kind }}" x-on:click="easyBg('{{ $kind }}')" :aria-pressed="easyBgNow() === '{{ $kind }}'" @if ($kind === 'image') :disabled="lib.images.length === 0" @endif><b>{{ $t($label) }}</b></button>
                            @endforeach
                        </div>
                        <button type="button" class="st-btn st-easy-upload" x-on:click="$wire.mountAction('uploadImage', { dark: false })"><x-filament::icon icon="tabler-upload" class="st-i" />{{ $t('image_upload') }}</button>
                    </div>
                    @if ($core)
                        <div class="st-sec">
                            <h3>{{ $t('easy_sizes') }}</h3>
                            @if ($textScale)
                                <div class="st-field"><span>{{ $t('text_scale') }}</span><div class="st-range"><input type="range" min="{{ $textRange[0] }}" max="{{ $textRange[1] }}" step="5" x-model.number="data.theme.text_scale" aria-label="{{ $t('text_scale') }}"><output x-text="data.theme.text_scale + '%'"></output></div></div>
                            @endif
                            <div class="st-field"><span>{{ $t('density') }}</span><div class="st-range"><input type="range" min="0" max="2" step="1" :value="['compact', 'normal', 'roomy'].indexOf(data.theme.density)" x-on:input="data.theme.density = ['compact', 'normal', 'roomy'][$event.target.value]" aria-label="{{ $t('density') }}"><output x-text="{ compact: @js($t('density_compact')), normal: @js($t('density_normal')), roomy: @js($t('density_roomy')) }[data.theme.density]"></output></div></div>
                            <div class="st-field"><span>{{ $t('part_btn') }}</span><div class="st-range"><input type="range" min="0" max="2" step="1" :value="['compact', 'normal', 'large'].indexOf(data.theme.btn_size)" x-on:input="data.theme.btn_size = ['compact', 'normal', 'large'][$event.target.value]" aria-label="{{ $t('part_btn') }}"><output x-text="{ compact: @js($t('density_compact')), normal: @js($t('density_normal')), large: @js($t('btn_size_large')) }[data.theme.btn_size]"></output></div></div>
                            <div class="st-field"><span>{{ $t('corners') }}</span><div class="st-range"><input type="range" min="0" max="22" x-model.number="data.theme.radius" aria-label="{{ $t('corners') }}"><output x-text="data.theme.radius + 'px'"></output></div></div>
                        </div>
                    @endif
                </section>
                {{-- Advanced: every part of the panel, first the ones only the page in the example has. --}}
                <section x-show="level === 'advanced'" x-cloak class="st-advanced">
                    @foreach ($folds as $foldPage => $foldParts)
                        <div class="st-group-box" data-group="{{ $foldPage }}" @if ($foldPage !== 'everywhere') x-show="page === '{{ $foldPage }}'" @endif>
                            @if ($core)
                                <h3>{{ $foldPage === 'everywhere' ? $t('every_page') : $t('only_here').' · '.$t('hooks_page_'.$foldPage) }}</h3>
                                <p class="st-hint">{{ $foldPage === 'everywhere' ? $t('every_page_help') : ($foldParts === [] ? $t('here_none') : $t('here_help')) }}</p>
                            @endif
                            @foreach ($foldParts as $fold)
                                <div class="st-fold" data-fold="{{ $fold }}" :class="{ 'is-open': part === '{{ $fold }}' }">
                                    <button type="button" class="st-fold-head" x-on:click="part = part === '{{ $fold }}' ? null : '{{ $fold }}'" :aria-expanded="part === '{{ $fold }}'">
                                        <b>{{ $foldName($fold) }}</b>
                                        @if ($fold === 'colours')
                                            <span class="st-mini" aria-hidden="true"><i :style="{ background: data.theme.light.bg, '--a': data.theme.light.accent }"></i><i :style="{ background: data.theme.dark.bg, '--a': data.theme.dark.accent }"></i></span>
                                        @else
                                            <small x-text="partNow('{{ $fold }}')"></small>
                                        @endif
                                        <x-filament::icon icon="tabler-chevron-down" class="st-i" />
                                    </button>
                                    <div class="st-fold-body" x-show="part === '{{ $fold }}'">
                                        @include('simplify-themes::partials.parts.'.$fold)
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                    @unless ($core)
                        <p class="st-note"><x-filament::icon icon="tabler-info-circle" class="st-i" />{{ $t('needs_simplify') }}</p>
                    @endunless
                </section>
                {{-- Developer: the root administrator's own rules on top of the theme (Jeroen 14-12, tester Markus). --}}
                <section x-show="level === 'developer'" x-cloak>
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
                            <input type="search" class="st-input st-hooks-find" x-model="find" x-on:keydown.enter.prevent placeholder="{{ $t('hooks_find') }}" aria-label="{{ $t('hooks_find') }}">
                            @foreach ([...array_keys($pages), 'everywhere'] as $hooksPage)
                                <div class="st-hooks-list" data-hooks-page="{{ $hooksPage }}" @if ($hooksPage !== 'everywhere') x-show="page === '{{ $hooksPage }}'" @endif>
                                    <h4>{{ $hooksPage === 'everywhere' ? $t('every_page') : $t('only_here').' · '.$t('hooks_page_'.$hooksPage) }}</h4>
                                    <template x-for="block in hooksShown('{{ $hooksPage }}')" :key="block.key">
                                        <details class="st-hook" :data-hook="block.key" :open="find.trim() !== ''">
                                            <summary class="st-hook-top"><b x-text="block.name"></b><span class="st-tag" x-show="block.owner && block.owner !== 'simplify'" x-text="block.owner"></span><small x-text="block.note || block.rows.length"></small></summary>
                                            <template x-for="row in block.rows" :key="row.name">
                                                <button type="button" class="st-hook-row" x-on:click="hookUse(row.name)" title="{{ $t('hooks_use') }}"><code x-text="row.name"></code><span x-text="row.does"></span></button>
                                            </template>
                                        </details>
                                    </template>
                                    <p class="st-hint" x-show="hooksShown('{{ $hooksPage }}').length === 0" x-cloak>{{ $t('hooks_none') }}</p>
                                </div>
                            @endforeach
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

            {{-- The example. With Simplify the panel itself: the page switch says which page you see and change. On a phone
                 it takes turns with the settings. --}}
            <aside class="st-side" @unless ($editing) hidden @endunless>
                <div class="st-seg st-see" role="group" aria-label="{{ $t('preview') }}">
                    <button type="button" data-see="settings" x-on:click="see = false" :aria-pressed="!see">{{ $t('settings') }}</button>
                    <button type="button" data-see="panel" x-on:click="see = true" :aria-pressed="see">{{ $t('see_panel') }}</button>
                </div>
                <div class="st-side-head">
                    @if ($liveUrls !== [])
                        <div class="st-seg st-pages" role="group" aria-label="{{ $t('live') }}">
                            @foreach (array_keys($pages) as $livePage)
                                <button type="button" data-page="{{ $livePage }}" x-on:click="toPage('{{ $livePage }}')" :aria-pressed="page === '{{ $livePage }}'">{{ $t('hooks_page_'.$livePage) }}</button>
                            @endforeach
                        </div>
                    @else
                        <b>{{ $t('preview') }}</b>
                    @endif
                    <div class="st-seg st-mode">
                        <button type="button" data-mode="light" x-on:click="mode = 'light'" :aria-pressed="mode === 'light'" aria-label="{{ $t('light') }}" title="{{ $t('light') }}"><x-filament::icon icon="tabler-sun" class="st-i" /></button>
                        <button type="button" data-mode="dark" x-on:click="mode = 'dark'" :aria-pressed="mode === 'dark'" aria-label="{{ $t('dark') }}" title="{{ $t('dark') }}"><x-filament::icon icon="tabler-moon" class="st-i" /></button>
                    </div>
                </div>
                @if ($liveUrls !== [])
                    {{-- The real panel with the open theme as it stands. Only this frame wears it; nothing is stored (P-38), and
                         nothing in it does anything: a click only says which part it is. --}}
                    <div class="st-live" wire:ignore>
                        <div class="st-live-box" x-ref="liveBox">
                            <iframe class="st-live-frame" x-ref="live" title="{{ $t('live') }}" tabindex="-1" :src="liveSrc()" x-show="liveUrls[page]" x-on:load="liveReady()"
                                :style="{ width: (100 / zoom) + '%', height: (100 / zoom) + '%', transform: 'scale(' + zoom + ')' }"></iframe>
                            <p class="st-empty" x-show="!liveUrls[page]" x-cloak>{{ $t('live_no_server') }}</p>
                        </div>
                        <p class="st-hint st-live-say" x-text="none ? @js($t('live_pick_none')) : @js($t('live_help'))"></p>
                    </div>
                @else
                    <div class="st-pv" :style="vars()">
                    <div class="st-pv-bg" x-show="data.theme[bgKey()] === 'image' && pictureUrl()" :style="{ backgroundImage: 'linear-gradient(' + veil() + ', ' + veil() + '), url(' + pictureUrl() + ')', filter: 'blur(' + data.theme.blur + 'px)', backgroundSize: data.theme.fit === 'fit' ? 'contain' : (data.theme.fit === 'tile' ? 'auto' : 'cover'), backgroundRepeat: data.theme.fit === 'tile' ? 'repeat' : 'no-repeat' }"></div>
                    <canvas class="st-pv-fx" aria-hidden="true"></canvas>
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
                    </div>
                @endif
            </aside>
        </div>

        {{-- Without Simplify, the same "Changes made" bar as Simplify's own (Simplify draws it itself). --}}
        <div class="st-unsaved" x-show="!window.SimplifyUnsaved && changed()" x-cloak>
            <x-filament::icon icon="tabler-alert-circle" class="st-i" /><b>{{ $t('changes_made') }}</b>
            <button type="button" class="st-btn" x-on:click="location.reload()">{{ $t('discard') }}</button>
            <button type="submit" class="st-btn is-primary">{{ $t('save') }}</button>
        </div>
    </form>

    @script
    <script>
        // Where the editor is (level, page, part, light or dark) and what was last saved, kept outside the component: when
        // Livewire draws the form again after an upload, the editor stays where it was and still knows what changed (TH-B13).
        const stFresh = { level: 'easy', page: 'overview', part: @js($core ? 'cards' : 'colours'), see: false };
        if (window.simplifyThemesView?.id !== $wire.$id) window.simplifyThemesView = { id: $wire.$id, mode: null, base: '', open: null, ...stFresh };
        const stView = window.simplifyThemesView;
        // Back in the new look after Save (TH-B34): the same place in the editor and on the page.
        const stKept = (() => { try { return JSON.parse(sessionStorage.getItem('simplify-themes-view')); } catch { return null; } })();
        try { sessionStorage.removeItem('simplify-themes-view'); } catch {}
        const stAgain = $wire.editing && stKept && stKept.open === $wire.themeId ? stKept : null;
        if (stAgain) Object.assign(stView, Object.fromEntries(['level', 'page', 'part', 'see', 'mode', 'open'].map((key) => [key, stAgain[key]])));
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
            // None of these is part of the theme or ever saved. A theme opens in Easy every time.
            ...Object.fromEntries(Object.keys(stFresh).map((key) => [key, (stView.open === $wire.themeId ? stView : stFresh)[key]])),
            pages: @js($pages),
            made: null,
            find: '',
            none: false,
            zoom: 1,
            wait: 0,
            shown: null,
            asking: false,
            askAgain: false,
            liveUrls: @js((object) $liveUrls),
            // The page switch: the example shows that page, Advanced and Developer list what belongs to it.
            toPage(page) {
                this.page = page;
                this.none = false;
                const here = Object.values(this.pages).flat();
                if (here.includes(this.part) && !this.pages[page].includes(this.part)) this.part = this.pages[page][0] || 'colours';
            },
            // A part of Advanced, from Easy's list or a click in the example.
            goPart(part) {
                const page = Object.keys(this.pages).find((key) => this.pages[key].includes(part));
                if (page && page !== this.page) this.page = page;
                Object.assign(this, { level: 'advanced', part, see: false });
                setTimeout(() => this.$root.querySelector(`[data-fold="${part}"]`)?.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }), 50);
            },
            // The frame loads when it can be seen: on a narrow screen after the first "See the panel", and stays from then on.
            seen: false,
            liveSrc() { return $wire.editing && (this.seen || this.see || this.wide) && this.liveUrls[this.page] || 'about:blank'; },
            wide: innerWidth > 900,
            liveDoc() { try { const doc = this.$refs.live?.contentDocument; return doc && doc.head && doc.location.href !== 'about:blank' ? doc : null; } catch { return null; } },
            // The frame wears the open theme: the CSS its options make (asked from the server, one question at a time),
            // its moving background, then the own CSS (without "<", as it is saved).
            liveCss(doc, id, css) { let el = doc.getElementById(id); if (!el) { el = doc.createElement('style'); el.id = id; doc.head.append(el); } if (el.textContent !== css) el.textContent = css; },
            liveSoon() { clearTimeout(this.wait); this.wait = setTimeout(() => this.liveStyle(), 120); },
            async liveStyle() {
                // Simplify takes what the server answers as the new starting point unless it has seen the change first (TH-B13).
                window.SimplifyUnsaved?.check();
                if (!this.liveDoc()) return;
                this.liveCss(this.liveDoc(), 'simplify-themes-css', (this.data.theme.css || '').replaceAll('<', ''));
                if (this.asking) { this.askAgain = true; return; }
                this.asking = true;
                try { this.shown = await $wire.look(this.data.theme); } catch { this.shown = null; }
                this.asking = false;
                const doc = this.liveDoc();
                if (doc && this.shown) { this.liveCss(doc, 'simplify-themes', this.shown.css); this.liveEffect(doc, this.shown.fx); }
                if (this.askAgain) { this.askAgain = false; this.liveSoon(); }
            },
            liveEffect(doc, fx) {
                const now = doc.getElementById('simplify-themes-fx'), root = doc.documentElement;
                if (!fx) { now?.remove(); root.classList.remove('st-fx-on'); root.style.backgroundColor = ''; return; }
                const next = Object.assign(doc.createElement('canvas'), { id: 'simplify-themes-fx' });
                next.dataset.fx = fx;
                next.setAttribute('aria-hidden', 'true');
                // A new canvas also when the effect is the same: the drawing script then keeps the running one and takes the page's colour again.
                now ? now.replaceWith(next) : doc.body.append(next);
                const run = doc.defaultView.SimplifyThemesFx;
                run ? run.mountPage() : doc.head.append(Object.assign(doc.createElement('script'), { src: @js(\Simplify\Themes\Support\Effects::scriptUrl()) }));
            },
            // Light or dark in the frame alone; the person's own choice for the panel stays what it is.
            liveMode() {
                const doc = this.liveDoc(), dark = this.mode === 'dark';
                if (!doc) return;
                // Simplify's pages carry the mode themselves too, beside the document.
                [doc.documentElement, ...doc.querySelectorAll('.ps, .ps-ui, .ps-admin')].forEach((el) => el.classList.toggle('dark', dark));
                doc.documentElement.classList.remove('ps-oled');
            },
            // The frame is the panel at a desktop's width, made smaller to fit; on a narrow screen it is the phone's page.
            liveFit() { this.wide = innerWidth > 900; const w = this.$refs.liveBox?.clientWidth || 0; if (w) this.zoom = w < 480 ? 1 : Math.min(1, w / 1060); },
            // What a pointer can find in the frame. Advanced: the part of the theme a piece of the panel belongs to, the most
            // precise first. Developer: the longest name of the core's list.
            livePart(el) {
                const card = el.closest('.ps-server-card'), offline = card?.dataset.status === 'offline', piece = el.closest('[class*="ps-card-part-"]');
                if (card && piece && @js($cardParts)) {
                    const name = piece.className.match(/ps-card-part-([a-z]+)/)[1], own = this.data.theme.card_layout === 'own';
                    if (name === 'status' && !own) return { el: piece, part: 'offline' };
                    if (own || name !== 'title') return { el: piece, part: 'place', piece: name };
                }
                if (card) return { el: card, part: offline ? 'offline' : 'cards' };
                for (const [selector, part] of [
                    ['.ps-console-title, .ps-console, #terminal, .xterm', 'console'],
                    ['button, .ps-btn, .fi-btn, .s-btn', 'buttons'],
                    ['input, select, textarea, .ps-input, .ps-badge, .ps-chip, .fi-badge, .fi-input-wrp', 'corners'],
                    ['h1, h2, h3, .ps-heading', 'fonts'],
                    ['.ps-side-menu, .ps-host-side, .ps-top, .fi-topbar, .fi-sidebar', 'colours'],
                    ['.ps-card, .ps-stat, .ps-server-info, .s-card, .ps-health-card, .fi-section, .fi-ta-ctn', 'depth'],
                    ['.ps-server-grid', 'overview'],
                ]) { const hit = el.closest(selector); if (hit && this.$root.querySelector(`[data-fold="${part}"]`)) return { el: hit, part }; }
                return { el: null, part: 'background' };
            },
            liveName(el) {
                const names = new Set(this.hooks.blocks.flatMap((b) => [b.class, ...b.parts.map((p) => p.class)]).map((c) => c.replace(/^\./, '')));
                for (; el && el.nodeType === 1; el = el.parentElement) { const hit = [...el.classList].filter((c) => names.has(c)).sort((a, b) => b.length - a.length)[0]; if (hit) return { el, name: '.' + hit }; }
                return null;
            },
            liveReady() {
                const doc = this.liveDoc();
                if (!doc) return;
                this.liveFit();
                // The CSS from before, at once: a page switch never shows the old look first.
                if (this.shown) this.liveCss(doc, 'simplify-themes', this.shown.css);
                this.liveMode();
                this.liveStyle();
                const mark = 'st-live-hit', win = doc.defaultView;
                // A popup the panel opens by itself (an announcement) would lie over the example and cannot be closed here.
                doc.head.append(Object.assign(doc.createElement('style'), { textContent: '.' + mark + '{outline:3px solid #f43f5e!important;outline-offset:2px!important}html.st-live-pick *{cursor:pointer!important}.ps-modal-layer,.ps-toasts,.fi-modal,.fi-no{display:none!important}' }));
                // The panel sets its own light or dark again while it starts.
                new win.MutationObserver(() => { if (doc.documentElement.classList.contains('dark') !== (this.mode === 'dark')) this.liveMode(); }).observe(doc.documentElement, { attributes: true, attributeFilter: ['class'] });
                const find = (el) => this.level === 'advanced' ? this.livePart(el) : this.level === 'developer' ? this.liveName(el) : null;
                const clear = () => doc.querySelectorAll('.' + mark).forEach((el) => el.classList.remove(mark));
                // On the window, before any listener of the page itself: nothing in the example does anything.
                const stop = (e) => { e.preventDefault(); e.stopImmediatePropagation(); };
                for (const type of ['mousedown', 'mouseup', 'pointerdown', 'pointerup', 'dblclick', 'auxclick', 'contextmenu', 'dragstart', 'submit', 'beforeinput']) win.addEventListener(type, stop, true);
                win.addEventListener('keydown', (e) => /^(Arrow|Page|Home|End|Tab)/.test(e.key) ? e.stopImmediatePropagation() : stop(e), true);
                win.addEventListener('mouseover', (e) => { clear(); doc.documentElement.classList.toggle('st-live-pick', this.level !== 'easy'); find(e.target)?.el?.classList.add(mark); }, true);
                win.addEventListener('mouseout', clear, true);
                win.addEventListener('click', (e) => {
                    stop(e);
                    const hit = find(e.target);
                    this.none = this.level === 'developer' && !hit;
                    clear();
                    if (!hit) return;
                    if (hit.name) { this.see = false; this.hookUse(hit.name); return; }
                    if (hit.piece) this.clPick(hit.piece);
                    this.goPart(hit.part);
                }, true);
            },
            hooks: @js($hooks),
            hooksShown(page) {
                const find = this.find.trim().toLowerCase(), has = (row) => !find || (row.name + ' ' + row.does).toLowerCase().includes(find);
                // The core lists a class by its name; in CSS it starts with a dot.
                const dot = (name) => name.startsWith('.') ? name : '.' + name;
                const blocks = this.hooks.blocks.filter((b) => b.page === page).map((b) => ({ key: b.class, name: b.name || b.class, owner: b.owner, note: b.note,
                    rows: [{ name: dot(b.class), does: b.does }, ...b.parts.map((p) => ({ name: dot(p.class), does: p.does })), ...b.states.map((p) => ({ name: p.selector, does: p.does })), ...b.vars.map((p) => ({ name: p.name, does: p.does }))] }));
                if (page === 'everywhere' && this.hooks.tokens.length) blocks.unshift({ key: 'tokens', name: @js($t('hooks_tokens')), owner: '', note: '', rows: this.hooks.tokens.map((p) => ({ name: p.name, does: p.does })) });
                return blocks.map((b) => ({ ...b, rows: b.rows.filter(has) })).filter((b) => b.rows.length);
            },
            hookUse(name) {
                const rule = name.startsWith('--') ? ':root { ' + name + ': ; }' : name + ' {\n  \n}', css = this.data.theme.css || '';
                this.data.theme.css = css + (css && !css.endsWith('\n') ? '\n' : '') + rule + '\n';
                this.$nextTick(() => { const el = this.$refs.css; el.focus(); el.scrollTop = el.scrollHeight; });
            },
            async madeCss() { this.made = this.pretty((await $wire.look(this.data.theme)).css); },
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
            // All themes: with changes Simplify asks first (Save, Discard or Cancel), and without Simplify the page does.
            leave() {
                if (!window.SimplifyUnsaved) return this.changed() ? $wire.mountAction('leave') : $wire.back();
                window.SimplifyUnsaved.check();
                const asks = window.SimplifyUnsaved.dirty();
                window.SimplifyUnsaved.guard(() => { asks ? location.assign(@js(\Simplify\Themes\Filament\Admin\Pages\Themes::getUrl(panel: 'admin'))) : $wire.back(); });
            },
            // The box that scrolls around the page: with Simplify the Admin page's card, else the window.
            scroller() {
                for (let el = this.$root.parentElement; el; el = el.parentElement) if (el.scrollHeight > el.clientHeight + 1 && /auto|scroll/.test(getComputedStyle(el).overflowY)) return el;
                return document.scrollingElement;
            },
            toTop() { this.$nextTick(() => { this.scroller().scrollTop = 0; }); },
            cssLines() { return (this.data.theme.css || '').split('\n').filter((line) => line.trim()).length; },
            words: @js(array_map($t, ['cards_standard' => 'cards_standard', 'cards_picture' => 'cards_picture', 'card_offline_grey' => 'card_offline_grey', 'card_offline_dark' => 'card_offline_dark', 'card_offline_picture' => 'card_offline_picture',
                'card_offline_drawing' => 'card_offline_drawing', 'card_offline_coloured' => 'card_offline_coloured', 'card_offline_label_glass' => 'card_offline_label_glass', 'card_offline_label_red' => 'card_offline_label_red', 'card_offline_label_own' => 'card_offline_label_own',
                'label' => 'card_offline_label', 'own' => 'card_layout_own', 'columns' => 'layout_columns', 'auto' => 'layout_auto', 'full' => 'layout_full', 'console_black' => 'console_black', 'console_follow' => 'console_follow',
                'density_compact' => 'density_compact', 'density_normal' => 'density_normal', 'density_roomy' => 'density_roomy', 'shadow_none' => 'shadow_none', 'shadow_soft' => 'shadow_soft', 'shadow_strong' => 'shadow_strong', 'shadow' => 'shadow',
                'btn_size_compact' => 'density_compact', 'btn_size_normal' => 'density_normal', 'btn_size_large' => 'btn_size_large', 'btn_style_solid' => 'btn_style_solid', 'btn_style_soft' => 'btn_style_soft', 'btn_style_outline' => 'btn_style_outline'])),
            partNames: @js(collect($folds)->flatten()->mapWithKeys(fn ($part) => [$part => $foldName($part)])),
            fxNames: @js(collect($effects)->mapWithKeys(fn ($effect) => [$effect => $t('fx_'.$effect)])),
            cornerNames: @js(collect($parts)->map(fn ($max, $part) => $t('part_'.$part))),
            // What a part is set to now, in a few words, on its row in Advanced.
            partNow(part) {
                const t = this.data.theme, w = this.words, font = (key) => [...this.lib.fonts, ...this.lib.uploaded].find((f) => f.key === key)?.label || key;
                switch (part) {
                    case 'cards': return w['cards_' + t.cards];
                    case 'offline': return [...(t.cards === 'picture' ? [w['card_offline_' + t.card_offline]] : []), w.label + ': ' + w['card_offline_label_' + t.card_offline_label]].join(' · ');
                    case 'place': return t.card_layout === 'own' ? w.own : w.cards_standard;
                    case 'overview': return [w.columns + ': ' + (t.layout_columns === 'auto' ? w.auto : t.layout_columns), ...(t.layout_full === 'on' ? [w.full] : [])].join(' · ');
                    case 'console': return w['console_' + t.console] + ' · ' + font(t.mono);
                    case 'background': return [...new Set([this.bgNames[t.bg], this.bgNames[t.bg_dark]]), ...(t.effect === 'none' ? [] : [this.fxNames[t.effect]])].join(' · ');
                    case 'fonts': return [...new Set([font(t.font), font(t.head)])].join(' + ');
                    case 'corners': return [t.radius + 'px', ...Object.keys(this.cornerNames).filter((key) => !this.linked(key)).map((key) => this.cornerNames[key] + ' ' + this.cornerText(this.corner(key)))].join(' · ');
                    case 'buttons': return w['btn_size_' + t.btn_size] + ' · ' + w['btn_style_' + t.btn_style];
                    case 'depth': return w['density_' + t.density] + ' · ' + w.shadow + ': ' + w['shadow_' + t.shadow];
                }
                return '';
            },
            // What this theme has that Easy has no control for, per part of Advanced: Easy names it, with a way in.
            beyond() {
                const t = this.data.theme, start = this.lib.simplify, differs = (...keys) => keys.some((key) => t[key] !== start[key]);
                if (!start) return [];
                return Object.entries({
                    cards: differs('cards', 'card_title', 'card_shade', 'card_glass'), offline: (t.cards === 'picture' && differs('card_offline')) || differs('card_offline_label'), place: t.card_layout === 'own',
                    overview: differs('layout_full', 'layout_columns', 'layout_card', 'layout_game'), console: differs('console', 'mono'), background: this.easyBgNow() === null || (core && differs('glass')), fonts: t.font !== t.head,
                    corners: Object.keys(this.cornerNames).some((key) => !this.linked(key)), buttons: differs('btn_style', 'btn_colour', 'btn_colour_dark'), depth: differs('shadow', 'lines'),
                }).filter(([part, set]) => set && this.partNames[part]).map(([part]) => ({ part, name: this.partNames[part], now: this.partNow(part) }));
            },
            mode: stView.mode || (document.documentElement.classList.contains('dark') ? 'dark' : 'light'),
            base: '',
            // The theme the example draws.
            th() { return this.data.theme; },
            init() {
                this.readLib();
                new MutationObserver(() => this.readLib()).observe(this.$root, { childList: true, subtree: true, characterData: true });
                if (stView.base) this.base = stView.base; else this.remember();
                stView.open = $wire.themeId;
                for (const key of Object.keys(stFresh)) { stView[key] = this[key]; this.$watch(key, (value) => { stView[key] = value; }); }
                this.$watch('level', () => { this.none = false; this.toTop(); });
                this.$watch('data.theme', () => this.liveSoon());
                this.$watch('see', () => { this.seen = true; });
                this.$watch('see', () => this.$nextTick(() => this.liveFit()));
                window.addEventListener('resize', () => this.liveFit());
                if (this.$refs.liveBox) new ResizeObserver(() => this.liveFit()).observe(this.$refs.liveBox);
                // Another theme opened: Easy again, on the overview.
                $wire.$watch('themeId', (id) => { stView.open = id; Object.assign(this, stFresh, { made: null, find: '', shown: null }); });
                // Another screen (a theme opened, back to all themes) starts at its top, not where the last one was (TH-B33).
                $wire.$watch('editing', () => this.toTop());
                // The address names the open theme, so a reload (Discard is one) comes back to it.
                const address = () => { const url = new URL(location.href); $wire.editing ? url.searchParams.set('theme', $wire.themeId) : url.searchParams.delete('theme'); if (url.href !== location.href) history.replaceState(history.state, '', url); };
                $wire.$watch('editing', address);
                $wire.$watch('themeId', address);
                address();
                window.addEventListener('pagehide', () => {
                    if (!this.$root.isConnected) return;
                    try { sessionStorage.setItem('simplify-themes-view', JSON.stringify({ ...stView, base: '', open: $wire.themeId, top: this.scroller().scrollTop })); } catch {}
                });
                if (stAgain) setTimeout(() => { this.scroller().scrollTop = stAgain.top; }, 100);
                this.$watch('mode', (v) => { stView.mode = v; this.liveMode(); });
                // In Simplify's Admin page the title band (breadcrumb, buttons, subtitle) stays on top while the card
                // scrolls: the tabs and the preview stay right under it, however tall it is.
                // Measured again on another screen: the editor's band has a subtitle, home's has none.
                let head = null;
                const band = window.ResizeObserver && new ResizeObserver(() => head?.offsetHeight && this.$root.style.setProperty('--st-top', head.offsetHeight + 'px'));
                const measure = () => this.$nextTick(() => { const now = document.querySelector('.fi-main .fi-header'); if (!band || !now || now === head) return; band.disconnect(); head = now; band.observe(now); });
                measure();
                $wire.$watch('editing', measure);
                // The moving background: the effect tiles and the live preview share the panel's own drawing script.
                const start = () => {
                    this.$root.querySelectorAll('.st-fx-thumb').forEach((cv) => window.SimplifyThemesFx.run(cv, () => this.effect(cv.dataset.fx, true)));
                    const drawn = this.$root.querySelector('.st-pv-fx');
                    if (drawn) window.SimplifyThemesFx.run(drawn, () => this.effect(this.data.theme.effect, false));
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
                    '--pv-font': t.font === 'inter' ? 'inherit' : this.font(t.font), '--pv-head': t.head === 'inter' && t.font === 'inter' ? 'inherit' : this.font(t.head), '--pv-mono': this.font(t.mono),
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
