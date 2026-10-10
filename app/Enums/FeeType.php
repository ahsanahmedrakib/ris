<?php

namespace App\Enums;

enum FeeType: string
{
    case Tuition = 'tuition';
    case Transport = 'transport';
    case Library = 'library';
    case Exam = 'exam';
    case Others = 'others';

    public function label(): string
    {
        return match ($this) {
            self::Tuition => 'বেতন',
            self::Transport => 'পরিবহন',
            self::Library => 'গ্রন্থাগার',
            self::Exam => 'পরীক্ষা',
            self::Others => 'অন্যান্য',
        };
    }

    /**
     * Map a free-text fee type (a Bangla label or a common alias included) onto
     * the canonical enum value, so the public fee table groups rows that mean
     * the same thing under one column. Values that match nothing are returned
     * trimmed and unchanged.
     */
    public static function normalize(?string $raw): string
    {
        // Fold precomposed Bengali letters (ড় ঢ় য়) into their decomposed
        // spelling so the same word typed either way compares equal.
        $value = str_replace(
            ["\u{09DC}", "\u{09DD}", "\u{09DF}"],
            ["\u{09A1}\u{09BC}", "\u{09A2}\u{09BC}", "\u{09AF}\u{09BC}"],
            trim((string) $raw)
        );

        if ($value === '') {
            return $value;
        }

        if (self::tryFrom($value) !== null) {
            return $value;
        }

        $lower = mb_strtolower($value);

        if (self::tryFrom($lower) !== null) {
            return $lower;
        }

        foreach (self::cases() as $case) {
            if ($case->label() === $value || mb_strtolower($case->label()) === $lower) {
                return $case->value;
            }
        }

        return match ($lower) {
            'টিউশন', 'টিউশন ফি', 'মাসিক বেতন', 'বেতন ফি', 'tuition fee', 'monthly fee' => self::Tuition->value,
            'গাড়ি', 'গাড়ী', 'বাস', 'যানবাহন', 'পরিবহন ফি', 'transport fee' => self::Transport->value,
            'লাইব্রেরি', 'লাইব্রেরী', 'library fee' => self::Library->value,
            'পরীক্ষার ফি', 'exam fee' => self::Exam->value,
            default => $value,
        };
    }

    /**
     * Human-readable label for any stored fee type, including free-text ones.
     */
    public static function labelFor(?string $raw): string
    {
        $normalized = self::normalize($raw);

        return self::tryFrom($normalized)?->label() ?? $normalized;
    }

    public function color(): string
    {
        return match ($this) {
            self::Tuition => 'bg-blue-100 text-blue-800',
            self::Transport => 'bg-indigo-100 text-indigo-800',
            self::Library => 'bg-teal-100 text-teal-800',
            self::Exam => 'bg-purple-100 text-purple-800',
            self::Others => 'bg-gray-100 text-gray-800',
        };
    }
}
