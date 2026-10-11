<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Practice\InterviewSchedule;
use App\Services\Practice\PracticeProfile;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('practice:release-interview-deadlines')]
#[Description('Drop interview dates already behind their users and put the reviews they moved back on their FSRS dates')]
class ReleaseInterviewDeadlines extends Command
{
    /**
     * Without this, every review an interview moved earlier and the user did not do would be overdue the day after.
     */
    public function handle(InterviewSchedule $interviewSchedule): int
    {
        $now = now();
        $released = 0;

        User::query()->whereNotNull('practice')->lazyById()->each(function (User $user) use ($interviewSchedule, $now, &$released): void {
            if (! PracticeProfile::of($user)?->interviewIsOver($now)) {
                return;
            }

            $interviewSchedule->release($user);
            $released++;
        });

        $this->info("Interview dates released: {$released}.");

        return self::SUCCESS;
    }
}
