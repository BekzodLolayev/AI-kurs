{{-- Qator boshidagi tartib tugmalari. --}}
<span class="kt-order">
    <span class="kt-grip" title="{{ __('panel.builder.drag') }}"><x-moonshine::icon icon="bars-2" size="4" /></span>
    <button type="button" class="kt-btn kt-up" @click="move($el, -1)" title="{{ __('panel.builder.up') }}" aria-label="{{ __('panel.builder.up') }}: {{ $title }}"><x-moonshine::icon icon="chevron-up" size="4" /></button>
    <button type="button" class="kt-btn kt-down" @click="move($el, 1)" title="{{ __('panel.builder.down') }}" aria-label="{{ __('panel.builder.down') }}: {{ $title }}"><x-moonshine::icon icon="chevron-down" size="4" /></button>
</span>
