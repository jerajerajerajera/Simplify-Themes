{{-- Advanced › Space and shadow, with the text size and the lines. --}}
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
