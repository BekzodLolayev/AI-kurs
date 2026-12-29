{{-- "Qo'shish" tugmasi va uning menyusi. $items: [belgi, nomi, manzil] --}}
<div class="kt-add" @click.outside="menu === '{{ $name }}' && (menu = null)" @keydown.escape="menu = null">
    <button type="button" class="kt-add-btn {{ $class ?? '' }}" @click="toggleMenu('{{ $name }}')" :aria-expanded="menu === '{{ $name }}'">
        <x-moonshine::icon icon="plus" size="4" /> {{ $label }}
    </button>
    <div class="kt-menu" x-show="menu === '{{ $name }}'" x-cloak>
        @foreach ($items as [$icon, $itemLabel, $url])
            <button type="button" class="kt-menu-item" @click="form($el)" data-url="{{ $url }}" data-title="{{ $itemLabel }}">
                <x-moonshine::icon :icon="$icon" size="5" /> {{ $itemLabel }}
            </button>
        @endforeach
    </div>
</div>
