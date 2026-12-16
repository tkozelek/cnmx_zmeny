<?php

namespace App\Services;

use App\Models\Team;
use App\Models\WeekLock;
use Carbon\CarbonImmutable;

class WeekLockPolicy
{
    public function __construct(private readonly WeekService $weeks) {}

    /** The week after the last locked one, never a week already under way, nor past week_lookahead. */
    public function defaultUnlockedWeek(Team $team): CarbonImmutable
    {
        $today = CarbonImmutable::today();
        $currentWeek = $this->weeks->start($team, $today);
        $earliest = $currentWeek->lt($today) ? $currentWeek->addWeek() : $currentWeek;

        // Team passed explicitly, as in WeekLock::locked() - the scope would answer for the wrong team in console/tests.
        // No is_locked filter: a row survives an unlock only for a published rozpis, so that week was locked too.
        $lastLocked = WeekLock::query()
            ->withoutGlobalScope('team')
            ->where('team_id', $team->id)
            ->max('week_start');

        $afterLastLocked = $lastLocked === null
            ? $earliest
            : $this->weeks->start($team, CarbonImmutable::parse($lastLocked))->addWeek();

        return $this->weeks->clampForward($team, $afterLastLocked->max($earliest));
    }
}
