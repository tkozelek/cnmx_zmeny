<?php

namespace App\Livewire;

use App\Models\Team;
use App\Support\SlovakDate;
use App\Support\SlovakPlural;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Správa kina: who signs up for the most days within a chosen period. Counts distinct days, so a
 * rozpis with several positions on one day still counts once. Only current, approved, active
 * members are listed - the same base as SignupRateService, so it agrees with the occupancy chart.
 *
 * @property-read Collection<int, \stdClass> $members
 */
class MemberSignupRanking extends Component
{
    private const string DEFAULT_PRESET = '8w';

    /** A hand-edited URL must not ask for ten years of sign-ups. */
    private const int MAX_DAYS = 731;

    private const int TOP_ROWS = 10;

    #[Url(as: 'od')]
    public string $from = '';

    #[Url(as: 'do')]
    public string $to = '';

    public bool $showAll = false;

    public function mount(): void
    {
        $this->applyRange($this->from, $this->to);
    }

    public function setPreset(string $preset): void
    {
        $this->authorizeView();

        [$from, $to] = $this->presetRange($preset);

        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
    }

    public function setRange(string $from, string $to): void
    {
        $this->authorizeView();

        $this->applyRange($from, $to);
    }

    public function toggleShowAll(): void
    {
        $this->showAll = ! $this->showAll;
    }

    /**
     * @return Collection<int, \stdClass>
     */
    #[Computed]
    public function members(): Collection
    {
        $team = app(Team::class);
        [$from, $to] = $this->range();

        return DB::table('team_user')
            ->join('users', 'users.id', '=', 'team_user.user_id')
            ->leftJoin('assignments', function ($join) use ($team, $from, $to): void {
                $join->on('assignments.user_id', '=', 'users.id')
                    ->where('assignments.team_id', $team->getKey())
                    ->whereBetween('assignments.date', [$from->toDateString(), $to->toDateString()]);
            })
            ->where('team_user.team_id', $team->getKey())
            ->whereNotNull('team_user.approved_at')
            ->where('users.is_active', true)
            ->where('users.is_super_admin', false)
            ->groupBy('users.id', 'users.name', 'users.lastname')
            ->orderByDesc('days')
            ->orderBy('users.lastname')
            ->orderBy('users.name')
            ->get(['users.id', 'users.name', 'users.lastname', DB::raw('COUNT(DISTINCT assignments.date) as days')])
            ->each(function (object $member): void {
                $member->id = (int) $member->id;
                $member->days = (int) $member->days;
            });
    }

    public function render(): View
    {
        if (! $this->canView()) {
            return view('livewire.member-signup-ranking', ['allowed' => false]);
        }

        [$from, $to] = $this->range();
        $ranked = $this->members->filter(fn (object $member): bool => $member->days > 0)->values();
        $idle = $this->members->filter(fn (object $member): bool => $member->days === 0);
        $totalDays = (int) $ranked->sum('days');
        $mostDays = (int) $ranked->max('days');
        $visible = $this->showAll ? $ranked : $ranked->take(self::TOP_ROWS);

        $rank = 0;
        $previousDays = null;
        $rows = $visible->map(function (object $member, int $index) use (&$rank, &$previousDays, $mostDays): array {
            if ($member->days !== $previousDays) {
                $rank = $index + 1;
                $previousDays = $member->days;
            }

            return [
                'id' => $member->id,
                'rank' => $rank,
                'name' => $member->name.' '.$member->lastname,
                'days' => $member->days,
                'daysLabel' => SlovakPlural::of($member->days, 'deň', 'dni', 'dní'),
                'share' => max(2, (int) round($member->days / $mostDays * 100)),
                'isViewer' => $member->id === auth()->id(),
            ];
        })->all();

        return view('livewire.member-signup-ranking', [
            'allowed' => true,
            'rangeLabel' => SlovakDate::range($from, $to),
            'rangeDays' => SlovakPlural::of((int) $from->diffInDays($to) + 1, 'deň', 'dni', 'dní'),
            'presets' => $presets = $this->presets($from, $to),
            'isCustomRange' => ! collect($presets)->contains('active', true),
            'pickerMax' => CarbonImmutable::today()->addYear()->toDateString(),
            'rows' => $rows,
            'canToggle' => $ranked->count() > self::TOP_ROWS,
            'toggleLabel' => $this->showAll ? 'Zobraziť menej' : 'Zobraziť ďalších '.($ranked->count() - self::TOP_ROWS),
            'stats' => [
                ['label' => 'Zapísaných dní', 'value' => (string) $totalDays],
                ['label' => 'Aktívnych brigádnikov', 'value' => $ranked->count().' z '.$this->members->count()],
                ['label' => 'Priemer na brigádnika', 'value' => $ranked->isEmpty()
                    ? '–'
                    : number_format($totalDays / $ranked->count(), 1, ',', "\u{a0}")],
            ],
            'idleSummary' => 'Bez zápisu v období: '.$idle->count(),
            'idleNames' => $idle->map(fn (object $member): string => $member->name.' '.$member->lastname)->implode(', '),
            'hasIdle' => $idle->isNotEmpty(),
        ]);
    }

    private function canView(): bool
    {
        return (bool) auth()->user()?->hasPermissionInTeam('user.view-any', app(Team::class));
    }

    private function authorizeView(): void
    {
        abort_unless($this->canView(), 403);
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function range(): array
    {
        return [CarbonImmutable::parse($this->from), CarbonImmutable::parse($this->to)];
    }

    /** A missing date is the default one; anything unreadable falls back to the default window; a reversed range is swapped; a long one is cut from the start. */
    private function applyRange(string $from, string $to): void
    {
        [$defaultFrom, $defaultTo] = $this->presetRange(self::DEFAULT_PRESET);

        // Livewire leaves a URL parameter out when it still has its default value.
        $start = $from === '' ? $defaultFrom : $this->parseDate($from);
        $end = $to === '' ? $defaultTo : $this->parseDate($to);

        if ($start === null || $end === null) {
            [$start, $end] = [$defaultFrom, $defaultTo];
        }

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        if ($start->diffInDays($end) >= self::MAX_DAYS) {
            $start = $end->subDays(self::MAX_DAYS - 1);
        }

        $this->from = $start->toDateString();
        $this->to = $end->toDateString();
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (InvalidFormatException) {
            return null;
        }

        return $date instanceof CarbonImmutable && $date->toDateString() === $value ? $date : null;
    }

    /**
     * Finished days only (ending yesterday), like the occupancy chart above.
     *
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function presetRange(string $preset): array
    {
        $to = CarbonImmutable::yesterday();

        $from = match ($preset) {
            '4w' => $to->subWeeks(4),
            '3m' => $to->subMonthsNoOverflow(3),
            '12m' => $to->subYear(),
            default => $to->subWeeks(8),
        };

        return [$from->addDay(), $to];
    }

    /**
     * @return list<array{key: string, label: string, active: bool}>
     */
    private function presets(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $labels = ['4w' => '4 týždne', '8w' => '8 týždňov', '3m' => '3 mesiace', '12m' => '12 mesiacov'];

        return collect($labels)->map(function (string $label, string $key) use ($from, $to): array {
            [$presetFrom, $presetTo] = $this->presetRange($key);

            return [
                'key' => $key,
                'label' => $label,
                'active' => $presetFrom->isSameDay($from) && $presetTo->isSameDay($to),
            ];
        })->values()->all();
    }
}
