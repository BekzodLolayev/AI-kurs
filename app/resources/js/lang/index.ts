import en from './en';
import ru from './ru';
import uz from './uz';

export type MessageKey = keyof typeof uz;
export type Messages = Record<MessageKey, string>;

// Yangi til: uz.ts nusxasini tarjima qiling, shu ro'yxatga va config/moonshine.php dagi "locales" ga qo'shing.
const messages: Record<string, Messages> = { uz, ru, en };

export const languages = [
    { code: 'uz', short: "O'z", name: "O'zbekcha" },
    { code: 'ru', short: 'Рус', name: 'Русский' },
    { code: 'en', short: 'Eng', name: 'English' },
];

/** Tilni server belgilaydi (SetLocale), til almashganda sahifa qayta yuklanadi. */
export const language = document.documentElement.lang in messages ? document.documentElement.lang : 'uz';

const active = messages[language];
const plural = new Intl.PluralRules(language);
const categories: Intl.LDMLPluralRule[] = language === 'ru' ? ['one', 'few', 'many'] : ['one', 'other'];

/** "{n} урок|{n} урока|{n} уроков" ko'rinishidagi matndan songa mos shaklni tanlaydi. */
function form(text: string, n: string | number | undefined): string {
    const forms = text.split('|');
    return forms[categories.indexOf(plural.select(Number(n)))] ?? forms[forms.length - 1];
}

export function t(key: MessageKey, params: Record<string, string | number> = {}): string {
    return form(active[key], params.n).replace(/\{(\w+)\}/g, (match, name) => String(params[name] ?? match));
}

export function duration(minutes: number): string {
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    if (h === 0) return t('time.minutes', { m });
    return m === 0 ? t('time.hours', { h }) : t('time.both', { h, m });
}
