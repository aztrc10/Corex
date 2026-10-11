<?php

namespace App\Services\Practice;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A user replaces their practice profile.
 *
 * Saving means they saw their ratings on the form, so it restarts the count behind the rating reminder
 * (`RatingCheck`). When the interview the profile names changes (a new date, another date, or leaving the interview
 * goal), the reviews the old one moved go back to their FSRS dates and the new one, if any, applies.
 */
final class SavePracticeProfile
{
    public function __construct(private InterviewSchedule $interviewSchedule) {}

    /**
     * @param  array<string, mixed>  $practice
     */
    public function handle(User $user, array $practice): void
    {
        $now = now();

        DB::transaction(function () use ($user, $practice, $now): void {
            $previousInterview = $this->interviewOf(PracticeProfile::of($user));

            // Assigned directly, never mass-assigned, like the onboarding flag.
            $user->practice = [...$practice, 'ratings_checked_at' => $now->toIso8601String()];
            $user->save();

            $profile = PracticeProfile::of($user);

            if ($this->interviewOf($profile) === $previousInterview) {
                return;
            }

            $this->interviewSchedule->restore($user);

            $deadline = $profile?->reviewDeadline($now);

            if ($deadline !== null) {
                $this->interviewSchedule->apply($user, $deadline, $now);
            }
        });
    }

    private function interviewOf(?PracticeProfile $profile): ?string
    {
        return $profile?->goal === 'interview' ? $profile->interviewDate : null;
    }
}
