{{-- Qator oxiridagi tugmalar. Faqat berilgan manzillar uchun tugma chiqadi. $key: saqlanmagan belgi shu nom bilan turadi. --}}
<span class="kt-flag" x-show="isRemoved('{{ $key }}')" x-cloak>{{ __('panel.builder.will_delete') }}</span>
<span class="kt-tools">
    @isset($edit)
        <button type="button" class="kt-btn" @click="form($el)" data-url="{{ $edit }}" data-title="{{ __('panel.builder.edit') }}: {{ $title }}" title="{{ __('panel.builder.edit') }}" aria-label="{{ __('panel.builder.edit') }}: {{ $title }}"><x-moonshine::icon icon="pencil" size="4" /></button>
    @endisset
    @isset($copy)
        <button type="button" class="kt-btn" :class="isCopied('{{ $key }}') && 'is-on'" :aria-pressed="isCopied('{{ $key }}')" @click="mark('copy', $el)" data-key="{{ $key }}" data-url="{{ $copy }}" title="{{ __('panel.builder.duplicate') }}" aria-label="{{ __('panel.builder.duplicate') }}: {{ $title }}"><x-moonshine::icon icon="document-duplicate" size="4" /></button>
    @endisset
    @isset($open)
        <a class="kt-btn" href="{{ $open }}" target="_blank" rel="noopener" title="{{ $openLabel ?? __('panel.builder.site') }}" aria-label="{{ $openLabel ?? __('panel.builder.site') }}: {{ $title }}"><x-moonshine::icon :icon="$openIcon ?? 'eye'" size="4" /></a>
    @endisset
    @isset($remove)
        <button type="button" class="kt-btn kt-danger" x-show="!isRemoved('{{ $key }}')" @click="mark('remove', $el)" data-key="{{ $key }}" data-url="{{ $remove }}" data-method="{{ $removeMethod ?? 'DELETE' }}" title="{{ __('panel.builder.delete') }}" aria-label="{{ __('panel.builder.delete') }}: {{ $title }}"><x-moonshine::icon icon="trash" size="4" /></button>
        <button type="button" class="kt-btn kt-undo" x-show="isRemoved('{{ $key }}')" x-cloak @click="mark('remove', $el)" data-key="{{ $key }}" aria-label="{{ __('panel.builder.undo') }}: {{ $title }}"><x-moonshine::icon icon="arrow-uturn-left" size="4" /> {{ __('panel.builder.undo') }}</button>
    @endisset
    @isset($block)
        <button type="button" class="kt-btn" @click="toggle('{{ $block }}')" :aria-expanded="isOpen('{{ $block }}')" aria-label="{{ __('panel.builder.toggle') }}: {{ $title }}"><span class="kt-chevron" :class="isOpen('{{ $block }}') && 'is-open'"><x-moonshine::icon icon="chevron-down" size="4" /></span></button>
    @endisset
</span>
