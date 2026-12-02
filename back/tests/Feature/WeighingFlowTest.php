<?php

namespace Tests\Feature;

use App\Models\Participation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WeighingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function totem(): static
    {
        return $this->withToken('testing-totem-token');
    }

    public function test_complete_weighing_flow(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/start-weighing/{$user->id}", ['started_weighing' => 1])->assertCreated();

        $this->totem()->getJson('/api/check-queue')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', $user->name);

        $this->totem()->getJson("/api/check-finish-weight/{$user->id}")->assertJsonPath('data', false);
        $this->totem()->postJson("/api/confirmation-weighing/{$user->id}", ['confirmation' => '1'])->assertOk();

        Sanctum::actingAs($user);
        $this->postJson("/api/finish-weighing/{$user->id}", ['finished_weighing' => true])->assertOk();

        $this->totem()->getJson("/api/check-finish-weight/{$user->id}")->assertJsonPath('data', true);
        $this->totem()->postJson("/api/send-results/{$user->id}", ['credits' => 1200, 'weight' => 750])->assertOk();
        $this->totem()->postJson("/api/finish-interaction/{$user->id}", ['finished_interaction' => 1])->assertOk();

        Sanctum::actingAs($user);
        $this->getJson("/api/check-results/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.credits', 1200)
            ->assertJsonPath('data.weight', 750);

        $this->assertTrue($user->participation->fresh()->over_700);
        $this->totem()->getJson('/api/check-queue')->assertJsonPath('success', false);
    }

    public function test_only_one_user_can_weigh_at_a_time(): void
    {
        $active = Participation::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($other);

        $this->postJson("/api/start-weighing/{$other->id}", ['started_weighing' => 1])
            ->assertConflict()
            ->assertJsonPath('data.idParticipation', $active->id);
    }

    public function test_user_cannot_participate_twice(): void
    {
        $participation = Participation::factory()->completed()->create();
        Sanctum::actingAs($participation->user);

        $this->postJson("/api/start-weighing/{$participation->fk_user_id}", ['started_weighing' => 1])
            ->assertConflict()
            ->assertJsonPath('message', 'Usuário já participou.');
    }

    public function test_cannot_finish_weighing_before_totem_confirmation(): void
    {
        $participation = Participation::factory()->create();
        Sanctum::actingAs($participation->user);

        $this->postJson("/api/finish-weighing/{$participation->fk_user_id}", ['finished_weighing' => 1])
            ->assertConflict();
    }

    public function test_results_require_finished_weighing(): void
    {
        $participation = Participation::factory()->confirmed()->create();

        $this->totem()->postJson("/api/send-results/{$participation->fk_user_id}", ['credits' => 10, 'weight' => 10])
            ->assertConflict();
    }

    public function test_timeout_closes_participation_and_deactivates_user(): void
    {
        $participation = Participation::factory()->create();
        $participation->user->createToken('mobile');

        $this->totem()->postJson("/api/finish-all/{$participation->fk_user_id}")->assertOk();

        $this->assertSoftDeleted($participation->user);
        $this->assertTrue($participation->fresh()->finished_interaction);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_unknown_user_returns_404(): void
    {
        $this->totem()->getJson('/api/check-finish-weight/999')->assertNotFound()->assertJsonPath('success', false);
    }

    public function test_validation_errors_return_422(): void
    {
        $participation = Participation::factory()->weighed()->create();

        $this->totem()->postJson("/api/send-results/{$participation->fk_user_id}", ['credits' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['credits', 'weight']);
    }
}
