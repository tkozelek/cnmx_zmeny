<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Absence;
use App\Models\Assignment;
use App\Services\WeekService;
use App\Support\SlovakDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_employee_sees_the_week(): void
    {
        $team = $this->tenant();

        $response = $this->actingAs($this->member($team))->get(route('calendar.index'));

        $response->assertOk();

        foreach (['Pondelok', 'Utorok', 'Streda', 'Štvrtok', 'Piatok', 'Sobota', 'Nedeľa'] as $dayName) {
            $response->assertSee($dayName);
        }

        $response->assertSee('Zapísať');
        $response->assertSee('Poznámka');
    }

    public function test_an_admin_sees_the_week_controls(): void
    {
        $team = $this->tenant();

        $this->actingAs($this->member($team, Role::HeadManager))
            ->get(route('calendar.index'))
            ->assertOk()
            ->assertSee('Zamknúť týždeň')
            ->assertSee('Excel');
    }

    public function test_a_locked_week_offers_no_signup(): void
    {
        $team = $this->tenant();
        $user = $this->member($team);
        $weekStart = app(WeekService::class)->start($team, CarbonImmutable::now());

        $team->weekLocks()->create([
            'week_start' => $weekStart->toDateString(),
        ]);

        $this->actingAs($user)
            ->get(route('calendar.show', ['date' => $weekStart->toDateString()]))
            ->assertOk()
            ->assertSee('Zamknutý')
            ->assertDontSee('Zapísať');
    }

    public function test_default_landing_page_opens_closest_unlocked_week(): void
    {
        $team = $this->tenant();
        $user = $this->member($team);
        $weeks = app(WeekService::class);
        $currentWeek = $weeks->start($team, CarbonImmutable::now());

        $team->weekLocks()->create([
            'week_start' => $currentWeek->toDateString(),
        ]);

        $nextWeek = $currentWeek->addWeek();

        $this->actingAs($user)
            ->get(route('calendar.index'))
            ->assertOk()
            ->assertSee(SlovakDate::full($nextWeek));
    }

    public function test_default_landing_page_skips_every_locked_week(): void
    {
        $team = $this->tenant();
        $currentWeek = app(WeekService::class)->start($team, CarbonImmutable::now());

        $team->weekLocks()->create(['week_start' => $currentWeek->toDateString()]);
        $team->weekLocks()->create(['week_start' => $currentWeek->addWeek()->toDateString()]);

        $this->actingAs($this->member($team))
            ->get(route('calendar.index'))
            ->assertOk()
            ->assertSee(SlovakDate::full($currentWeek->addWeeks(2)));
    }

    public function test_default_landing_page_skips_a_published_week_unlocked_for_a_late_change(): void
    {
        $team = $this->tenant();
        $currentWeek = app(WeekService::class)->start($team, CarbonImmutable::now());

        $team->weekLocks()->create(['week_start' => $currentWeek->toDateString(), 'is_locked' => false, 'rozpis_published_at' => now()]);
        $team->weekLocks()->create(['week_start' => $currentWeek->addWeek()->toDateString()]);

        $this->actingAs($this->member($team))
            ->get(route('calendar.index'))
            ->assertOk()
            ->assertSee(SlovakDate::full($currentWeek->addWeeks(2)));
    }

    public function test_default_landing_page_opens_next_week_once_the_current_one_is_under_way(): void
    {
        $team = $this->tenant();
        $currentWeek = app(WeekService::class)->start($team, CarbonImmutable::now());
        $this->travelTo($currentWeek->addDays(2)->setTime(10, 0));

        $team->weekLocks()->create(['week_start' => $currentWeek->subWeeks(3)->toDateString()]);

        $this->actingAs($this->member($team))
            ->get(route('calendar.index'))
            ->assertOk()
            ->assertSee(SlovakDate::full($currentWeek->addWeek()));
    }

    public function test_default_landing_page_keeps_the_current_week_on_its_first_day(): void
    {
        $team = $this->tenant();
        $currentWeek = app(WeekService::class)->start($team, CarbonImmutable::now());
        $this->travelTo($currentWeek->setTime(10, 0));

        $this->actingAs($this->member($team))
            ->get(route('calendar.index'))
            ->assertOk()
            ->assertSee(SlovakDate::full($currentWeek));
    }

    public function test_a_mid_week_url_resolves_to_the_containing_week(): void
    {
        $team = $this->tenant();

        $weekStart = app(WeekService::class)->start($team, CarbonImmutable::now());
        $midWeek = $weekStart->addDays(3);

        $this->actingAs($this->member($team))
            ->get(route('calendar.show', ['date' => $midWeek->toDateString()]))
            ->assertOk()
            ->assertSee(SlovakDate::full($weekStart));
    }

    public function test_signed_up_people_are_listed_on_their_day(): void
    {
        $team = $this->tenant();
        $user = $this->member($team);
        $weekStart = app(WeekService::class)->start($team, CarbonImmutable::now());

        Assignment::factory()->create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'date' => $weekStart->addDay()->toDateString(),
            'note' => 'od 15:00',
        ]);

        $this->actingAs($user)
            ->get(route('calendar.show', ['date' => $weekStart->toDateString()]))
            ->assertOk()
            ->assertSee((string) $user)
            ->assertSee('od 15:00');
    }

    /** The losovanie pool: active brigádnici minus whoever is absent that day. Managers only. */
    public function test_managers_get_who_is_free_to_be_drawn_each_day(): void
    {
        $team = $this->tenant();
        $manager = $this->member($team, Role::Manager);
        $free = $this->member($team);
        $absent = $this->member($team);
        $weekStart = app(WeekService::class)->start($team, CarbonImmutable::now());
        $friday = $weekStart->addDay()->toDateString();

        Absence::factory()->create([
            'team_id' => $team->id,
            'user_id' => $absent->id,
            'date_from' => $friday,
            'date_to' => $friday,
        ]);

        $this->actingAs($manager)
            ->get(route('calendar.show', ['date' => $weekStart->toDateString()]))
            ->assertOk()
            ->assertSee('Zobraziť voľných na losovanie')
            ->assertViewHas('available', fn (array $available): bool => $available[$friday] === [$free->id => (string) $free]
                && array_key_exists($absent->id, $available[$weekStart->toDateString()]));

        $this->actingAs($free)
            ->get(route('calendar.show', ['date' => $weekStart->toDateString()]))
            ->assertDontSee('Zobraziť voľných na losovanie')
            ->assertViewHas('available', []);
    }

    public function test_a_date_past_the_lookahead_redirects_to_the_last_open_week(): void
    {
        $team = $this->tenant();
        $lastOpenWeek = app(WeekService::class)->lastOpenWeek($team);

        $this->actingAs($this->member($team))
            ->get(route('calendar.show', ['date' => $lastOpenWeek->addWeeks(3)->toDateString()]))
            ->assertRedirect(route('calendar.show', ['date' => $lastOpenWeek->toDateString()]));
    }

    public function test_a_weekly_absence_greys_out_only_its_weekday(): void
    {
        $team = $this->tenant();
        $user = $this->member($team);
        $weekStart = app(WeekService::class)->start($team, CarbonImmutable::now())->addWeek();
        $monday = $weekStart->next(CarbonImmutable::MONDAY);

        Absence::factory()->create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'date_from' => $weekStart->toDateString(),
            'date_to' => $weekStart->addDays(6)->toDateString(),
            'day_of_week' => 0,
        ]);

        $response = $this->actingAs($user)
            ->get(route('calendar.show', ['date' => $weekStart->toDateString()]))
            ->assertOk()
            ->assertSee('Absencia')
            ->assertViewHas('absentDays', fn (array $days): bool => array_keys(array_filter($days)) === [$monday->toDateString()]);

        $this->assertSame(6, substr_count($response->getContent(), 'Zapísať sa<span'));
    }
}
