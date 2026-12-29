export type Color = 'anor' | 'nil' | 'pista' | 'zafar';
export type Level = 'beginner' | 'intermediate' | 'advanced';

export interface Category {
    name: string;
    slug: string;
    color: Color;
    count: number;
}

export interface CourseCard {
    slug: string;
    title: string;
    summary: string;
    /** Muqova rasmi, yuklanmagan bo'lsa null. */
    cover: string | null;
    level: Level;
    category: Omit<Category, 'count'>;
    teacher: string;
    moduleLessons: number[];
    minutes: number;
}

export interface CourseDetail extends CourseCard {
    description: string;
    /** Kurs matni bor tillar. */
    languages: string[];
    modules: OutlineModule[];
}

interface OutlineStep {
    id: number;
    title: string;
    isDone: boolean;
    /** null: hali yopiq. */
    url: string | null;
}

export interface OutlineModule {
    id: number;
    title: string;
    minutes: number;
    lessons: (OutlineStep & { minutes: number; isPreview: boolean })[];
    quizzes: OutlineStep[];
}

/** Dars va test sahifalaridagi kurs. */
export interface CourseProgress {
    slug: string;
    title: string;
    color: Color;
    cover: string | null;
    modules: OutlineModule[];
    percent: number;
    lessonsDone: number;
    isLearning: boolean;
    isManagerView: boolean;
    isCompleted: boolean;
}

/** Tinglovchining guruhi (oqimi). */
export interface Group {
    name: string;
    curator: string | null;
    startsAt: string;
    endsAt: string | null;
    schedule: string | null;
}

export interface NextStep {
    title: string;
    url: string;
    isQuiz: boolean;
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            user: { name: string; avatar: string | null } | null;
            isStaff: boolean;
            /** Google orqali kirish sozlangan. */
            hasGoogle: boolean;
            /** Onlayn maslahatchi. null: o'chirilgan yoki sozlanmagan. */
            advisor: { greeting: string | null; owner: string; company: string | null } | null;
            status: string | null;
        };
    }
}
