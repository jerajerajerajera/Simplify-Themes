{{-- Advanced › Offline servers: the picture of an offline server (picture cards) and its label. --}}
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
