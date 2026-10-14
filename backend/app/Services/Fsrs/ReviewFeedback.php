<?php

namespace App\Services\Fsrs;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Builds the user-facing feedback for a report: whether the schedule advanced, how healthy the
 * pattern is, and an encouraging message. Separate from the controller so it can be unit-tested.
 */
final readonly class ReviewFeedback
{
    /** Relative stability growth needed to count as a real advance; smaller bumps don't qualify. */
    private const MIN_STABILITY_GROWTH_RATE = 0.05;

    public function __construct(
        public string $message,
        public string $strength,
        public bool $scheduleAdvanced,
    ) {}

    public static function for(
        ?float $previousStability,
        string $result,
        FsrsResultData $fsrsResult,
        string $displayTimezone = 'UTC',
        bool $deadlineApplied = false,
        bool $outsideInterview = false,
    ): self {
        $isFirstReview = $previousStability === null;

        // Advances only if stability grew enough (comparing stability, not the drifting due date).
        $scheduleAdvanced = $isFirstReview
            || $fsrsResult->stability >= $previousStability * (1 + self::MIN_STABILITY_GROWTH_RATE);

        $strength = PatternStrength::for($fsrsResult->state, $fsrsResult->stability);
        $when = self::humanizeDue($fsrsResult->nextReviewDue, $displayTimezone);
        $message = self::messageFor($isFirstReview, $result, $scheduleAdvanced, $strength, $when);

        if ($deadlineApplied) {
            $message .= ' Lo adelantamos para que llegues fresco a tu entrevista.';
        } elseif ($outsideInterview) {
            $message .= ' Es un patrón de programación competitiva, así que tu entrevista no cambia su repaso.';
        }

        return new self($message, $strength, $scheduleAdvanced);
    }

    /**
     * Feedback for a practice on a pattern already scheduled far out: the attempt counts, but the
     * schedule stays frozen (see ReviewCooldown), so it never advances.
     */
    public static function cooldown(
        string $state,
        ?float $stability,
        CarbonInterface $nextReviewDue,
        string $displayTimezone = 'UTC',
    ): self {
        $date = $nextReviewDue->copy()->locale('es')->timezone($displayTimezone)->isoFormat('LL');

        return new self(
            "Tu práctica quedó registrada. Repasar de más te ayuda a entender el patrón, pero para mantener la consistencia de tu aprendizaje no adelantamos su calendario: tu próximo repaso es el {$date}.",
            PatternStrength::for($state, $stability),
            false,
        );
    }

    private static function messageFor(
        bool $isFirstReview,
        string $result,
        bool $scheduleAdvanced,
        string $strength,
        string $when,
    ): string {
        if ($isFirstReview) {
            return "¡Primer repaso registrado! Empiezas a construir este patrón; tu próximo repaso es {$when}.";
        }

        if ($result === 'failed') {
            return "Se te complicó este patrón; es normal. Lo repasarás pronto, {$when}, para reforzarlo.";
        }

        if (! $scheduleAdvanced) {
            return "Practicar más problemas te ayuda a entenderlo, pero tu próximo repaso es {$when}.";
        }

        return match ($strength) {
            'solid' => "¡Excelente! Dominas este patrón. Tu próximo repaso es {$when}.",
            'fragile' => "Vas avanzando, pero este patrón todavía está frágil; conviene repasarlo pronto, {$when}.",
            default => "¡Bien! Vas afianzando este patrón. Tu próximo repaso es {$when}.",
        };
    }

    /**
     * Phrase for the next review, by calendar day in the display timezone: "hoy a las 22:18", "mañana a las
     * 18:18" or "el 20 de octubre de 2026". A review at the start of a day (one an interview moved into its final
     * week) is due that day, not at midnight, so it gets no time. Presentation only; the API still returns the raw
     * UTC value.
     */
    private static function humanizeDue(Carbon $due, string $displayTimezone): string
    {
        $due = $due->copy()->locale('es')->timezone($displayTimezone);
        $time = $due->equalTo($due->copy()->startOfDay()) ? '' : ' a las '.$due->format('H:i');

        return match (true) {
            $due->isToday() => 'hoy'.$time,
            $due->isTomorrow() => 'mañana'.$time,
            default => 'el '.$due->isoFormat('LL'),
        };
    }
}
