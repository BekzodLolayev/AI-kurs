<?php

namespace App\Advisor;

/**
 * Model javob oxiriga odamga ko'rsatilmaydigan belgi qo'yadi: <sources>K3,D12</sources>,
 * <unknown/> yoki <offtopic/>. Matn oqib kelayotganda belgining boshi ham ekranga chiqmasligi kerak.
 */
final class AnswerFilter
{
    private const TAGS = ['<sources>', '<unknown/>', '<offtopic/>'];

    private string $held = '';

    private string $hidden = '';

    /** Kelgan bo'lakning ko'rsatsa bo'ladigan qismi. */
    public function push(string $text): string
    {
        if ($this->hidden !== '') {
            $this->hidden .= $text;

            return '';
        }

        $text = $this->held.$text;
        $this->held = '';
        $from = 0;

        while (($at = strpos($text, '<', $from)) !== false) {
            $rest = substr($text, $at);

            foreach (self::TAGS as $tag) {
                if (str_starts_with($rest, $tag)) {
                    $this->hidden = $rest;

                    return substr($text, 0, $at);
                }
                if (str_starts_with($tag, $rest)) {
                    $this->held = $rest;

                    return substr($text, 0, $at);
                }
            }
            $from = $at + 1;
        }

        return $text;
    }

    /** Oqim tugadi: belgi bo'lib chiqmagan qoldiq oddiy matn ekan. */
    public function rest(): string
    {
        [$held, $this->held] = [$this->held, ''];

        return $held;
    }

    /** @return list<string> */
    public function sources(): array
    {
        return preg_match('~<sources>([^<]*)~', $this->hidden, $match)
            ? array_values(array_unique(preg_split('/[\s,;]+/', trim($match[1]), -1, PREG_SPLIT_NO_EMPTY) ?: []))
            : [];
    }

    public function isUnknown(): bool
    {
        return str_contains($this->hidden, '<unknown/>');
    }

    public function isOffTopic(): bool
    {
        return str_contains($this->hidden, '<offtopic/>');
    }
}
