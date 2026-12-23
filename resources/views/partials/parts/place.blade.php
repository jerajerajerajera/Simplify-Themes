{{-- Advanced › Where things sit on a card. --}}
{{-- Card layout: every part of a server card where the theme puts it. The card is a sample; parts are
     dragged freely and guide lines show only while one lines up (Jeroen 14-12). --}}
<div class="st-sec st-cl">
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
