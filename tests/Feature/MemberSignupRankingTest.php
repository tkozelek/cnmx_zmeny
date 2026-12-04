<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\MemberSignupRanking;
use App\Models\Assignment;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MemberSignupRankingTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_sees_members_ranked_by_days_signed_up_in_the_range(): void
    {
        $team = $this->tenant();
        $manager = $this->member($team, Role::Manager);
        $busy = User::factory()->memberOf($team, Role::Employee->value)->create(['name' => 'Jana', 'lastname' => 'Rušná']);
        $quiet = User::factory()->memberOf($team, Role::Employee->value)->create(['name' => 'Peter', 'lastname' => 'Pokojný']);
        $idle = User::factory()->memberOf($team, Role::Employee->value)->create(['name' => 'Ivan', 'lastname' => 'Nezapísaný']);
        $otherCinema = Team::factory()->create();

        foreach (['2026-10-01', '2026-10-02', '2026-10-03'] as $date) {
            Assignment::factory()->create(['team_id' => $team->id, 'user_id' => $busy->id, 'date' => $date]);
        }
        Assignment::factory()->create(['team_id' => $team->id, 'user_id' => $quiet->id, 'date' => '2026-10-02']);
        // Outside the range, and another cinema's - neither may count.
        Assignment::factory()->create(['team_id' => $team->id, 'user_id' => $quiet->id, 'date' => '2026-09-01']);
        Assignment::factory()->create(['team_id' => $otherCinema->id, 'user_id' => $quiet->id, 'date' => '2026-10-03']);

        $component = Livewire::actingAs($manager)
            ->test(MemberSignupRanking::class)
            ->call('setRange', '2026-10-01', '2026-10-31');

        $this->assertSame(['Jana Rušná', 'Peter Pokojný'], array_column($component->viewData('rows'), 'name'));
        $this->assertSame([3, 1], array_column($component->viewData('rows'), 'days'));
        $this->assertStringContainsString('Ivan Nezapísaný', $component->viewData('idleNames'));
    }

    public function test_a_member_without_permission_gets_no_ranking_and_cannot_change_the_range(): void
    {
        $team = $this->tenant();
        $employee = $this->member($team, Role::Employee);
        Assignment::factory()->create(['team_id' => $team->id, 'user_id' => $employee->id, 'date' => CarbonImmutable::yesterday()]);

        Livewire::actingAs($employee)
            ->test(MemberSignupRanking::class)
            ->assertViewHas('allowed', false)
            ->call('setRange', '2026-10-01', '2026-10-31')
            ->assertForbidden();
    }

    public function test_an_unreadable_or_reversed_range_is_repaired(): void
    {
        $team = $this->tenant();
        $manager = $this->member($team, Role::Manager);

        Livewire::actingAs($manager)
            ->test(MemberSignupRanking::class)
            ->call('setRange', '2026-10-31', '2026-10-01')
            ->assertSet('from', '2026-10-01')
            ->assertSet('to', '2026-10-31')
            ->call('setRange', 'garbage', '2026-02-31')
            ->assertSet('to', CarbonImmutable::yesterday()->toDateString());

        Livewire::actingAs($manager)
            ->withQueryParams(['od' => '2026-10-01'])
            ->test(MemberSignupRanking::class)
            ->assertSet('from', '2026-10-01')
            ->assertSet('to', CarbonImmutable::yesterday()->toDateString());
    }
}
