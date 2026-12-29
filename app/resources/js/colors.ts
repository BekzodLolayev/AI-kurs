import type { Color } from '@/types';

// Tailwind sinflarni matndan topadi, shuning uchun ular to'liq yoziladi.
export const tint: Record<Color, string> = {
    anor: 'bg-anor-och',
    nil: 'bg-nil-och',
    pista: 'bg-pista-och',
    zafar: 'bg-zafar-och',
};

/** Kurs tarmog'ida oqadigan signal rangi (CSS o'zgaruvchisi). Pushti va qizil ishlatilmaydi. */
export const signal: Record<Color, string> = {
    anor: '--signal-olov',
    nil: '--signal-yashil',
    pista: '--signal-sariq',
    zafar: '--signal-olov',
};

export const ink: Record<Color, string> = {
    anor: 'text-anor',
    nil: 'text-nil',
    pista: 'text-pista',
    zafar: 'text-zafar',
};
