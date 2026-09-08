<?php

namespace App\Services\Fsrs;

/**
 * Builds the user-facing feedback for a report: whether the review schedule
 * advanced, how healthy the pattern currently is, and an honest but
 * encouraging message. Kept separate from the controller so the message
 * matrix and strength thresholds can be unit-tested in isolation.
 */
final readonly class ReviewFeedback
{
    /**
     * Below this stability (in days), a "review" pattern is still fragile.
     */
    private const FRAGILE_THRESHOLD_DAYS = 7.0;

    /**
     * At or above this stability (in days), a "review" pattern is solid.
     */
    private const SOLID_THRESHOLD_DAYS = 21.0;

    public function __construct(
        public string $message,
        public string $strength,
        public bool $scheduleAdvanced,
    ) {}

    public static function for(?float $previousStability, string $result, FsrsResultData $fsrsResult): self
    {
        $isFirstReview = $previousStability === null;

        // Spaced repetition only advances when the review lands on time: stability grows.
        // We compare stability (not the due date, which drifts by seconds on same-day reviews).
        $scheduleAdvanced = $isFirstReview || $fsrsResult->stability > $previousStability + 1e-6;

        $strength = self::strengthFor($fsrsResult->state, $fsrsResult->stability);
        $date = $fsrsResult->nextReviewDue->isoFormat('LL');

        $message = self::messageFor($isFirstReview, $result, $scheduleAdvanced, $strength, $date);

        return new self($message, $strength, $scheduleAdvanced);
    }

    /**
     * Health label for the pattern, independent of whether this review advanced it.
     */
    private static function strengthFor(string $state, float $stability): string
    {
        if ($state !== 'review') {
            return 'building';
        }

        if ($stability < self::FRAGILE_THRESHOLD_DAYS) {
            return 'fragile';
        }

        if ($stability < self::SOLID_THRESHOLD_DAYS) {
            return 'growing';
        }

        return 'solid';
    }

    private static function messageFor(
        bool $isFirstReview,
        string $result,
        bool $scheduleAdvanced,
        string $strength,
        string $date,
    ): string {
        if ($isFirstReview) {
            return "¡Primer repaso registrado! Empiezas a construir este patrón; tu próximo repaso es el {$date}.";
        }

        if ($result === 'failed') {
            return "Se te complicó este patrón; es normal. Lo repasarás pronto, el {$date}, para reforzarlo.";
        }

        if (! $scheduleAdvanced) {
            return "Practicar más problemas te ayuda a entenderlo, pero tu próximo repaso sigue siendo el {$date}.";
        }

        return match ($strength) {
            'solid' => "¡Excelente! Dominas este patrón. Tu próximo repaso es el {$date}.",
            'fragile' => "Vas avanzando, pero este patrón todavía está frágil; conviene repasarlo pronto, el {$date}.",
            default => "¡Bien! Vas afianzando este patrón. Tu próximo repaso es el {$date}.",
        };
    }
}
