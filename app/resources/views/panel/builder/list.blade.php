{{-- Tartibi o'zgaradigan ro'yxatning belgilari. $name: ro'yxat nomi, $items: qatorlari, $url: tartibni saqlash manzili. --}}
class="kt-list {{ $class ?? '' }}" x-data="sortable" @sort.stop="ordered($root)" data-list="{{ $name }}" data-ids="{{ $items->pluck('id')->implode(',') }}" data-reorder="{{ $url }}" data-handle=".kt-grip"
