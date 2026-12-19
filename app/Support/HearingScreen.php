<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * The free online hearing screening: questions, pitches and the rules that
 * turn answers into a result. Kept in one place so the result shown to the
 * visitor and the copy attached to a booking always agree.
 *
 * This is a screening, not a diagnosis: phones and headphones are not
 * calibrated, so tones are only "heard" or "missed" at one soft level.
 */
class HearingScreen
{
    /** Answer values for each question. */
    public const NO = 0;
    public const SOMETIMES = 1;
    public const OFTEN = 2;

    /** Question keys, in the order they are asked. */
    public const QUESTIONS = [
        'repeat' => 'Do you often need people to say things again?',
        'noise' => 'Is it hard to follow talk in a busy room or a group?',
        'volume' => 'Do others say your TV or phone is too loud?',
        'phone' => 'Do you find phone calls hard to hear clearly?',
        'voices' => 'Are women’s or children’s voices harder to catch?',
        'tinnitus' => 'Do you notice ringing, buzzing or hissing in your ears?',
        'dizzy' => 'Have you had dizziness or felt off balance?',
    ];

    /** Pitches tested in each ear, in the order they are played. */
    public const FREQUENCIES = [1000, 2000, 4000, 500];

    public const EARS = ['right', 'left'];

    /** Result levels, from best to worst. */
    public const CLEAR = 'clear';
    public const CHECK = 'check';
    public const SOON = 'soon';

    /** A result is only attached to a booking made within this many hours. */
    public const ATTACH_HOURS = 24;

    /**
     * Build a clean result from raw browser input. Anything missing or
     * malformed is rejected, so stored results always have the same shape.
     *
     * @param  array<string, mixed>  $answers  question key => 0|1|2
     * @param  array<string, mixed>  $tones  ear => [frequency => bool heard]
     * @return array<string, mixed>|null
     */
    public static function evaluate(array $answers, array $tones): ?array
    {
        $cleanAnswers = [];
        foreach (array_keys(self::QUESTIONS) as $key) {
            $value = $answers[$key] ?? null;
            if (! is_numeric($value) || ! in_array((int) $value, [self::NO, self::SOMETIMES, self::OFTEN], true)) {
                return null;
            }
            $cleanAnswers[$key] = (int) $value;
        }

        $cleanTones = [];
        foreach (self::EARS as $ear) {
            foreach (self::FREQUENCIES as $hz) {
                $heard = $tones[$ear][$hz] ?? $tones[$ear][(string) $hz] ?? null;
                if (! is_bool($heard)) {
                    return null;
                }
                $cleanTones[$ear][$hz] = $heard;
            }
        }

        $missed = ['right' => 0, 'left' => 0];
        foreach ($cleanTones as $ear => $byHz) {
            $missed[$ear] = count(array_filter($byHz, fn (bool $heard) => ! $heard));
        }
        $totalMissed = $missed['right'] + $missed['left'];

        // Hearing-related questions only; ringing and dizziness are flagged separately.
        $hearingScore = array_sum(array_intersect_key($cleanAnswers, array_flip(['repeat', 'noise', 'volume', 'phone', 'voices'])));

        $level = match (true) {
            $totalMissed >= 3, max($missed) >= 2, $hearingScore >= 7 => self::SOON,
            $totalMissed >= 1, $hearingScore >= 3 => self::CHECK,
            default => self::CLEAR,
        };

        return [
            'level' => $level,
            'answers' => $cleanAnswers,
            'tones' => $cleanTones,
            'missed' => $missed,
            'hearing_score' => $hearingScore,
            'tinnitus' => $cleanAnswers['tinnitus'] > self::NO,
            'dizzy' => $cleanAnswers['dizzy'] > self::NO,
            'taken_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Services to pre-select on the booking form for this result.
     *
     * @param  array<string, mixed>  $result
     * @return array<int, string>
     */
    public static function suggestedServices(array $result): array
    {
        $slugs = ['pure-tone-audiometry-pta', 'tympanometry'];

        if (($result['level'] ?? null) === self::SOON) {
            $slugs[] = 'full-assessment-of-hearing-loss';
        }
        if ($result['tinnitus'] ?? false) {
            $slugs[] = 'tinnitus-evaluation-therapy';
        }

        return $slugs;
    }

    public static function levelLabel(string $level, ?string $locale = null): string
    {
        return __(match ($level) {
            self::CLEAR => 'No clear signs of hearing loss',
            self::CHECK => 'Some signs worth checking',
            default => 'A full hearing test is recommended',
        }, locale: $locale);
    }

    public static function answerLabel(int $value, ?string $locale = null): string
    {
        return __(match ($value) {
            self::NO => 'No',
            self::SOMETIMES => 'Sometimes',
            default => 'Often',
        }, locale: $locale);
    }

    /** Whether a result kept in the session is still fresh enough to attach. */
    public static function isFresh(?array $result): bool
    {
        if (! is_array($result) || empty($result['taken_at'])) {
            return false;
        }

        return Carbon::parse($result['taken_at'])->gt(now()->subHours(self::ATTACH_HOURS));
    }

    /** One-line summary for a WhatsApp message. */
    public static function summary(array $result): string
    {
        $parts = [self::levelLabel($result['level'])];
        foreach (self::EARS as $ear) {
            $missed = $result['missed'][$ear] ?? 0;
            $parts[] = __($ear === 'right' ? 'Right ear: :n of 4 beeps missed' : 'Left ear: :n of 4 beeps missed', ['n' => $missed]);
        }

        return implode(' · ', $parts);
    }
}
