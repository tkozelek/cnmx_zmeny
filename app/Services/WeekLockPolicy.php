<?php

namespace App\Services;

use App\Models\Team;
use App\Models\WeekLock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class WeekLockPolicy
{
    public function __construct(private readonly WeekService $weeks) {}

    /**
     * The nearest week still open for sign-ups. Locking a week (usually on the Tuesday its rozpis is made)
     * moves everyone on to the next one; a week already under way is skipped. With the whole
     * week_lookahead locked there is nothing to sign up for, so it lands on the current week.
     */
    public function defaultUnlockedWeek(Team $team): CarbonImmutable
    {
        $today = CarbonImmutable::today();
        $currentWeek = $this->weeks->start($team, $today);
        $lastWeek = $this->weeks->lastOpenWeek($team);

        // Team passed explicitly, as in WeekLock::locked() - the scope would answer for the wrong team in console/tests.
        // No is_locked filter: a row survives an unlock only for a published rozpis - that week is already planned.
        $plannedWeekStarts = WeekLock::query()
            ->withoutGlobalScope('team')
            ->where('team_id', $team->id)
            ->whereBetween('week_start', [$currentWeek->toDateString(), $lastWeek->toDateString()])
            ->pluck('week_start')
            ->map(fn (CarbonInterface $weekStart): string => $weekStart->toDateString())
            ->all();

        $firstWeek = $currentWeek->lt($today) ? $currentWeek->addWeek() : $currentWeek;

        for ($week = $firstWeek; $week->lte($lastWeek); $week = $week->addWeek()) {
            if (! in_array($week->toDateString(), $plannedWeekStarts, true)) {
                return $week;
            }
        }

        return $currentWeek;
    }
}
