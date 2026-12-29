<?php

namespace App\Advisor;

use Generator;

/** Bitta AI xizmati bilan gaplashadi. Har javob uchun yangisi yaratiladi. */
interface Writer
{
    /**
     * Javob matnini kelishi bilan qismlab beradi.
     *
     * @param  list<string>  $system  Qoidalar va sayt ma'lumotlari. Hammaga bir xil qism birinchi turadi.
     * @param  list<array{role: string, content: string}>  $messages
     * @return Generator<int, string>
     */
    public function write(array $system, array $messages): Generator;

    public function isRefused(): bool;

    /** Yarmida uzilgan javob uchun ham chaqiriladi: uning puli ham yechiladi. @return array<string, int> */
    public function spent(): array;

    /** Ulanishdagi muammo, hammasi joyida bo'lsa null. */
    public function problem(): ?string;

    /** Tekshirishda topilgan modellar nomi. @return list<string> */
    public function models(): array;
}
